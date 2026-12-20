<?php

namespace App\Http\Controllers;

use App\Models\Disposition;
use App\Models\FileAttachment;
use App\Models\Kpi;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(FileAttachment $attachment): StreamedResponse
    {
        $user = Auth::user();
        $this->authorizeRead($user, $attachment);

        ActivityLogger::log(
            'DOWNLOAD_ATTACHMENT',
            "Mengunduh berkas lampiran: {$attachment->original_name}"
        );

        return AttachmentService::download($attachment);
    }

    public function preview(FileAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $user = Auth::user();
        $this->authorizeRead($user, $attachment);

        ActivityLogger::log(
            'PREVIEW_ATTACHMENT',
            "Mempratinjau berkas lampiran: {$attachment->original_name}"
        );

        return AttachmentService::preview($attachment);
    }

    public function destroy(FileAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeDelete($user, $attachment);

        $name = $attachment->original_name;
        $deletedPath = $attachment->stored_path;
        $target = $attachment->attachable;
        $attachment->delete();

        $this->syncLegacyPathAfterDelete($target, $deletedPath);

        ActivityLogger::log(
            'DELETE_ATTACHMENT',
            "Menghapus berkas lampiran: {$name}"
        );

        return redirect()->back()->with('success', "Lampiran '{$name}' berhasil dihapus.");
    }

    /**
     * Keep parent's legacy primary file column synced when its referenced attachment is soft-deleted.
     */
    private function syncLegacyPathAfterDelete(mixed $target, ?string $deletedPath): void
    {
        if (! $target || ! $deletedPath) {
            return;
        }

        if ($target instanceof MasterDocument && $target->file_path === $deletedPath) {
            $nextPath = $target->attachments()->value('stored_path') ?? '';
            $target->update(['file_path' => $nextPath]);
        } elseif ($target instanceof Letter && $target->attachment_path === $deletedPath) {
            $nextPath = $target->attachments()->value('stored_path');
            $target->update(['attachment_path' => $nextPath]);
        } elseif ($target instanceof Kpi && $target->evidence_path === $deletedPath) {
            $nextPath = $target->attachments()->value('stored_path');
            $target->update(['evidence_path' => $nextPath]);
        } elseif ($target instanceof Meeting) {
            if ($target->attachment_path === $deletedPath) {
                $nextPath = $target->attachments()->where('stored_path', 'not like', '%/minutes/%')->value('stored_path');
                $target->update(['attachment_path' => $nextPath]);
            }
            if ($target->minutes_attachment_path === $deletedPath) {
                $nextPath = $target->attachments()->where('stored_path', 'like', '%/minutes/%')->value('stored_path');
                $target->update(['minutes_attachment_path' => $nextPath]);
            }
        }
    }

    private function authorizeRead(?User $user, FileAttachment $attachment): void
    {
        if (! $user) {
            abort(403, 'Akses Ditolak.');
        }

        $target = $attachment->attachable;
        if (! $target || (method_exists($target, 'trashed') && $target->trashed())) {
            abort(404, 'Dokumen induk lampiran tidak ditemukan.');
        }

        if ($user->role === 'super_admin') {
            return;
        }

        $isDeptScoped = $user->isDepartmentScoped() && ! $user->is_pjs_active;

        if ($target instanceof Letter) {
            $perm = $target->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
            if (! $user->hasPermission($perm)) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin mengakses lampiran surat ini.');
            }
            if ($isDeptScoped) {
                $deptIds = $target->targetDepartments()->pluck('departments.id')->map(fn ($id) => (int) $id)->all();
                if ($target->recipient_department_id) {
                    $deptIds[] = (int) $target->recipient_department_id;
                }
                if ($target->sender_department_id) {
                    $deptIds[] = (int) $target->sender_department_id;
                }
                $inDept = $user->department_id && in_array((int) $user->department_id, $deptIds, true);
                $isVisible = in_array($target->direction, ['incoming', 'cc'], true) || $target->approval_status === 'approved';
                if (! $inDept || ! $isVisible) {
                    abort(403, 'Akses Ditolak: Lampiran surat ini bukan untuk departemen Anda.');
                }
            }
            return;
        }

        if ($target instanceof Disposition) {
            if (! $user->hasPermission('read_disposition')) {
                abort(403, 'Akses Ditolak.');
            }
            $isAssigned = (int) $target->to_user_id === (int) $user->id
                || $target->recipients()->where('user_id', $user->id)->exists();
            if ($isDeptScoped && ! $isAssigned) {
                abort(403, 'Akses Ditolak: Lampiran disposisi ini bukan ditujukan kepada Anda.');
            }
            return;
        }

        if ($target instanceof Meeting) {
            $isMinutesFile = (bool) $target->is_past_archive
                || str_contains((string) $attachment->stored_path, '/minutes/');
            if ($isMinutesFile) {
                $hasPerm = $user->hasPermission('read_minutes');
            } else {
                $hasPerm = $target->status === 'Selesai'
                    ? ($user->hasPermission('read_minutes') || $user->hasPermission('read_meeting'))
                    : $user->hasPermission('read_meeting');
            }
            if (! $hasPerm || ! $target->canBeAccessedBy($user)) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin mengakses lampiran rapat/notulen ini.');
            }
            return;
        }

        if ($target instanceof MasterDocument) {
            if (! $user->hasPermission('read_sop')) {
                abort(403, 'Akses Ditolak.');
            }
            $isSecret = in_array(strtolower(trim((string) $target->confidentiality)), ['rahasia', 'sangat rahasia'], true);
            $isOwnerDept = $user->department_id !== null
                && $target->department_id !== null
                && (int) $user->department_id === (int) $target->department_id;
            if ($isSecret && $isDeptScoped && ! $isOwnerDept) {
                abort(403, 'Akses Ditolak: Dokumen berklasifikasi Rahasia hanya dapat diunduh unit terkait atau internal Komisaris.');
            }
            return;
        }

        if ($target instanceof Kpi) {
            if (! $user->hasPermission('read_kpi') || $isDeptScoped) {
                abort(403, 'Akses Ditolak: Bukti capaian KPI hanya dapat diunduh oleh pihak internal Komisaris.');
            }
            return;
        }

        abort(403, 'Akses Ditolak.');
    }

    private function authorizeDelete(?User $user, FileAttachment $attachment): void
    {
        if (! $user) {
            abort(403, 'Akses Ditolak.');
        }

        $target = $attachment->attachable;
        if (! $target || (method_exists($target, 'trashed') && $target->trashed())) {
            abort(404, 'Dokumen induk lampiran tidak ditemukan.');
        }

        if ($user->role === 'super_admin') {
            return;
        }

        $isDeptScoped = $user->isDepartmentScoped() && ! $user->is_pjs_active;

        if ($target instanceof Letter) {
            $perm = $target->scope === 'external' ? 'update_letters_external' : 'update_letters_internal';
            if (! $user->hasPermission($perm)) {
                abort(403, 'Akses Ditolak.');
            }
            if ($target->direction === 'outgoing' && $target->approval_status === 'approved') {
                abort(403, 'Akses Ditolak: Lampiran surat keluar yang telah disetujui tidak dapat dihapus.');
            }
            if ($isDeptScoped) {
                if ($target->scope === 'external' && ! $user->hasPermission('create_letters_external')) {
                    abort(403, 'Akses Ditolak: Anda tidak memiliki izin menghapus lampiran surat eksternal.');
                }
                $deptId = $user->department_id ? (int) $user->department_id : null;
                $matchesDept = $deptId !== null && (
                    (int) $target->recipient_department_id === $deptId
                    || (int) $target->sender_department_id === $deptId
                    || $target->targetDepartments()->where('departments.id', $deptId)->exists()
                );
                if (! $matchesDept) {
                    abort(403, 'Akses Ditolak: Anda hanya dapat menghapus lampiran surat departemen Anda.');
                }
            }
            return;
        }

        if ($target instanceof Disposition) {
            if ((int) $target->from_user_id !== (int) $user->id || ! $user->hasPermission('update_disposition')) {
                abort(403, 'Akses Ditolak: Hanya pembuat disposisi atau Super Admin yang dapat menghapus lampiran disposisi.');
            }
            return;
        }

        if ($target instanceof Meeting) {
            if (! $target->canBeAccessedBy($user)) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki akses ke rapat ini.');
            }
            $isMinutesContext = $target->status === 'Selesai'
                || (bool) $target->is_past_archive
                || str_contains((string) $attachment->stored_path, '/minutes/');
            $allowed = $isMinutesContext
                ? $user->hasPermission('update_minutes')
                : $user->hasPermission('update_meeting');
            if (! $allowed) {
                abort(403, 'Akses Ditolak.');
            }
            return;
        }

        if ($target instanceof MasterDocument) {
            if (! $user->hasPermission('update_sop')) {
                abort(403, 'Akses Ditolak.');
            }
            $isSecret = in_array(strtolower(trim((string) $target->confidentiality)), ['rahasia', 'sangat rahasia'], true);
            $isOwnerDept = $user->department_id !== null
                && $target->department_id !== null
                && (int) $user->department_id === (int) $target->department_id;
            if ($isSecret && $isDeptScoped && ! $isOwnerDept) {
                abort(403, 'Akses Ditolak: Anda tidak dapat menghapus lampiran dokumen rahasia unit lain.');
            }
            return;
        }

        if ($target instanceof Kpi) {
            if (! $user->hasPermission('update_kpi') || $isDeptScoped) {
                abort(403, 'Akses Ditolak.');
            }
            return;
        }

        abort(403, 'Akses Ditolak.');
    }
}
