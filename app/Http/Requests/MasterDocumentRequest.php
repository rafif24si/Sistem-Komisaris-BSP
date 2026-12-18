<?php

namespace App\Http\Requests;

use App\Models\DocumentClassification;
use App\Models\DocumentStatus;
use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $documentId = $this->route('master_document')?->id ?? $this->route('document')?->id;
        $isCreate = $this->isMethod('POST') && ! $documentId;

        $documentNumberRules = ['required', 'string', 'max:100'];
        if ($documentId) {
            $documentNumberRules[] = Rule::unique('master_documents', 'document_number')->ignore($documentId);
        }

        $allowedClassifications = DocumentClassification::pluck('name')->all();
        if (empty($allowedClassifications)) {
            $allowedClassifications = ['Biasa', 'Rahasia'];
        }

        $allowedStatuses = DocumentStatus::pluck('code')->all();
        $allowedStatuses = array_unique(array_merge($allowedStatuses, ['TERKENDALI', 'TIDAK_TERKENDALI', 'KADALUARSA']));

        return [
            'document_number' => $documentNumberRules,
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'document_type_id' => ['required', 'exists:document_types,id'],
            'version' => ['nullable', 'string', 'max:10'],
            'effective_date' => ['required', 'date'],
            'expired_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'document_status_id' => ['nullable', 'exists:document_statuses,id'],
            'control_status' => ['required', Rule::in($allowedStatuses)],
            'classification_id' => ['nullable', 'exists:document_classifications,id'],
            'confidentiality' => [
                'nullable',
                Rule::in(array_unique(array_merge($allowedClassifications, ['Biasa', 'Rahasia']))),
            ],
            'file' => [
                $isCreate ? 'required_without:attachments' : 'nullable',
                'file',
                'max:10240',
                AttachmentService::safeFileRule(false),
            ],
            'attachments' => [
                $isCreate ? 'required_without:file' : 'nullable',
                'array',
                'max:15',
            ],
            'attachments.*' => [
                'file',
                'max:10240',
                AttachmentService::safeFileRule(false),
            ],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'document_number.unique' => 'Nomor dokumen sudah digunakan oleh dokumen lain.',
            'title.required' => 'Judul dokumen wajib diisi.',
            'department_id.required' => 'Departemen pemilik dokumen wajib dipilih.',
            'document_type_id.required' => 'Tipe dokumen master wajib dipilih.',
            'effective_date.required' => 'Tanggal berlaku dokumen wajib diisi.',
            'control_status.in' => 'Status kelayakan dokumen tidak valid. Pilih dari Data Master Status Kelayakan Dokumen.',
            'confidentiality.in' => 'Klasifikasi kerahasiaan tidak valid. Pilih dari Data Master Kerahasiaan (Biasa / Rahasia).',
            'file.required_without' => 'Minimal 1 berkas dokumen wajib diunggah.',
            'attachments.required_without' => 'Minimal 1 berkas dokumen wajib diunggah.',
            'file.max' => 'Ukuran file dokumen maksimal 10MB.',
            'attachments.*.max' => 'Ukuran setiap file dokumen maksimal 10MB.',
        ];
    }
}
