<?php

namespace App\Services;

use App\Models\FileAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentService
{
    /**
     * Dangerous executable/script extensions strictly blocked across all uploads.
     *
     * @var list<string>
     */
    public const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'pht',
        'exe', 'com', 'msi', 'dll', 'scr', 'bat', 'cmd', 'sh', 'bash', 'zsh', 'ps1', 'vbs', 'vbe', 'wsf',
        'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx', 'svg', 'svgz', 'html', 'htm', 'xhtml',
        'asp', 'aspx', 'jsp', 'jspx', 'cgi', 'pl', 'py', 'rb', 'jar', 'war', 'htaccess',
    ];

    /**
     * Standard safe document/image extensions for general modules.
     *
     * @var list<string>
     */
    public const STANDARD_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    /**
     * Extended safe document/archive extensions for e-Notulen & general multi-file attachments.
     *
     * @var list<string>
     */
    public const EXTENDED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'rtf', 'odt', 'ods', 'odp',
        'jpg', 'jpeg', 'png', 'webp', 'zip',
    ];

    /**
     * Validation closure enforcing safe extension & blocking executable payloads.
     */
    public static function safeFileRule(bool $extended = false): \Closure
    {
        $allowed = $extended ? self::EXTENDED_EXTENSIONS : self::STANDARD_EXTENSIONS;

        return function (string $attribute, mixed $value, \Closure $fail) use ($allowed): void {
            if (! $value instanceof UploadedFile) {
                return;
            }

            $originalName = strtolower((string) $value->getClientOriginalName());
            $clientExt = strtolower((string) $value->getClientOriginalExtension());
            $guessedExt = strtolower((string) ($value->extension() ?: $value->guessExtension() ?: ''));

            // Block double extensions containing executable segments (e.g. shell.php.pdf)
            $parts = explode('.', $originalName);
            if (count($parts) > 2) {
                $middleSegments = array_slice($parts, 1, -1);
                foreach ($middleSegments as $seg) {
                    if (in_array($seg, self::BLOCKED_EXTENSIONS, true)) {
                        $fail('Format nama file mengandung ekstensi berbahaya dan ditolak demi keamanan.');
                        return;
                    }
                }
            }

            if (in_array($clientExt, self::BLOCKED_EXTENSIONS, true) || in_array($guessedExt, self::BLOCKED_EXTENSIONS, true)) {
                $fail('Ekstensi berkas berbahaya tidak diizinkan untuk diunggah.');
                return;
            }

            if (! in_array($clientExt, $allowed, true) && ! in_array($guessedExt, $allowed, true)) {
                $fail('Format berkas tidak didukung. Format yang diizinkan: ' . strtoupper(implode(', ', $allowed)) . '.');
                return;
            }

            $mime = strtolower((string) $value->getMimeType());
            $blockedMimes = [
                'application/x-httpd-php',
                'text/x-php',
                'application/x-sh',
                'application/x-msdownload',
                'application/x-dosexec',
                'application/javascript',
                'text/javascript',
                'text/html',
                'image/svg+xml',
            ];
            if (in_array($mime, $blockedMimes, true)) {
                $fail('Tipe MIME berkas terdeteksi tidak aman dan ditolak oleh sistem.');
            }
        };
    }

    /**
     * Store one or multiple uploaded files in private local storage and attach to model.
     *
     * @param  array<int, UploadedFile|null>  $files
     * @return Collection<int, FileAttachment>
     */
    public static function storeMany(
        Model $attachable,
        array $files,
        string $directory,
        string $prefix = 'file',
        bool $extended = false,
        ?int $uploadedBy = null
    ): Collection {
        $allowed = $extended ? self::EXTENDED_EXTENSIONS : self::STANDARD_EXTENSIONS;
        $stored = collect();
        $userId = $uploadedBy ?? Auth::id();

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $originalName = trim((string) $file->getClientOriginalName()) ?: 'dokumen.pdf';
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $safeBase = Str::limit(Str::slug($baseName ?: $prefix), 70, '') ?: $prefix;

            $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $zipBasedOffice = ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'];

            if ($mimeExt === 'zip' && in_array($clientExt, $zipBasedOffice, true) && in_array($clientExt, $allowed, true)) {
                $ext = $clientExt;
            } elseif (in_array($mimeExt, $allowed, true)) {
                $ext = $mimeExt;
            } elseif (in_array($clientExt, $allowed, true)) {
                $ext = $clientExt;
            } else {
                $ext = 'pdf';
            }

            if (in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
                continue;
            }

            $uniqueSuffix = time() . '_' . Str::lower(Str::random(6));
            $storedName = "{$prefix}_{$safeBase}_{$uniqueSuffix}.{$ext}";
            $cleanDir = 'private/' . trim(str_replace('private/', '', trim($directory, '/')), '/');
            $path = $file->storeAs($cleanDir, $storedName, 'local');

            $attachment = FileAttachment::create([
                'attachable_type' => $attachable->getMorphClass(),
                'attachable_id' => $attachable->getKey(),
                'original_name' => Str::limit($originalName, 250, ''),
                'stored_path' => $path,
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => (int) ($file->getSize() ?: 0),
                'uploaded_by' => $userId,
            ]);

            $stored->push($attachment);
        }

        return $stored;
    }

    /**
     * Soft-delete specific attachments belonging to the given attachable model.
     *
     * @param  array<int, int|string>  $attachmentIds
     */
    public static function deleteByIds(Model $attachable, array $attachmentIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $attachmentIds))));
        if (empty($ids)) {
            return 0;
        }

        return FileAttachment::where('attachable_type', $attachable->getMorphClass())
            ->where('attachable_id', $attachable->getKey())
            ->whereIn('id', $ids)
            ->delete();
    }

    /**
     * Download an attachment from private storage safely.
     */
    public static function download(FileAttachment $attachment): StreamedResponse
    {
        if (! $attachment->stored_path || ! Storage::disk('local')->exists($attachment->stored_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan di server.');
        }

        return Storage::disk('local')->download(
            $attachment->stored_path,
            $attachment->original_name ?: basename($attachment->stored_path)
        );
    }

    /**
     * Stream inline preview for safe PDF/image files; fallback to download for other types.
     */
    public static function preview(FileAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        if (! $attachment->stored_path || ! Storage::disk('local')->exists($attachment->stored_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan di server.');
        }

        $ext = strtolower(pathinfo($attachment->stored_path, PATHINFO_EXTENSION));
        $previewable = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        if (! in_array($ext, $previewable, true)) {
            return self::download($attachment);
        }

        $fullPath = Storage::disk('local')->path($attachment->stored_path);

        return response()->file($fullPath, [
            'Content-Type' => $attachment->mime_type ?: mime_content_type($fullPath) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="' . addslashes($attachment->original_name ?: basename($attachment->stored_path)) . '"',
        ]);
    }
}
