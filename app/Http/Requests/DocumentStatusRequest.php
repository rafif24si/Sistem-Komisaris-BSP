<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('document_status')?->id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('document_statuses', 'code')->ignore($id)->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('document_statuses', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode status kelayakan wajib diisi.',
            'code.regex' => 'Kode status hanya boleh berisi huruf, angka, dan garis bawah (_).',
            'code.unique' => 'Kode status kelayakan sudah terdaftar.',
            'name.required' => 'Nama status kelayakan wajib diisi.',
            'name.unique' => 'Nama status kelayakan sudah terdaftar.',
        ];
    }
}
