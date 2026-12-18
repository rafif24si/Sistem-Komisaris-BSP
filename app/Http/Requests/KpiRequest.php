<?php

namespace App\Http\Requests;

use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KpiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'target_value' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'realization_value' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'kpi_unit_id' => ['nullable', 'exists:kpi_units,id'],
            'unit' => ['required_without:kpi_unit_id', 'nullable', 'string', 'max:50'],
            'kpi_period_id' => ['required', 'exists:kpi_periods,id'],
            'polarity' => ['nullable', Rule::in(['positive', 'negative'])],
            'status' => [
                'nullable',
                Rule::in(['Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai']),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'evidence' => ['nullable', 'file', 'max:10240', AttachmentService::safeFileRule(false)],
            'attachments' => ['nullable', 'array', 'max:15'],
            'attachments.*' => ['file', 'max:10240', AttachmentService::safeFileRule(false)],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama indikator kinerja (KPI) wajib diisi.',
            'category.required' => 'Kategori indikator kinerja wajib dipilih.',
            'target_value.required' => 'Nilai target wajib diisi.',
            'target_value.max' => 'Nilai target maksimal 999.999,99.',
            'realization_value.required' => 'Nilai realisasi capaian saat ini wajib diisi.',
            'realization_value.max' => 'Nilai realisasi capaian maksimal 999.999,99.',
            'unit.required_without' => 'Satuan ukur indikator wajib dipilih dari Data Master Satuan Ukur.',
            'kpi_period_id.required' => 'Tahun periode capaian KPI wajib dipilih.',
            'kpi_period_id.exists' => 'Periode KPI yang dipilih tidak valid.',
            'evidence.max' => 'Ukuran file bukti tidak boleh melebihi 10MB.',
            'attachments.*.max' => 'Ukuran setiap file bukti tidak boleh melebihi 10MB.',
        ];
    }
}
