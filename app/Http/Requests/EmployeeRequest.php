<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $employeeId = $this->route('employee')?->id ?? $this->route('employee');

        $emailRules = [
            'required',
            'string',
            'email',
            'max:255',
            Rule::unique('employees', 'email')
                ->ignore($employeeId)
                ->whereNull('deleted_at'),
            function (string $attribute, mixed $value, \Closure $fail): void {
                $normalized = strtolower(trim((string) $value));
                $isSuperAdminEmail = User::withTrashed()
                    ->where('role', 'super_admin')
                    ->whereRaw('LOWER(email) = ?', [$normalized])
                    ->exists();
                if ($isSuperAdminEmail) {
                    $fail('Email akun Super Admin tidak dapat dimasukkan ke Data Master Pegawai.');
                }
            },
        ];

        // Saat memperbarui pegawai yang tertaut akun pengguna, pastikan email tidak bentrok dengan akun pengguna lain
        if ($employeeId) {
            $linkedUserIds = User::withTrashed()
                ->where('employee_id', $employeeId)
                ->pluck('id')
                ->all();

            if (! empty($linkedUserIds)) {
                $emailRules[] = Rule::unique('users', 'email')
                    ->whereNotIn('id', $linkedUserIds);
            }
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRules,
            'department_id' => ['nullable', 'exists:departments,id'],
            'position' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama pegawai wajib diisi.',
            'email.required' => 'Alamat email pegawai wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email pegawai ini sudah terdaftar.',
            'department_id.exists' => 'Departemen yang dipilih tidak valid.',
        ];
    }
}

