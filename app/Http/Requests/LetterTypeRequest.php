<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LetterTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    public function rules(): array
    {
        $id = $this->route('letter_type')?->id ?? $this->route('letter_type');

        return [
            'code' => [
                'required', 'string', 'max:30', 'alpha_dash',
                Rule::unique('letter_types', 'code')->ignore($id)->whereNull('deleted_at'),
            ],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('letter_types', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode jenis surat wajib diisi.',
            'code.unique' => 'Kode jenis surat ini sudah terdaftar.',
            'code.alpha_dash' => 'Kode jenis surat hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'name.required' => 'Nama jenis surat wajib diisi.',
            'name.unique' => 'Nama jenis surat ini sudah terdaftar.',
        ];
    }
}
