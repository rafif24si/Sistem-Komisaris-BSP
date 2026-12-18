<?php

namespace App\Http\Controllers;

use App\Models\MasterRole;
use App\Models\Permission;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    /**
     * Display the Role/Permission Matrix and PJS Management.
     */
    public function index(Request $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola hak akses dan PJS.');
        }

        return redirect()->route('users.index');
    }

    /**
     * Update user's specific permissions (CRUD Matrix).
     */
    public function updateUserPermissions(Request $request, User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['exists:permissions,id'],
        ]);

        $allowedIds = Permission::where('module', '!=', 'master_data')->pluck('id')->toArray();
        $newIds = array_values(array_intersect($request->input('permission_ids', []), $allowedIds));
        $oldNames = $user->permissions()->pluck('name')->toArray();

        $user->permissions()->sync($newIds);
        $user->forceFill(['has_custom_permissions' => true])->save();

        $newNames = Permission::whereIn('id', $newIds)->pluck('name')->toArray();

        ActivityLogger::logChange(
            'UPDATE_PERMISSIONS',
            "Memperbarui matriks hak akses pengguna: {$user->name} ({$user->email})",
            ['permissions' => $oldNames],
            ['permissions' => $newNames]
        );

        return redirect()->back()->with('success', "Hak akses untuk {$user->name} berhasil diperbarui.");
    }

    /**
     * Assign or update PJS (Penanggung Jawab Sementara).
     */
    public function updateUserPjs(Request $request, User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        if ($user->role === 'super_admin' || $user->isDepartmentScoped()) {
            return redirect()->back()->withErrors([
                'pjs_role' => 'Penugasan PJS Pimpinan hanya dapat diberikan kepada personel internal Komisaris, Komite Audit, atau Sekretariat (bukan PIC Departemen/Terisolasi per Departemen).',
            ]);
        }

        $allowedPjsRoles = self::resolveAllowedPjsRoleCodes();

        $validated = $request->validate([
            'pjs_role' => ['required', 'string', Rule::in($allowedPjsRoles)],
            'pjs_start_date' => ['required', 'date'],
            'pjs_end_date' => ['required', 'date', 'after_or_equal:pjs_start_date'],
        ], [
            'pjs_role.in' => 'Jabatan PJS yang dipilih tidak valid, dinonaktifkan, atau bukan peran internal Komisaris.',
        ]);

        $pjsFallbackLabels = [
            'komisaris' => 'Komisaris',
            'komite_audit' => 'Komite Audit',
            'manager' => 'Manager',
            'manager_spi' => 'Manager',
        ];
        $pjsLabel = MasterRole::where('code', $validated['pjs_role'])->value('name')
            ?? ($pjsFallbackLabels[$validated['pjs_role']] ?? ucwords(str_replace('_', ' ', $validated['pjs_role'])));

        $oldPjs = [
            'pjs_role' => $user->pjs_role,
            'pjs_start_date' => $user->pjs_start_date?->format('Y-m-d'),
            'pjs_end_date' => $user->pjs_end_date?->format('Y-m-d'),
        ];

        $user->update([
            'pjs_role' => $validated['pjs_role'],
            'pjs_start_date' => $validated['pjs_start_date'],
            'pjs_end_date' => $validated['pjs_end_date'],
            'is_pjs' => true,
        ]);

        $newPjs = [
            'pjs_role' => $user->pjs_role,
            'pjs_start_date' => $user->pjs_start_date?->format('Y-m-d'),
            'pjs_end_date' => $user->pjs_end_date?->format('Y-m-d'),
        ];

        ActivityLogger::logChange(
            'ASSIGN_PJS',
            "Menetapkan {$user->name} sebagai PJS {$pjsLabel} ({$validated['pjs_start_date']} s/d {$validated['pjs_end_date']})",
            $oldPjs,
            $newPjs
        );

        return redirect()->back()->with('success', "Penugasan PJS {$pjsLabel} untuk {$user->name} berhasil ditetapkan.");
    }

    /**
     * Revoke PJS assignment.
     */
    public function revokeUserPjs(User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $oldPjs = [
            'pjs_role' => $user->pjs_role,
            'pjs_start_date' => $user->pjs_start_date?->format('Y-m-d'),
            'pjs_end_date' => $user->pjs_end_date?->format('Y-m-d'),
        ];

        $user->update([
            'pjs_role' => null,
            'pjs_start_date' => null,
            'pjs_end_date' => null,
            'is_pjs' => false,
        ]);

        ActivityLogger::logChange(
            'REVOKE_PJS',
            "Mencabut penugasan PJS dari pengguna: {$user->name}",
            $oldPjs,
            ['pjs_role' => null, 'pjs_start_date' => null, 'pjs_end_date' => null]
        );

        return redirect()->back()->with('success', "Penugasan PJS untuk {$user->name} berhasil dicabut.");
    }

    /**
     * Build active PJS dropdown options [code => name] respecting is_active & access_scope.
     */
    public static function resolveActivePjsRoleOptions(): array
    {
        $registered = MasterRole::withTrashed()
            ->orderBy('order_index')
            ->get(['code', 'name', 'is_active', 'access_scope', 'deleted_at'])
            ->keyBy('code');

        $options = [];
        $builtinUiDefaults = [
            'komisaris' => 'Komisaris',
            'komite_audit' => 'Komite Audit',
            'manager' => 'Manager',
        ];

        foreach ($builtinUiDefaults as $code => $fallbackLabel) {
            if ($registered->has($code)) {
                $role = $registered->get($code);
                if (! $role->trashed() && $role->is_active && $role->access_scope !== MasterRole::SCOPE_DEPARTMENT_ONLY) {
                    $options[$code] = $role->name;
                }
            } else {
                $options[$code] = $fallbackLabel;
            }
        }

        foreach ($registered as $role) {
            if ($role->trashed() || ! $role->is_active || $role->access_scope === MasterRole::SCOPE_DEPARTMENT_ONLY) {
                continue;
            }
            if (in_array($role->code, ['super_admin', 'auditee', 'auditor', 'manager_spi'], true)) {
                continue;
            }
            if (! array_key_exists($role->code, $options)) {
                $options[$role->code] = $role->name;
            }
        }

        return $options;
    }

    /**
     * Build allowed PJS role codes for validation (excludes inactive/deleted/department_only roles).
     */
    public static function resolveAllowedPjsRoleCodes(): array
    {
        $registered = MasterRole::withTrashed()
            ->get(['code', 'is_active', 'access_scope', 'deleted_at'])
            ->keyBy('code');

        $allowed = $registered
            ->filter(fn (MasterRole $role) => ! $role->trashed()
                && $role->is_active
                && $role->access_scope !== MasterRole::SCOPE_DEPARTMENT_ONLY
                && ! in_array($role->code, ['super_admin', 'auditee'], true)
            )
            ->keys()
            ->all();

        foreach (['komisaris', 'komite_audit', 'manager', 'manager_spi'] as $builtinCode) {
            if (! $registered->has($builtinCode) && ! in_array($builtinCode, $allowed, true)) {
                $allowed[] = $builtinCode;
            }
        }

        return array_values(array_unique($allowed));
    }
}

