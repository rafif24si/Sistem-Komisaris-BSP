<?php

namespace App\Http\Requests;

use App\Http\Controllers\PermissionController;
use App\Models\MasterRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    public function rules(): array
    {
        $targetUser = $this->route('user');
        $userId = $targetUser?->id;
        $isCreate = $this->isMethod('post');

        $roleRules = ['required', 'string', 'max:50'];
        $isKeepingCurrentRole = ! $isCreate && $targetUser && $this->input('role') === $targetUser->role;
        if (! $isKeepingCurrentRole) {
            $roleRules[] = Rule::exists('master_roles', 'code')->where('is_active', true)->whereNull('deleted_at');
        }

        $emailRules = [
            'required',
            'string',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($userId),
        ];

        $isSuperAdminRole = $this->input('role') === 'super_admin';

        $linkedEmployeeId = $isSuperAdminRole
            ? null
            : ($this->exists('employee_id')
                ? (! empty($this->input('employee_id')) ? (int) $this->input('employee_id') : null)
                : ($targetUser?->employee_id ? (int) $targetUser->employee_id : null));
        if ($linkedEmployeeId) {
            $emailRules[] = Rule::unique('employees', 'email')->ignore($linkedEmployeeId);
        }

        $isKeepingCurrentEmployee = ! $isCreate && $targetUser && $targetUser->employee_id !== null
            && ! empty($this->input('employee_id'))
            && (int) $this->input('employee_id') === (int) $targetUser->employee_id;
        $employeeRules = $isSuperAdminRole
            ? ['nullable']
            : [
                'nullable',
                $isKeepingCurrentEmployee
                    ? 'exists:employees,id'
                    : Rule::exists('employees', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'employee_id')->ignore($userId),
            ];

        $roleCode = (string) $this->input('role', $targetUser?->role ?? '');
        $roleScope = MasterRole::withTrashed()->where('code', $roleCode)->value('access_scope');
        $isDeptScopedRole = $roleScope === MasterRole::SCOPE_DEPARTMENT_ONLY || $roleCode === 'auditee';
        $pjsEnabled = $this->boolean('pjs_enabled') && ! $isSuperAdminRole && ! $isDeptScopedRole;
        $allowedPjsRoles = PermissionController::resolveAllowedPjsRoleCodes();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRules,
            'password' => $isCreate
                ? ['nullable', 'string']
                : ['nullable', 'string', Password::defaults()],
            'role' => $roleRules,
            'employee_id' => $employeeRules,
            'department_id' => ['nullable', 'exists:departments,id'],
            'sync_permissions' => ['nullable', 'boolean'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
            'pjs_enabled' => ['nullable', 'boolean'],
            'pjs_role' => $pjsEnabled ? ['required', 'string', Rule::in($allowedPjsRoles)] : ['nullable', 'string'],
            'pjs_start_date' => $pjsEnabled ? ['required', 'date'] : ['nullable', 'date'],
            'pjs_end_date' => $pjsEnabled ? ['required', 'date', 'after_or_equal:pjs_start_date'] : ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'role.required' => 'Peran (Role) pengguna wajib dipilih.',
            'role.exists' => 'Peran yang dipilih tidak valid atau sudah dinonaktifkan.',
            'role.in' => 'Peran yang dipilih tidak valid.',
            'employee_id.exists' => 'Pegawai yang dipilih tidak terdaftar atau sudah dinonaktifkan.',
            'employee_id.unique' => 'Pegawai ini sudah tertaut dengan akun pengguna lain (termasuk akun nonaktif — silakan aktifkan kembali/Restore akun tersebut di daftar pengguna).',
            'department_id.exists' => 'Departemen yang dipilih tidak terdaftar.',
        ];
    }
}
