<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MasterRole;
use App\Models\Permission;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of users (Super Admin only).
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengakses kelola pengguna.');
        }

        $tab = in_array($request->input('tab'), ['active', 'inactive', 'all'], true)
            ? $request->input('tab')
            : 'active';
        $search = $request->input('search');
        $role = $request->input('role');
        $departmentId = $request->input('department_id');

        $query = match ($tab) {
            'inactive' => User::onlyTrashed(),
            'all' => User::withTrashed(),
            default => User::query(),
        };
        $query->with(['department', 'employee.department', 'masterRole', 'permissions:id,name']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        if ($departmentId) {
            $query->where(function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId)
                    ->orWhereHas('employee', function ($empQ) use ($departmentId) {
                        $empQ->where('department_id', $departmentId);
                    });
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);
        $employees = Employee::with('department')->orderBy('name')->get(['id', 'name', 'email', 'department_id', 'position']);
        $roles = MasterRole::where('is_active', true)->orderBy('order_index')->get(['id', 'code', 'name', 'description', 'is_system']);
        $allRolesMap = MasterRole::withTrashed()->pluck('name', 'code')->all();
        $allPermissions = Permission::where('module', '!=', 'master_data')->orderBy('id')->get(['id', 'name', 'label', 'module']);
        $rolePresets = [
            'super_admin' => User::defaultPermissionsForRole('super_admin'),
            'manager_spi' => User::defaultPermissionsForRole('manager_spi'),
            'auditor' => User::defaultPermissionsForRole('auditor'),
            'auditee' => User::defaultPermissionsForRole('auditee'),
        ];
        $departmentScopedRoleCodes = MasterRole::where('access_scope', MasterRole::SCOPE_DEPARTMENT_ONLY)
            ->pluck('code')
            ->push('auditee')
            ->unique()
            ->values()
            ->all();

        $activeCount = User::count();
        $inactiveCount = User::onlyTrashed()->count();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'tabCounts' => [
                'active' => $activeCount,
                'inactive' => $inactiveCount,
                'all' => $activeCount + $inactiveCount,
            ],
            'departments' => $departments,
            'employees' => $employees,
            'roles' => $roles,
            'allRolesMap' => $allRolesMap,
            'allPermissions' => $allPermissions,
            'rolePresets' => $rolePresets,
            'activePjsRoles' => PermissionController::resolveActivePjsRoleOptions(),
            'departmentScopedRoleCodes' => $departmentScopedRoleCodes,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'role' => $role,
                'department_id' => $departmentId,
            ],
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $cleanEmail = trim((string) $data['email']);
        $data['email'] = $cleanEmail;
        $data['password'] = Hash::make($cleanEmail);
        $data['employee_id'] = ($data['role'] === 'super_admin' || empty($data['employee_id']))
            ? null
            : (int) $data['employee_id'];

        if ($request->exists('department_id')) {
            $data['department_id'] = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        } elseif ($data['employee_id']) {
            $emp = Employee::find($data['employee_id']);
            $data['department_id'] = $emp?->department_id;
        } else {
            $data['department_id'] = null;
        }

        $syncPermissions = $request->boolean('sync_permissions');
        $permissionIds = $request->input('permission_ids', []);
        $pjsEnabled = $request->boolean('pjs_enabled');
        unset($data['sync_permissions'], $data['permission_ids'], $data['pjs_enabled']);

        $user = DB::transaction(function () use ($data, $request, $syncPermissions, $permissionIds, $pjsEnabled) {
            $pjsPayload = [
                'pjs_role' => $data['pjs_role'] ?? null,
                'pjs_start_date' => $data['pjs_start_date'] ?? null,
                'pjs_end_date' => $data['pjs_end_date'] ?? null,
            ];
            unset($data['pjs_role'], $data['pjs_start_date'], $data['pjs_end_date']);

            $createdUser = User::create($data);

            if ($createdUser->employee_id) {
                $employeeSync = [
                    'name' => $createdUser->name,
                    'email' => $createdUser->email,
                ];
                if ($request->exists('department_id')) {
                    $employeeSync['department_id'] = $data['department_id'];
                }
                Employee::withTrashed()
                    ->where('id', $createdUser->employee_id)
                    ->update($employeeSync);
            }

            if ($syncPermissions && $createdUser->role !== 'super_admin') {
                $allowedIds = Permission::where('module', '!=', 'master_data')->pluck('id')->all();
                $cleanIds = array_values(array_intersect(array_map('intval', (array) $permissionIds), $allowedIds));
                $createdUser->permissions()->sync($cleanIds);
                $createdUser->forceFill(['has_custom_permissions' => true])->save();
            } else {
                $createdUser->syncDefaultRolePermissions();
            }

            if ($pjsEnabled && $createdUser->role !== 'super_admin' && ! $createdUser->isDepartmentScoped() && ! empty($pjsPayload['pjs_role'])) {
                $createdUser->forceFill([
                    'is_pjs' => true,
                    'pjs_role' => $pjsPayload['pjs_role'],
                    'pjs_start_date' => $pjsPayload['pjs_start_date'],
                    'pjs_end_date' => $pjsPayload['pjs_end_date'],
                ])->save();
            }

            return $createdUser;
        });

        ActivityLogger::log(
            'CREATE_USER',
            "Mendaftarkan pengguna baru: {$user->name} ({$user->email}) dengan peran {$user->role}"
        );

        return redirect()->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil didaftarkan.");
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $oldValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'role' => $user->role,
            'department_id' => $user->department_id,
        ];

        $data = $request->validated();

        if ((int) $user->id === (int) Auth::id() && $data['role'] !== 'super_admin') {
            return redirect()->back()
                ->withErrors(['role' => 'Anda tidak dapat menurunkan peran Super Admin pada akun Anda sendiri.']);
        }

        if ($data['role'] === 'super_admin') {
            $data['employee_id'] = null;
        } elseif ($request->exists('employee_id')) {
            $data['employee_id'] = ! empty($data['employee_id']) ? (int) $data['employee_id'] : null;
        } else {
            $data['employee_id'] = $user->employee_id;
        }

        if ($request->exists('department_id')) {
            $data['department_id'] = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        } elseif ($data['employee_id']) {
            $emp = Employee::find($data['employee_id']);
            $data['department_id'] = $emp?->department_id;
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $syncPermissions = $request->boolean('sync_permissions');
        $permissionIds = $request->input('permission_ids', []);
        $hasPjsField = $request->has('pjs_enabled');
        $pjsEnabled = $request->boolean('pjs_enabled');
        $pjsPayload = [
            'pjs_role' => $data['pjs_role'] ?? null,
            'pjs_start_date' => $data['pjs_start_date'] ?? null,
            'pjs_end_date' => $data['pjs_end_date'] ?? null,
        ];
        unset($data['sync_permissions'], $data['permission_ids'], $data['pjs_enabled'], $data['pjs_role'], $data['pjs_start_date'], $data['pjs_end_date']);

        DB::transaction(function () use ($user, $data, $request, $syncPermissions, $permissionIds, $hasPjsField, $pjsEnabled, $pjsPayload, $oldValues) {
            $user->update($data);

            // Single Source of Truth 2 arah: sinkronkan perubahan nama, email, & departemen ke Master Pegawai tertaut
            if ($user->employee_id) {
                $employeeSync = [
                    'name' => $user->name,
                    'email' => $user->email,
                ];
                if ($request->exists('department_id')) {
                    $employeeSync['department_id'] = $data['department_id'];
                }
                Employee::withTrashed()
                    ->where('id', $user->employee_id)
                    ->update($employeeSync);
            }

            $user->unsetRelation('masterRole');

            if ($syncPermissions && $user->role !== 'super_admin') {
                $allowedIds = Permission::where('module', '!=', 'master_data')->pluck('id')->all();
                $cleanIds = array_values(array_intersect(array_map('intval', (array) $permissionIds), $allowedIds));
                $user->permissions()->sync($cleanIds);
                $user->forceFill(['has_custom_permissions' => true])->save();
            } elseif ($oldValues['role'] !== $user->role) {
                $user->syncDefaultRolePermissions();
            }

            if ($user->role === 'super_admin' || $user->isDepartmentScoped()) {
                if ($user->is_pjs || ! empty($user->pjs_role)) {
                    $user->forceFill(['is_pjs' => false, 'pjs_role' => null, 'pjs_start_date' => null, 'pjs_end_date' => null])->save();
                }
            } elseif ($hasPjsField) {
                if ($pjsEnabled && ! empty($pjsPayload['pjs_role'])) {
                    $user->forceFill([
                        'is_pjs' => true,
                        'pjs_role' => $pjsPayload['pjs_role'],
                        'pjs_start_date' => $pjsPayload['pjs_start_date'],
                        'pjs_end_date' => $pjsPayload['pjs_end_date'],
                    ])->save();
                } else {
                    $user->forceFill(['is_pjs' => false, 'pjs_role' => null, 'pjs_start_date' => null, 'pjs_end_date' => null])->save();
                }
            }
        });
        $user->unsetRelation('masterRole');
        $user->unsetRelation('employee');
        $user->unsetRelation('department');
        $user->unsetRelation('permissions');

        $newValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'role' => $user->role,
            'department_id' => $user->department_id,
        ];

        ActivityLogger::logChange(
            'UPDATE_USER',
            "Memperbarui data akun pengguna: {$user->name} ({$user->email})",
            $oldValues,
            $newValues
        );

        return redirect()->back()
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified user from storage (Soft Delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        if ($user->id === Auth::id()) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang aktif.');
        }

        $userName = $user->name;
        $user->delete();

        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLogger::log(
            'DELETE_USER',
            "Menonaktifkan / soft delete akun pengguna: {$userName}"
        );

        return redirect()->back()
            ->with('success', "Akun pengguna {$userName} berhasil dihapus.");
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(int $id): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $user = User::withTrashed()->findOrFail($id);

        $restoredEmployee = false;
        DB::transaction(function () use ($user, &$restoredEmployee) {
            $user->restore();

            if ($user->employee_id) {
                $trashedEmployee = Employee::onlyTrashed()->find($user->employee_id);
                if ($trashedEmployee) {
                    $trashedEmployee->restore();
                    $restoredEmployee = true;
                }

                $activeEmployee = Employee::find($user->employee_id);
                if ($activeEmployee) {
                    $syncPayload = [
                        'name' => $activeEmployee->name,
                        'department_id' => $activeEmployee->department_id,
                    ];

                    $emailTakenByOther = User::withTrashed()
                        ->where('id', '!=', $user->id)
                        ->where('email', $activeEmployee->email)
                        ->exists();
                    if (! $emailTakenByOther) {
                        $syncPayload['email'] = $activeEmployee->email;
                    }

                    $user->update($syncPayload);
                }
            }
        });

        ActivityLogger::log(
            'RESTORE_USER',
            "Mengaktifkan kembali akun pengguna: {$user->name}" . ($restoredEmployee ? ' (beserta data Master Pegawai tertaut)' : '')
        );

        return redirect()->back()
            ->with('success', "Akun pengguna {$user->name} berhasil diaktifkan kembali" . ($restoredEmployee ? ' beserta data pegawainya.' : '.'));
    }
}
