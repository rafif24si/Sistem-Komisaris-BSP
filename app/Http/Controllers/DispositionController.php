<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispositionCompletionRequest;
use App\Http\Requests\DispositionRequest;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DispositionRecipient;
use App\Models\Letter;
use App\Models\MasterRole;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class DispositionController extends Controller
{
    /**
     * Check whether a department-scoped user can access a given letter.
     */
    private function isLetterInUserDepartment(Letter $letter, User $user): bool
    {
        if (! $user->department_id) {
            return false;
        }
        $deptId = (int) $user->department_id;

        return (int) $letter->recipient_department_id === $deptId
            || (int) $letter->sender_department_id === $deptId
            || $letter->targetDepartments()->where('departments.id', $deptId)->exists();
    }

    /**
     * Display a listing of dispositions.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_disposition')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Lembar Disposisi.');
        }

        $canCreateDisposition = $user->hasPermission('create_disposition');
        if ($user->isDepartmentScoped() && ! $canCreateDisposition) {
            $tab = 'received';
        } else {
            $defaultTab = $canCreateDisposition ? 'all' : 'received';
            $tab = $request->input('tab', $defaultTab);
        }

        $search = $request->input('search');
        $urgency = $request->input('urgency');
        $status = $request->input('status');
        $year = $request->input('year');

        $query = Disposition::with([
            'letter.attachments',
            'letter.targetDepartments:id',
            'sender.department',
            'recipient.department',
            'recipients.user.department',
            'recipients.user.employee.department',
            'attachments',
        ]);

        if ($year) {
            $query->whereYear('due_date', $year);
        }

        if (($user->isDepartmentScoped() && ! $canCreateDisposition) || $tab === 'received') {
            $query->where(function ($q) use ($user) {
                $q->where('to_user_id', $user->id)
                    ->orWhereHas('recipients', function ($rq) use ($user) {
                        $rq->where('user_id', $user->id);
                    });
            });
        } elseif ($tab === 'given') {
            if ($user->role === 'super_admin') {
                // Super Admin dapat melihat seluruh disposisi yang pernah diterbitkan
            } elseif ($user->is_pjs_active && ! empty($user->pjs_role)) {
                $pjsRole = $user->pjs_role;
                $query->where(function ($q) use ($user, $pjsRole) {
                    $q->where('from_user_id', $user->id)
                        ->orWhereHas('sender', function ($sq) use ($pjsRole) {
                            $sq->withTrashed()->where('role', $pjsRole);
                        });
                });
            } else {
                $query->where('from_user_id', $user->id);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('letter', function ($lq) use ($search) {
                    $lq->where('subject', 'like', "%{$search}%")
                        ->orWhere('letter_number', 'like', "%{$search}%");
                })
                    ->orWhereHas('recipient', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('recipients.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('sender', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('completion_notes', 'like', "%{$search}%");
            });
        }

        if ($urgency) {
            $query->where('urgency', $urgency);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $dispositions = $query->orderByDesc('due_date')->orderByDesc('id')->paginate(10)->withQueryString();

        // Hanya tawarkan surat (Masuk, Keluar, Tembusan) yang BELUM pernah didisposisi
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active && ! $canCreateDisposition) {
            $incomingLetters = collect();
        } else {
            $incomingLettersQuery = Letter::whereDoesntHave('dispositions')
                ->orderByDesc('letter_date')
                ->orderByDesc('id');

            if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
                if ($user->department_id) {
                    $deptId = (int) $user->department_id;
                    $incomingLettersQuery->where(function (Builder $dq) use ($deptId) {
                        $dq->where('recipient_department_id', $deptId)
                            ->orWhere('sender_department_id', $deptId)
                            ->orWhereHas('targetDepartments', fn (Builder $sub) => $sub->where('departments.id', $deptId));
                    })->where(function ($q) {
                        $q->whereIn('direction', ['incoming', 'cc'])
                            ->orWhere('approval_status', 'approved');
                    });
                } else {
                    $incomingLettersQuery->whereRaw('1 = 0');
                }
            }

            $incomingLetters = $incomingLettersQuery
                ->limit(200)
                ->get(['id', 'letter_number', 'subject', 'sender', 'recipient_institution', 'recipient', 'scope', 'direction', 'letter_date']);
        }

        $masterRolesMap = MasterRole::withTrashed()->pluck('name', 'code')->all();

        $staffUsers = User::with(['department', 'employee.department', 'permissions'])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'role',
                'department_id',
                'employee_id',
                'has_custom_permissions',
                'is_pjs',
                'pjs_role',
                'pjs_start_date',
                'pjs_end_date',
            ])
            ->filter(fn (User $u) => $u->hasPermission('read_disposition'))
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'role_label' => $masterRolesMap[$u->role] ?? null,
                'department' => $u->department ?? $u->employee?->department,
                'position' => $u->employee?->position,
            ])
            ->values();

        $dispQuery = Disposition::with('letter');
        if (($user->isDepartmentScoped() && ! $canCreateDisposition) || $tab === 'received') {
            $dispQuery->where(function ($q) use ($user) {
                $q->where('to_user_id', $user->id)
                    ->orWhereHas('recipients', fn ($rq) => $rq->where('user_id', $user->id));
            });
        } elseif ($tab === 'given' && $user->role !== 'super_admin') {
            if ($user->is_pjs_active && ! empty($user->pjs_role)) {
                $pjsRole = $user->pjs_role;
                $dispQuery->where(function ($q) use ($user, $pjsRole) {
                    $q->where('from_user_id', $user->id)
                        ->orWhereHas('sender', fn ($sq) => $sq->withTrashed()->where('role', $pjsRole));
                });
            } else {
                $dispQuery->where('from_user_id', $user->id);
            }
        }

        $availableYears = $dispQuery->whereNotNull('due_date')
            ->selectRaw('DISTINCT YEAR(due_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        $dispositionInstructions = DispositionInstruction::where('is_active', true)
            ->orderBy('order_index')
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return Inertia::render('Dispositions/Index', [
            'dispositions' => $dispositions,
            'incomingLetters' => $incomingLetters,
            'staffUsers' => $staffUsers,
            'dispositionInstructions' => $dispositionInstructions,
            'availableYears' => $availableYears,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'urgency' => $urgency,
                'status' => $status,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Store a newly created multi-recipient disposition.
     */
    public function store(DispositionRequest $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('create_disposition')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menerbitkan lembar disposisi.');
        }

        $data = $request->validated();
        $letter = Letter::findOrFail($data['letter_id']);

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            $isOwnDept = $this->isLetterInUserDepartment($letter, $user);
            $isAllowedOutgoing = $letter->direction !== 'outgoing' || $letter->approval_status === 'approved';
            if (! $isOwnDept || ! $isAllowedOutgoing) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mendisposisikan surat sah milik departemen Anda sendiri.');
            }
        }

        $recipientIds = $this->extractRecipientIds($data);
        unset($data['recipient_ids'], $data['attachments'], $data['remove_attachment_ids']);

        $data['from_user_id'] = Auth::id();
        $data['to_user_id'] = $recipientIds[0] ?? null;
        $data['status'] = 'pending';

        $uploadedFiles = (array) $request->file('attachments', []);

        $disposition = DB::transaction(function () use ($data, $recipientIds, $uploadedFiles, $user) {
            $disposition = Disposition::create($data);

            foreach ($recipientIds as $uid) {
                DispositionRecipient::create([
                    'disposition_id' => $disposition->id,
                    'user_id' => $uid,
                    'status' => 'pending',
                ]);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($disposition, $uploadedFiles, 'dispositions', 'disposisi', false, $user->id);
                if ($stored->isNotEmpty()) {
                    $disposition->update(['attachment_path' => $stored->first()->stored_path]);
                }
            }

            return $disposition;
        });

        NotificationService::notifyDispositionRecipients($disposition, $recipientIds);

        $recipientNames = User::whereIn('id', $recipientIds)->pluck('name')->implode(', ');

        ActivityLogger::log(
            'CREATE_DISPOSITION',
            "Menerbitkan disposisi instruksi '{$disposition->instruction}' (Sifat Perintah: {$disposition->urgency}) pada surat {$letter?->letter_number} kepada: {$recipientNames}"
        );

        return redirect()->route('dispositions.index')
            ->with('success', 'Lembar disposisi berhasil diterbitkan dan notifikasi telah dikirim ke seluruh penerima.');
    }

    /**
     * Update the specified disposition details and sync recipients.
     */
    public function update(DispositionRequest $request, Disposition $disposition): RedirectResponse
    {
        $user = Auth::user();
        $isOwnerOrAdmin = $user && ((int) $disposition->from_user_id === (int) $user->id || $user->role === 'super_admin');
        if (! $user?->hasPermission('update_disposition') || (! $user->hasPermission('create_disposition') && $user->role !== 'super_admin') || ! $isOwnerOrAdmin) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui instruksi disposisi ini.');
        }

        $data = $request->validated();

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            $targetLetterId = $data['letter_id'] ?? $disposition->letter_id;
            $targetLetter = Letter::findOrFail($targetLetterId);
            $isOwnDept = $this->isLetterInUserDepartment($targetLetter, $user);
            $isAllowedOutgoing = $targetLetter->direction !== 'outgoing' || $targetLetter->approval_status === 'approved';
            if (! $isOwnDept || ! $isAllowedOutgoing) {
                abort(403, 'Akses Ditolak: Anda hanya berhak menautkan disposisi ke surat sah milik departemen Anda sendiri.');
            }
        }

        $recipientIds = $this->extractRecipientIds($data);
        $removeIds = $data['remove_attachment_ids'] ?? [];
        unset($data['recipient_ids'], $data['attachments'], $data['remove_attachment_ids']);

        $data['to_user_id'] = $recipientIds[0] ?? $disposition->to_user_id;
        $uploadedFiles = (array) $request->file('attachments', []);
        $toAdd = [];

        DB::transaction(function () use ($disposition, $data, $recipientIds, $removeIds, $uploadedFiles, $user, &$toAdd) {
            $disposition->update($data);

            $existingUserIds = $disposition->recipients()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
            $toAdd = array_values(array_diff($recipientIds, $existingUserIds));
            $toRemove = array_values(array_diff($existingUserIds, $recipientIds));

            if (! empty($toRemove)) {
                $disposition->recipients()->whereIn('user_id', $toRemove)->delete();
            }

            foreach ($toAdd as $uid) {
                DispositionRecipient::firstOrCreate(
                    ['disposition_id' => $disposition->id, 'user_id' => $uid],
                    ['status' => 'pending']
                );
            }

            $remainingRecipients = $disposition->recipients()->get();
            if ($remainingRecipients->count() > 0) {
                $allCompleted = $remainingRecipients->every(fn ($r) => $r->status === 'completed');
                $anyProgressed = $remainingRecipients->contains(fn ($r) => in_array($r->status, ['in_progress', 'completed'], true));
                $aggregateStatus = $allCompleted ? 'completed' : ($anyProgressed ? 'in_progress' : 'pending');

                $disposition->update([
                    'status' => $aggregateStatus,
                    'completed_at' => $allCompleted ? ($disposition->completed_at ?? Carbon::now()) : null,
                ]);
            }

            if (! empty($removeIds)) {
                AttachmentService::deleteByIds($disposition, $removeIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($disposition, $uploadedFiles, 'dispositions', 'disposisi', false, $user->id);
                if ($stored->isNotEmpty()) {
                    $disposition->update(['attachment_path' => $stored->first()->stored_path]);
                }
            } else {
                $firstRemaining = $disposition->attachments()->first();
                $disposition->update(['attachment_path' => $firstRemaining?->stored_path]);
            }
        });

        if (! empty($toAdd)) {
            NotificationService::notifyDispositionRecipients($disposition, $toAdd);
        }

        ActivityLogger::log(
            'UPDATE_DISPOSITION',
            "Memperbarui arahan disposisi pada surat {$disposition->letter?->letter_number}"
        );

        return redirect()->back()
            ->with('success', 'Arahan lembar disposisi berhasil diperbarui.');
    }

    /**
     * Update disposition completion status, notes, and optional signed attachments.
     */
    public function updateStatus(DispositionCompletionRequest $request, Disposition $disposition): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('update_disposition')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui status disposisi.');
        }

        $recipientRow = $disposition->recipients()->where('user_id', $user->id)->first();
        $isAssigned = (bool) $recipientRow || (int) $disposition->to_user_id === (int) $user->id;
        $isSenderOrAdmin = (int) $disposition->from_user_id === (int) $user->id || $user->role === 'super_admin';

        if (! $isAssigned && ! $isSenderOrAdmin) {
            abort(403, 'Akses Ditolak: Anda hanya dapat menindaklanjuti lembar disposisi yang ditugaskan kepada Anda.');
        }

        $data = $request->validated();
        $completedAt = $data['status'] === 'completed' ? Carbon::now() : null;
        $uploadedFiles = (array) $request->file('attachments', []);

        DB::transaction(function () use ($disposition, $recipientRow, $isSenderOrAdmin, $data, $completedAt, $uploadedFiles, $user) {
            if ($recipientRow) {
                $recipientRow->update([
                    'status' => $data['status'],
                    'completion_notes' => $data['completion_notes'] ?? $recipientRow->completion_notes,
                    'completed_at' => $completedAt,
                ]);
            }

            $allRecipients = $disposition->recipients()->get();
            if ($allRecipients->count() > 0 && ($recipientRow || ! $isSenderOrAdmin)) {
                $allCompleted = $allRecipients->every(fn ($r) => $r->status === 'completed');
                $anyProgressed = $allRecipients->contains(fn ($r) => in_array($r->status, ['in_progress', 'completed'], true));
                $aggregateStatus = $allCompleted ? 'completed' : ($anyProgressed ? 'in_progress' : 'pending');

                $disposition->update([
                    'status' => $aggregateStatus,
                    'completion_notes' => $data['completion_notes'] ?? $disposition->completion_notes,
                    'completed_at' => $allCompleted ? Carbon::now() : null,
                ]);
            } else {
                $disposition->update([
                    'status' => $data['status'],
                    'completion_notes' => $data['completion_notes'] ?? $disposition->completion_notes,
                    'completed_at' => $completedAt,
                ]);

                foreach ($allRecipients as $row) {
                    $rowUpdate = [
                        'status' => $data['status'],
                        'completed_at' => $completedAt,
                    ];
                    if (empty($row->completion_notes) && ! empty($data['completion_notes'])) {
                        $rowUpdate['completion_notes'] = $data['completion_notes'];
                    }
                    $row->update($rowUpdate);
                }
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($disposition, $uploadedFiles, 'dispositions', 'disposisi', false, $user->id);
                if ($stored->isNotEmpty() && ! $disposition->attachment_path) {
                    $disposition->update(['attachment_path' => $stored->first()->stored_path]);
                }
            }
        });

        ActivityLogger::log(
            'UPDATE_DISPOSITION_STATUS',
            "Memperbarui status penyelesaian disposisi surat {$disposition->letter?->letter_number} menjadi {$data['status']}"
        );

        return redirect()->back()
            ->with('success', 'Status tindak lanjut disposisi berhasil diperbarui.');
    }

    /**
     * Export official Disposition Sheet as PDF (Komisaris PT Bumi Siak Pusako).
     */
    public function exportPdf(Disposition $disposition): HttpResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_disposition')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lembar disposisi.');
        }

        $isAssigned = (int) $disposition->to_user_id === (int) $user->id
            || (int) $disposition->from_user_id === (int) $user->id
            || $disposition->recipients()->where('user_id', $user->id)->exists();
        $isPrivileged = ! $user->isDepartmentScoped() || (bool) $user->is_pjs_active;

        if (! $isAssigned && ! $isPrivileged) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lembar disposisi ini.');
        }

        $disposition->load([
            'letter.recipientDepartment',
            'sender.department',
            'sender.employee.department',
            'recipient.department',
            'recipients.user.department',
            'recipients.user.employee.department',
        ]);

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        $allInstructions = DispositionInstruction::where('is_active', true)
            ->orderBy('order_index')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        ActivityLogger::log(
            'EXPORT_DISPOSITION_PDF',
            "Mengunduh PDF lembar disposisi resmi untuk surat {$disposition->letter?->letter_number}"
        );

        $safeLetterNum = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $disposition->letter?->letter_number ?? "Disposisi_{$disposition->id}");
        $fileName = "Lembar_Disposisi_{$safeLetterNum}.pdf";

        $sender = $disposition->sender;
        $signerName = $sender ? $sender->getFormalSignerName() : User::DEFAULT_COMMISSIONER_NAME;
        $senderTitle = $sender?->position
            ?: ($sender?->role && $sender->role !== 'super_admin'
                ? (MasterRole::withTrashed()->where('code', $sender->role)->value('name')
                    ?: ($sender->role === 'manager_spi' ? 'Manager' : ucwords(str_replace('_', ' ', $sender->role))))
                : 'Komisaris');

        $pdf = Pdf::loadView('pdf.disposition', [
            'disposition' => $disposition,
            'allInstructions' => $allInstructions,
            'bspLogoBase64' => $bspLogoBase64,
            'skkLogoBase64' => $skkLogoBase64,
            'signerName' => $signerName,
            'senderTitle' => $senderTitle,
            'printedAt' => now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }

    /**
     * Remove the specified disposition (Soft Delete).
     */
    public function destroy(Disposition $disposition): RedirectResponse
    {
        $user = Auth::user();
        $isOwnerOrAdmin = $user && ((int) $disposition->from_user_id === (int) $user->id || $user->role === 'super_admin');
        if (! $user?->hasPermission('delete_disposition') || ! $isOwnerOrAdmin) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menghapus lembar disposisi ini.');
        }

        $letterNumber = $disposition->letter?->letter_number ?? 'Tanpa Nomor';
        $disposition->delete();

        ActivityLogger::log(
            'DELETE_DISPOSITION',
            "Menghapus (soft delete) lembar disposisi surat: {$letterNumber}"
        );

        return redirect()->back()
            ->with('success', 'Lembar disposisi berhasil dihapus ke arsip sampah.');
    }

    /**
     * Normalize recipient IDs array from request payload.
     *
     * @return array<int>
     */
    private function extractRecipientIds(array $data): array
    {
        $ids = [];
        if (! empty($data['recipient_ids']) && is_array($data['recipient_ids'])) {
            $ids = array_map('intval', $data['recipient_ids']);
        } elseif (! empty($data['to_user_id'])) {
            $ids = [(int) $data['to_user_id']];
        }

        return array_values(array_unique(array_filter($ids)));
    }
}
