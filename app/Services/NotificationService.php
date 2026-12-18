<?php

namespace App\Services;

use App\Models\Disposition;
use App\Models\Letter;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\User;
use App\Notifications\GeneralSystemNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class NotificationService
{
    /**
     * Match letters associated with a specific department (incoming sender, outgoing recipient/pivot, or cc target).
     */
    private static function applyLetterDepartmentMatch(Builder $query, int $deptId): void
    {
        $query->where(function (Builder $q) use ($deptId) {
            $q->where('recipient_department_id', $deptId)
                ->orWhere('sender_department_id', $deptId)
                ->orWhereHas('targetDepartments', fn (Builder $sub) => $sub->where('departments.id', $deptId));
        });
    }

    /**
     * Determine whether a single letter belongs to the given department.
     */
    private static function isLetterInDepartment(Letter $letter, ?int $deptId): bool
    {
        if (! $deptId) {
            return false;
        }

        if ((int) $letter->recipient_department_id === $deptId || (int) $letter->sender_department_id === $deptId) {
            return true;
        }

        if ($letter->relationLoaded('targetDepartments')) {
            return $letter->targetDepartments->contains('id', $deptId);
        }

        return $letter->targetDepartments()->where('departments.id', $deptId)->exists();
    }
    /**
     * Synchronize actionable item notifications for a given user.
     */
    public static function syncActionableNotifications(User $user): void
    {
        $canApproveLetter = $user->hasPermission('approve_letter') || $user->is_pjs_active;
        $canCreateDisposition = $user->hasPermission('create_disposition') || $user->is_pjs_active;

        // 1. Pending Approvals for Outgoing Letters
        if ($canApproveLetter) {
            $pendingLettersQuery = Letter::where('direction', 'outgoing')
                ->where('approval_status', 'pending_approval');

            if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
                if ($user->department_id) {
                    self::applyLetterDepartmentMatch($pendingLettersQuery, (int) $user->department_id);
                } else {
                    $pendingLettersQuery->whereRaw('1 = 0');
                }
            }

            $pendingLetters = $pendingLettersQuery
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingLetters as $letter) {
                $readPerm = $letter->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
                if (! $user->hasPermission($readPerm)) {
                    continue;
                }
                if (! self::hasNotification($user, 'letter_approval', (string) $letter->id)) {
                    $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Persetujuan Surat Keluar',
                        'message' => "Surat {$letter->letter_number} ({$letter->subject}) menunggu persetujuan Anda.",
                        'url' => $url,
                        'type' => 'approval',
                        'reference_type' => 'letter_approval',
                        'reference_id' => (string) $letter->id,
                    ]));
                }
            }
        }

        // 2. Pending Dispositions for Incoming / CC Letters
        if ($canCreateDisposition && $user->hasPermission('read_disposition')) {
            $pendingDispositionsQuery = Letter::whereIn('direction', ['incoming', 'cc'])
                ->doesntHave('dispositions');

            if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
                if ($user->department_id) {
                    self::applyLetterDepartmentMatch($pendingDispositionsQuery, (int) $user->department_id);
                } else {
                    $pendingDispositionsQuery->whereRaw('1 = 0');
                }
            }

            $pendingDispositions = $pendingDispositionsQuery
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingDispositions as $letter) {
                $readPerm = $letter->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
                if (! $user->hasPermission($readPerm)) {
                    continue;
                }
                if (! self::hasNotification($user, 'letter_disposition', (string) $letter->id)) {
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Disposisi Surat Masuk / Tembusan',
                        'message' => "Surat {$letter->letter_number} dari {$letter->sender} belum diberi lembar arahan disposisi.",
                        'url' => route('dispositions.index'),
                        'type' => 'disposition',
                        'reference_type' => 'letter_disposition',
                        'reference_id' => (string) $letter->id,
                    ]));
                }
            }
        }

        // 2b. Assigned Pending Dispositions (Multi-Recipient Sync)
        if ($user->hasPermission('read_disposition')) {
            $assignedDispositions = Disposition::with(['letter', 'sender'])
                ->where(function ($q) use ($user) {
                    $q->whereHas('recipients', function ($rq) use ($user) {
                        $rq->where('user_id', $user->id)
                            ->whereIn('status', ['pending', 'in_progress']);
                    })->orWhere(function ($legacy) use ($user) {
                        $legacy->where('to_user_id', $user->id)
                            ->whereDoesntHave('recipients')
                            ->whereIn('status', ['pending', 'in_progress']);
                    });
                })
                ->latest()
                ->take(5)
                ->get();

            foreach ($assignedDispositions as $disp) {
                if (! self::hasNotification($user, 'disposition_assigned', (string) $disp->id)) {
                    $letterNum = $disp->letter?->letter_number ?? '-';
                    $senderName = $disp->sender?->name ?? 'Pimpinan';
                    $user->notify(new GeneralSystemNotification([
                        'title' => "Disposisi Baru: {$disp->instruction}",
                        'message' => "{$senderName} meneruskan disposisi surat {$letterNum} (Sifat: {$disp->urgency}).",
                        'url' => route('dispositions.index'),
                        'type' => 'disposition',
                        'reference_type' => 'disposition_assigned',
                        'reference_id' => (string) $disp->id,
                    ]));
                }
            }
        }

        // 3. Pending Follow-Up for External Letters (Hanya surat yang sudah disetujui / sah atau masuk/tembusan)
        if ($user->hasPermission('read_letters_external')) {
            $followupQuery = Letter::where('scope', 'external')
                ->whereIn('followup_status', ['pending', 'in_progress'])
                ->where(function ($q) {
                    $q->whereIn('direction', ['incoming', 'cc'])
                        ->orWhere('approval_status', 'approved');
                });

            if ($user->isDepartmentScoped()) {
                if ($user->department_id) {
                    self::applyLetterDepartmentMatch($followupQuery, (int) $user->department_id);
                } else {
                    $followupQuery->whereRaw('1 = 0');
                }
            }

            $pendingFollowups = $followupQuery->latest('letter_date')->take(3)->get();
            foreach ($pendingFollowups as $letter) {
                if (! self::hasNotification($user, 'letter_followup', (string) $letter->id)) {
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Tindak Lanjut Surat Eksternal',
                        'message' => "Tindak lanjut surat {$letter->letter_number}: {$letter->subject}",
                        'url' => route('letters.external'),
                        'type' => 'followup',
                        'reference_type' => 'letter_followup',
                        'reference_id' => (string) $letter->id,
                    ]));
                }
            }
        }

        // 4. Upcoming Meetings (hanya rapat berstatus Terjadwal, bukan arsip lampau, dan sesuai hak akses)
        if ($user->hasPermission('read_meeting')) {
            $today = Carbon::today()->toDateString();
            $meetings = Meeting::where('meeting_date_start', '>=', $today)
                ->where('status', 'Terjadwal')
                ->where('is_past_archive', false)
                ->latest('meeting_date_start')
                ->take(5)
                ->get();

            foreach ($meetings as $meeting) {
                if (! $meeting->canBeAccessedBy($user)) {
                    continue;
                }
                $userEmails = array_filter(array_map(
                    fn ($email) => strtolower(trim((string) $email)),
                    [$user->email, $user->employee?->email]
                ));
                $inviteesLower = is_array($meeting->invitees)
                    ? array_map(fn ($email) => strtolower(trim((string) $email)), $meeting->invitees)
                    : [];
                $isInvited = count(array_intersect($userEmails, $inviteesLower)) > 0;
                $isCreatorOrAdmin = $user->role === 'super_admin' || $user->hasPermission('create_meeting') || $meeting->created_by === $user->id;

                if ($isInvited || $isCreatorOrAdmin) {
                    if (! self::hasNotification($user, 'meeting', (string) $meeting->id)) {
                        $formattedDate = Carbon::parse($meeting->meeting_date_start)->translatedFormat('d M Y');
                        $user->notify(new GeneralSystemNotification([
                            'title' => 'Jadwal Rapat: ' . $meeting->title,
                            'message' => "Rapat {$meeting->meeting_type} ({$meeting->meeting_mode}) dijadwalkan pada {$formattedDate}.",
                            'url' => route('meetings.index'),
                            'type' => 'meeting',
                            'reference_type' => 'meeting',
                            'reference_id' => (string) $meeting->id,
                        ]));
                    }
                }
            }
        }
    }

    /**
     * Notify all selected recipients immediately when a disposition is issued or updated.
     */
    public static function notifyDispositionRecipients(Disposition $disposition, array $recipientUserIds): void
    {
        if (empty($recipientUserIds)) {
            return;
        }

        $disposition->loadMissing(['letter', 'sender']);
        $letterNum = $disposition->letter?->letter_number ?? '-';
        $subject = $disposition->letter?->subject ?? '';
        $senderName = $disposition->sender?->name ?? 'Komisaris';
        $dueText = $disposition->due_date ? Carbon::parse($disposition->due_date)->format('d/m/Y') : '-';

        $recipients = User::whereIn('id', array_unique($recipientUserIds))->get();

        foreach ($recipients as $recipient) {
            // Hapus notifikasi lama untuk disposisi ini agar muncul sebagai unread segar
            $recipient->notifications()
                ->where('data', 'like', '%"reference_id":"' . $disposition->id . '"%')
                ->where('data', 'like', '%"reference_type":"disposition_assigned"%')
                ->delete();

            $recipient->notify(new GeneralSystemNotification([
                'title' => "Disposisi Baru: {$disposition->instruction}",
                'message' => "{$senderName} meneruskan disposisi surat {$letterNum}" . ($subject ? " ({$subject})" : '') . " • Sifat: {$disposition->urgency} • Tenggat: {$dueText}.",
                'url' => route('dispositions.index'),
                'type' => 'disposition',
                'reference_type' => 'disposition_assigned',
                'reference_id' => (string) $disposition->id,
            ]));
        }
    }

    /**
     * Notify meeting creator (and sekretariat/super_admin) when an invitee responds via RSVP link.
     */
    public static function notifyMeetingRsvp(Meeting $meeting, MeetingAttendance $attendance): void
    {
        $participantLabel = $attendance->name ? "{$attendance->name} ({$attendance->email})" : $attendance->email;
        $isDeclined = $attendance->status === 'declined';

        $title = $isDeclined
            ? 'Peserta Berhalangan Hadir (RSVP)'
            : 'Konfirmasi Kehadiran Rapat (RSVP)';

        $reasonText = ($isDeclined && ! empty($attendance->decline_reason))
            ? " Alasan: {$attendance->decline_reason}"
            : '';

        $message = $isDeclined
            ? "{$participantLabel} menyatakan TIDAK HADIR pada rapat \"{$meeting->title}\".{$reasonText}"
            : "{$participantLabel} telah mengonfirmasi HADIR pada rapat \"{$meeting->title}\".";

        $targetUsers = collect();
        if ($meeting->creator) {
            $targetUsers->push($meeting->creator);
        }

        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $admin) {
            if (! $targetUsers->contains('id', $admin->id)) {
                $targetUsers->push($admin);
            }
        }

        $refId = "{$meeting->id}_{$attendance->id}";
        foreach ($targetUsers as $target) {
            if (! ($target->hasPermission('read_meeting') || $target->hasPermission('read_minutes')) || ! $meeting->canBeAccessedBy($target)) {
                continue;
            }

            $target->notifications()
                ->where('data', 'like', '%"reference_type":"meeting_rsvp"%')
                ->where('data', 'like', '%"reference_id":"' . $refId . '"%')
                ->delete();

            $target->notify(new GeneralSystemNotification([
                'title' => $title,
                'message' => $message,
                'url' => route('meetings.show', $meeting->id),
                'type' => 'meeting',
                'reference_type' => 'meeting_rsvp',
                'reference_id' => $refId,
            ]));
        }
    }

    /**
     * Notify Manager / Pimpinan & Super Admin immediately when a new outgoing letter awaits approval.
     */
    public static function notifyPendingLetterApproval(Letter $letter): void
    {
        if ($letter->approval_status !== 'pending_approval') {
            return;
        }

        $readPerm = $letter->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
        $managers = User::with(['permissions:id,name', 'employee:id,department_id'])
            ->get()
            ->filter(function (User $u) use ($readPerm, $letter) {
                if (! $u->hasPermission('approve_letter') || ! $u->hasPermission($readPerm)) {
                    return false;
                }
                if ($u->isDepartmentScoped() && ! $u->is_pjs_active) {
                    return self::isLetterInDepartment($letter, $u->department_id ? (int) $u->department_id : null);
                }

                return true;
            });

        $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');

        foreach ($managers as $mgr) {
            if (! self::hasNotification($mgr, 'letter_approval', (string) $letter->id)) {
                $mgr->notify(new GeneralSystemNotification([
                    'title' => 'Persetujuan Surat Keluar',
                    'message' => "Surat keluar {$letter->letter_number} ({$letter->subject}) menunggu pengesahan Anda.",
                    'url' => $url,
                    'type' => 'approval',
                    'reference_type' => 'letter_approval',
                    'reference_id' => (string) $letter->id,
                ]));
            }
        }
    }

    /**
     * Notify Manager / Pimpinan & Super Admin when a rejected letter is revised and resubmitted.
     */
    public static function notifyResubmittedLetter(Letter $letter): void
    {
        $readPerm = $letter->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
        $managers = User::with(['permissions:id,name', 'employee:id,department_id'])
            ->get()
            ->filter(function (User $u) use ($readPerm, $letter) {
                if (! $u->hasPermission('approve_letter') || ! $u->hasPermission($readPerm)) {
                    return false;
                }
                if ($u->isDepartmentScoped() && ! $u->is_pjs_active) {
                    return self::isLetterInDepartment($letter, $u->department_id ? (int) $u->department_id : null);
                }

                return true;
            });

        $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');

        foreach ($managers as $mgr) {
            $mgr->notifications()
                ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
                ->where('data', 'like', '%"reference_type":"letter_approval"%')
                ->delete();

            $mgr->notify(new GeneralSystemNotification([
                'title' => 'Revisi Surat Keluar Diajukan Kembali',
                'message' => "Surat {$letter->letter_number} ({$letter->subject}) telah direvisi dan diajukan kembali untuk persetujuan Anda.",
                'url' => $url,
                'type' => 'approval',
                'reference_type' => 'letter_approval',
                'reference_id' => (string) $letter->id,
            ]));
        }
    }

    /**
     * Notify letter creator about approval or rejection decision.
     */
    public static function notifyApprovalDecision(Letter $letter): void
    {
        $creator = $letter->creator;
        $readPerm = $letter->scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
        $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');

        if ($letter->approval_status === 'rejected') {
            if ($creator && $creator->hasPermission($readPerm)) {
                $creator->notifications()
                    ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
                    ->where('data', 'like', '%"reference_type":"letter_revision"%')
                    ->delete();

                $creator->notify(new GeneralSystemNotification([
                    'title' => 'Surat Keluar Perlu Revisi',
                    'message' => "Surat {$letter->letter_number} ditolak/diminta revisi oleh Pimpinan" . ($letter->approval_notes ? ": \"{$letter->approval_notes}\"" : '.'),
                    'url' => $url,
                    'type' => 'approval',
                    'reference_type' => 'letter_revision',
                    'reference_id' => (string) $letter->id,
                ]));
            }
        } elseif ($letter->approval_status === 'approved') {
            if ($creator && $creator->hasPermission($readPerm)) {
                $creator->notify(new GeneralSystemNotification([
                    'title' => 'Surat Keluar Disetujui',
                    'message' => "Surat {$letter->letter_number} telah disetujui resmi oleh Pimpinan.",
                    'url' => $url,
                    'type' => 'approval',
                    'reference_type' => 'letter_approved',
                    'reference_id' => (string) $letter->id,
                ]));
            }

            $targetDepartmentIds = $letter->targetDepartments()
                ->pluck('departments.id')
                ->push($letter->recipient_department_id)
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (! empty($targetDepartmentIds)) {
                $deptScopedCodes = MasterRole::where('access_scope', MasterRole::SCOPE_DEPARTMENT_ONLY)
                    ->pluck('code')
                    ->push('auditee')
                    ->unique()
                    ->all();

                $auditees = User::with('permissions:id,name')
                    ->whereIn('role', $deptScopedCodes)
                    ->where(function ($q) use ($targetDepartmentIds) {
                        $q->whereIn('department_id', $targetDepartmentIds)
                            ->orWhereHas('employee', function ($eq) use ($targetDepartmentIds) {
                                $eq->whereIn('department_id', $targetDepartmentIds);
                            });
                    })
                    ->get();

                foreach ($auditees as $auditee) {
                    if (! $auditee->hasPermission($readPerm)) {
                        continue;
                    }
                    if (! self::hasNotification($auditee, 'letter_received', (string) $letter->id)) {
                        $isFollowup = $letter->scope === 'external' && in_array($letter->followup_status, ['pending', 'in_progress'], true);
                        $auditee->notify(new GeneralSystemNotification([
                            'title' => $isFollowup ? 'Tindak Lanjut Surat Eksternal' : 'Surat Resmi Diterima',
                            'message' => $isFollowup
                                ? "Surat resmi {$letter->letter_number} telah disahkan. Mohon tindak lanjuti arahan terkait."
                                : "Surat resmi {$letter->letter_number} ({$letter->subject}) telah diterbitkan untuk unit kerja Anda.",
                            'url' => $url,
                            'type' => $isFollowup ? 'followup' : 'approval',
                            'reference_type' => 'letter_received',
                            'reference_id' => (string) $letter->id,
                        ]));
                    }
                }
            }
        }
    }

    /**
     * Check if a notification with specific reference already exists for the user.
     */
    private static function hasNotification(User $user, string $referenceType, string $referenceId): bool
    {
        return $user->notifications()
            ->where('data', 'like', '%"reference_type":"' . $referenceType . '"%')
            ->where('data', 'like', '%"reference_id":"' . $referenceId . '"%')
            ->exists();
    }
}
