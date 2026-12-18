<?php

namespace App\Http\Requests;

use App\Models\DocumentClassification;
use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $letterId = $this->route('letter')?->id;
        $isCreate = $this->isMethod('POST') && ! $letterId;
        $direction = (string) $this->input('direction', 'incoming');
        $scope = (string) $this->input('scope', 'internal');
        $isOutgoing = $direction === 'outgoing';
        $isIncoming = $direction === 'incoming';
        $isCc = $direction === 'cc';

        $allowedClassifications = DocumentClassification::pluck('name')->all();
        if (empty($allowedClassifications)) {
            $allowedClassifications = ['Biasa', 'Rahasia'];
        }

        return [
            'agenda_number' => ['nullable', 'string', 'max:100'],
            'letter_number' => [
                $isOutgoing ? 'nullable' : 'required',
                'string',
                'max:100',
                Rule::unique('letters', 'letter_number')->ignore($letterId),
            ],
            'scope' => ['required', Rule::in(['internal', 'external'])],
            'direction' => ['required', Rule::in(['incoming', 'outgoing', 'cc'])],
            'letter_type_id' => ['nullable', 'exists:letter_types,id'],
            'letter_type_code' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:255'],
            'sender_department_id' => [
                ($scope === 'internal' && ($isIncoming || $isCc)) ? 'required_without:sender' : 'nullable',
                'nullable',
                'exists:departments,id',
            ],
            'sender' => [
                $isOutgoing ? 'nullable' : (($scope === 'internal' && ($isIncoming || $isCc)) ? 'required_without:sender_department_id' : 'required'),
                'nullable',
                'string',
                'max:255',
            ],
            'sender_pic' => ['nullable', 'string', 'max:150'],
            'recipient_institution' => [
                ($scope === 'external' && $isOutgoing) ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
            'recipient' => [
                $isOutgoing ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
            'recipient_pic' => ['nullable', 'string', 'max:150'],
            'recipient_department_id' => [
                $isCc ? 'required' : 'nullable',
                'exists:departments,id',
            ],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['nullable', 'date'],
            'classification_id' => ['nullable', 'exists:document_classifications,id'],
            'confidentiality' => [
                'nullable',
                Rule::in(array_unique(array_merge($allowedClassifications, ['Biasa', 'Rahasia']))),
            ],
            'followup_status' => [
                'nullable',
                Rule::in(['not_required', 'pending', 'in_progress', 'completed']),
            ],
            'followup_notes' => ['nullable', 'string'],
            'followup_due_date' => ['nullable', 'date'],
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
            'letter_number.required' => 'Nomor surat resmi wajib diisi.',
            'letter_number.unique' => 'Nomor surat sudah terdaftar di sistem.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'sender.required' => 'Asal surat / pengirim wajib diisi.',
            'sender.required_without' => 'Asal surat / departemen pengirim wajib dipilih.',
            'sender_department_id.required_without' => 'Departemen asal surat wajib dipilih.',
            'sender_pic.max' => 'PIC pengirim maksimal 150 karakter.',
            'recipient_institution.required' => 'Instansi tujuan wajib diisi untuk surat keluar eksternal.',
            'recipient_institution.max' => 'Instansi tujuan maksimal 255 karakter.',
            'recipient.required' => 'Tujuan surat (Kepada Yth.) wajib diisi untuk surat keluar.',
            'recipient_pic.max' => 'PIC penerima maksimal 150 karakter.',
            'recipient_department_id.required' => 'Tujuan asli / departemen tujuan wajib dipilih untuk surat tembusan.',
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'confidentiality.in' => 'Klasifikasi kerahasiaan tidak valid. Pilih dari Data Master Kerahasiaan (Biasa / Rahasia).',
            'file.required_without' => 'Minimal 1 berkas lampiran surat wajib diunggah.',
            'attachments.required_without' => 'Minimal 1 berkas lampiran surat wajib diunggah.',
            'file.max' => 'Ukuran file lampiran maksimal 10MB.',
            'attachments.*.max' => 'Ukuran setiap file lampiran maksimal 10MB.',
        ];
    }
}
