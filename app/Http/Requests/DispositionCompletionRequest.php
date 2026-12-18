<?php

namespace App\Http\Requests;

use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispositionCompletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed'])],
            'completion_notes' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array', 'max:15'],
            'attachments.*' => ['file', 'max:10240', AttachmentService::safeFileRule(false)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status tindak lanjut disposisi wajib dipilih.',
            'attachments.*.max' => 'Ukuran setiap file lampiran disposisi maksimal 10MB.',
        ];
    }
}
