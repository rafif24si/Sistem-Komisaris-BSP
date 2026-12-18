<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentClassificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    public function rules(): array
    {
        $id = $this->route('document_classification')?->id ?? $this->route('document_classification');

        return [
            'code' => [
                'required', 'string', 'max:50', 'alpha_dash',
                Rule::unique('document_classifications', 'code')->ignore($id)->whereNull('deleted_at'),
            ],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('document_classifications', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode klasifikasi wajib diisi.',
            'code.unique' => 'Kode klasifikasi ini sudah terdaftar.',
            'name.required' => 'Nama status / kerahasiaan wajib diisi.',
            'name.unique' => 'Nama status / kerahasiaan ini sudah terdaftar.',
        ];
    }
}
