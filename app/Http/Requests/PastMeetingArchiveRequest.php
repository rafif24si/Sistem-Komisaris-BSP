<?php

namespace App\Http\Requests;

use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PastMeetingArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasPermission('create_minutes');
    }

    public function rules(): array
    {
        $inputMode = (string) $this->input('input_mode', 'upload');
        $isUpload = $inputMode !== 'manual';

        return [
            'title' => ['required', 'string', 'max:255'],
            'letter_number' => ['nullable', 'string', 'max:100'],
            'sub_agenda' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_date_start' => ['required', 'date'],
            'meeting_date_end' => ['nullable', 'date', 'after_or_equal:meeting_date_start'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'meeting_type' => ['required', 'string', 'max:255'],
            'meeting_mode' => ['nullable', Rule::in(['Offline', 'Online'])],
            'platform' => ['nullable', 'string', 'max:255'],
            'confidentiality' => ['required', Rule::in(['Umum', 'Terbatas'])],
            'input_mode' => ['nullable', Rule::in(['upload', 'manual'])],
            'minutes_attachment' => [
                $isUpload ? 'required_without:minutes_attachments' : 'nullable',
                'nullable',
                'file',
                'max:10240',
                AttachmentService::safeFileRule(true),
            ],
            'minutes_attachments' => [
                $isUpload ? 'required_without:minutes_attachment' : 'nullable',
                'nullable',
                'array',
                'max:15',
            ],
            'minutes_attachments.*' => [
                'file',
                'max:10240',
                AttachmentService::safeFileRule(true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul atau agenda rapat wajib diisi.',
            'meeting_date_start.required' => 'Tanggal rapat wajib diisi.',
            'meeting_date_end.after_or_equal' => 'Tanggal selesai rapat tidak boleh mendahului tanggal rapat.',
            'start_time.regex' => 'Format waktu mulai rapat tidak valid.',
            'end_time.regex' => 'Format waktu selesai rapat tidak valid.',
            'meeting_type.required' => 'Jenis rapat wajib dipilih.',
            'confidentiality.required' => 'Sifat rapat wajib dipilih.',
            'confidentiality.in' => 'Sifat rapat harus berupa Umum atau Terbatas.',
            'minutes_attachment.required_without' => 'Minimal 1 berkas file notulen wajib diunggah.',
            'minutes_attachments.required_without' => 'Minimal 1 berkas file notulen wajib diunggah.',
            'minutes_attachment.max' => 'Ukuran file notulen maksimal 10MB.',
            'minutes_attachments.*.max' => 'Ukuran setiap file notulen maksimal 10MB.',
        ];
    }
}
