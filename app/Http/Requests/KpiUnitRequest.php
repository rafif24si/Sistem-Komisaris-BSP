<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KpiUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    public function rules(): array
    {
        $id = $this->route('kpi_unit')?->id ?? $this->route('kpi_unit');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('kpi_units', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'symbol' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama satuan ukur KPI wajib diisi.',
            'name.unique' => 'Satuan ukur KPI ini sudah terdaftar.',
        ];
    }
}
