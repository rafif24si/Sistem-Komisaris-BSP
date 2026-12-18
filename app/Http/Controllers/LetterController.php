<?php

namespace App\Http\Controllers;

use App\Http\Requests\LetterApprovalRequest;
use App\Http\Requests\LetterRequest;
use App\Http\Requests\UpdateFollowUpRequest;
use App\Models\Department;
use App\Models\DocumentClassification;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use App\Services\DocumentNumberService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    /**
     * Apply department-scoped visibility filter for isolated roles (non-PJS).
     */
    private function applyDepartmentScope(Builder $query, User $user): void
    {
        if (! $user->isDepartmentScoped() || $user->is_pjs_active) {
            return;
        }

        if (! $user->department_id) {
            $query->whereRaw('1 = 0');
            return;
        }

        $deptId = (int) $user->department_id;
        $query->where(function (Builder $deptQuery) use ($deptId) {
            $deptQuery->where('recipient_department_id', $deptId)
                ->orWhere('sender_department_id', $deptId)
                ->orWhereHas('targetDepartments', fn (Builder $sub) => $sub->where('departments.id', $deptId));
        })->where(function (Builder $statusQuery) {
            $statusQuery->whereIn('direction', ['incoming', 'cc'])
                ->orWhere('approval_status', 'approved');
        });
    }

    /**
     * Check whether a department-scoped user can access a specific letter.
     */
    private function isLetterInUserDepartment(Letter $letter, User $user): bool
    {
        if (! $user->department_id) {
            return false;
        }

        $deptId = (int) $user->department_id;
        if ((int) $letter->recipient_department_id === $deptId || (int) $letter->sender_department_id === $deptId) {
            return true;
        }

        return $letter->targetDepartments()->where('departments.id', $deptId)->exists();
    }

    /**
     * Display Internal Letters page.
     */
    public function internal(Request $request): Response
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_letters_internal')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Surat Internal.');
        }

        $direction = $request->input('direction');
        $search = $request->input('search');
        $confidentiality = $request->input('confidentiality');
        $letterTypeCode = $request->input('letter_type_code');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with([
            'creator',
            'senderDepartment',
            'recipientDepartment',
            'targetDepartments',
            'letterType',
            'classification',
            'approver',
            'attachments',
            'dispositions:id,letter_id,status',
        ])->where('scope', 'internal');

        $this->applyDepartmentScope($query, $user);

        if ($year) {
            $query->whereYear('letter_date', $year);
        }
        if ($direction) {
            $query->where('direction', $direction);
        }
        if ($approvalStatus) {
            $query->where('approval_status', $approvalStatus);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('sender_pic', 'like', "%{$search}%")
                    ->orWhere('recipient_institution', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%")
                    ->orWhere('recipient_pic', 'like', "%{$search}%");
            });
        }
        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }
        if ($letterTypeCode) {
            $query->where('letter_type_code', $letterTypeCode);
        }

        $letters = $query->orderByDesc('letter_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);
        $letterTypes = LetterType::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $classifications = DocumentClassification::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']);

        $availableYears = Letter::where('scope', 'internal')
            ->whereNotNull('letter_date')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->selectRaw('DISTINCT YEAR(letter_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        $senderSuggestions = Letter::where('scope', 'internal')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'Komisaris PT Bumi Siak Pusako',
                'Komite Audit Komisaris PT BSP',
                'Sekretariat Komisaris PT BSP',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'internal')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->whereNotNull('recipient')
            ->where('recipient', '!=', '')
            ->pluck('recipient')
            ->concat([
                'Direksi PT Bumi Siak Pusako',
                'General Manager PT BSP',
                'Kepala Departemen QHSE PT BSP',
                'Kepala Departemen Finance & ICT',
                'Kepala Departemen Operations WK CPP',
                'Kepala Departemen Human Capital Management',
                'Kepala Departemen Legal & Relations',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $employees = Employee::orderBy('name')->get(['id', 'name', 'position', 'department_id']);

        return Inertia::render('Letters/Internal', [
            'letters' => $letters,
            'departments' => $departments,
            'letterTypes' => $letterTypes,
            'classifications' => $classifications,
            'employees' => $employees,
            'senderSuggestions' => $senderSuggestions,
            'recipientSuggestions' => $recipientSuggestions,
            'availableYears' => $availableYears,
            'filters' => [
                'direction' => $direction,
                'search' => $search,
                'confidentiality' => $confidentiality,
                'letter_type_code' => $letterTypeCode,
                'approval_status' => $approvalStatus,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Display External Letters page.
     */
    public function external(Request $request): Response
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_letters_external')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Surat Eksternal.');
        }

        $direction = $request->input('direction');
        $search = $request->input('search');
        $followupStatus = $request->input('followup_status');
        $confidentiality = $request->input('confidentiality');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with([
            'creator',
            'senderDepartment',
            'recipientDepartment',
            'targetDepartments',
            'letterType',
            'classification',
            'approver',
            'attachments',
            'dispositions:id,letter_id,status',
        ])->where('scope', 'external');

        $this->applyDepartmentScope($query, $user);

        if ($year) {
            $query->whereYear('letter_date', $year);
        }
        if ($direction) {
            $query->where('direction', $direction);
        }
        if ($approvalStatus) {
            $query->where('approval_status', $approvalStatus);
        }
        if ($followupStatus) {
            $query->where('followup_status', $followupStatus);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('sender_pic', 'like', "%{$search}%")
                    ->orWhere('recipient_institution', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%")
                    ->orWhere('recipient_pic', 'like', "%{$search}%");
            });
        }
        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }

        $letters = $query->orderByDesc('letter_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);
        $letterTypes = LetterType::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $classifications = DocumentClassification::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']);

        $availableYears = Letter::where('scope', 'external')
            ->whereNotNull('letter_date')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->selectRaw('DISTINCT YEAR(letter_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        $senderSuggestions = Letter::where('scope', 'external')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'SKK Migas Perwakilan Sumbagut',
                'Dinas Lingkungan Hidup Kabupaten Siak',
                'Badan Pengawasan Keuangan dan Pembangunan (BPKP)',
                'KAP Tanudiredja, Wibisana, Rintis & Rekan (PwC)',
                'Kementerian ESDM Republik Indonesia',
                'Komisaris PT Bumi Siak Pusako',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'external')
            ->tap(fn (Builder $q) => $this->applyDepartmentScope($q, $user))
            ->whereNotNull('recipient')
            ->where('recipient', '!=', '')
            ->pluck('recipient')
            ->concat([
                'Komisaris PT Bumi Siak Pusako',
                'General Manager PT BSP',
                'Kepala Departemen QHSE PT BSP',
                'Kepala Perwakilan SKK Migas Sumbagut',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $employees = Employee::orderBy('name')->get(['id', 'name', 'position', 'department_id']);

        return Inertia::render('Letters/External', [
            'letters' => $letters,
            'departments' => $departments,
            'letterTypes' => $letterTypes,
            'classifications' => $classifications,
            'employees' => $employees,
            'senderSuggestions' => $senderSuggestions,
            'recipientSuggestions' => $recipientSuggestions,
            'availableYears' => $availableYears,
            'filters' => [
                'direction' => $direction,
                'search' => $search,
                'followup_status' => $followupStatus,
                'confidentiality' => $confidentiality,
                'approval_status' => $approvalStatus,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Generate automatic letter number for outgoing letters.
     */
    public function generateNumber(Request $request): JsonResponse
    {
        $user = Auth::user();
        $canGenerate = $user && (
            $user->hasPermission('create_letters_internal')
            || $user->hasPermission('create_letters_external')
            || $user->hasPermission('update_letters_internal')
            || $user->hasPermission('update_letters_external')
        );

        if (! $canGenerate) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk membuat nomor surat otomatis.');
        }

        $validated = $request->validate([
            'letter_type_id' => ['nullable', 'exists:letter_types,id'],
            'letter_type_code' => ['nullable', 'string', 'max:30'],
            'letter_date' => ['nullable', 'date'],
        ]);

        $typeCode = (string) ($validated['letter_type_code'] ?? '');
        if (! empty($validated['letter_type_id'])) {
            $lt = LetterType::find((int) $validated['letter_type_id']);
            if ($lt) {
                $typeCode = $lt->code;
            }
        }
        $typeCode = $typeCode ?: 'SD';

        $dateStr = $validated['letter_date'] ?? null;
        $date = $dateStr ? Carbon::parse($dateStr) : Carbon::now();

        $number = DocumentNumberService::generateLetterNumber($typeCode, $date);

        return response()->json(['letter_number' => $number]);
    }

    /**
     * Normalize letter_type, classification, sender/recipient & target departments.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function normalizeLetterPayload(array $data, ?Letter $existing = null): array
    {
        // Resolve letter_type_id <-> letter_type_code
        if (! empty($data['letter_type_id'])) {
            $lt = LetterType::withTrashed()->find((int) $data['letter_type_id']);
            if ($lt) {
                $data['letter_type_id'] = $lt->id;
                $data['letter_type_code'] = $lt->code;
            }
        } elseif (! empty($data['letter_type_code'])) {
            $lt = LetterType::where('code', $data['letter_type_code'])->first();
            if ($lt) {
                $data['letter_type_id'] = $lt->id;
            }
        }

        // Resolve classification_id <-> confidentiality
        if (! empty($data['classification_id'])) {
            $cls = DocumentClassification::withTrashed()->find((int) $data['classification_id']);
            if ($cls) {
                $data['classification_id'] = $cls->id;
                $data['confidentiality'] = $cls->name;
            }
        } else {
            $conf = (string) ($data['confidentiality'] ?? $existing?->confidentiality ?? 'Biasa');
            $cls = DocumentClassification::where('name', $conf)->first()
                ?? DocumentClassification::where('code', 'BIASA')->first();
            $data['confidentiality'] = $cls ? $cls->name : $conf;
            $data['classification_id'] = $cls?->id;
        }

        $direction = (string) ($data['direction'] ?? $existing?->direction ?? 'incoming');
        $scope = (string) ($data['scope'] ?? $existing?->scope ?? 'internal');
        $targetDeptIds = [];

        if ($direction === 'incoming') {
            if (! empty($data['sender_department_id'])) {
                $senderDept = Department::withTrashed()->find((int) $data['sender_department_id']);
                if ($senderDept && ($scope === 'internal' || empty(trim((string) ($data['sender'] ?? ''))))) {
                    $data['sender'] = "{$senderDept->code} - {$senderDept->name}";
                }
            }
            $data['sender_pic'] = trim((string) ($data['sender_pic'] ?? '')) ?: null;
            $data['recipient_department_id'] = null;
            $data['recipient_institution'] = null;
            $data['recipient_pic'] = null;
            $data['recipient'] = trim((string) ($data['recipient'] ?? '')) ?: 'Komisaris PT Bumi Siak Pusako';

            if (! $existing) {
                $data['followup_status'] = $data['followup_status'] ?? 'not_required';
                $data['followup_due_date'] = $data['followup_due_date'] ?? null;
            }
        } elseif ($direction === 'outgoing') {
            $data['sender'] = 'Komisaris PT Bumi Siak Pusako';
            $data['sender_department_id'] = null;
            $data['sender_pic'] = null;

            if ($scope === 'external') {
                // Surat Keluar Eksternal ditujukan ke instansi luar (tanpa Departemen Tujuan internal)
                $targetDeptIds = [];
                $data['recipient_department_id'] = null;
                $data['recipient_institution'] = trim((string) ($data['recipient_institution'] ?? '')) ?: null;
            } else {
                $rawIds = $data['department_ids'] ?? [];
                $targetDeptIds = array_values(array_unique(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []))));
                if (empty($targetDeptIds) && ! empty($data['recipient_department_id'])) {
                    $targetDeptIds = [(int) $data['recipient_department_id']];
                }
                $data['recipient_department_id'] = $targetDeptIds[0] ?? null;
                $data['recipient_institution'] = null;
            }
            $data['recipient_pic'] = trim((string) ($data['recipient_pic'] ?? '')) ?: null;
            if (! $existing) {
                $data['followup_status'] = $data['followup_status'] ?? 'not_required';
            }
        } elseif ($direction === 'cc') {
            if ($scope === 'internal' && ! empty($data['sender_department_id'])) {
                $senderDept = Department::withTrashed()->find((int) $data['sender_department_id']);
                if ($senderDept) {
                    $data['sender'] = "{$senderDept->code} - {$senderDept->name}";
                }
            } elseif ($scope === 'external') {
                $data['sender_department_id'] = null;
            }
            $data['sender_pic'] = trim((string) ($data['sender_pic'] ?? '')) ?: null;
            $data['recipient_institution'] = null;
            $data['recipient_pic'] = null;
            $targetDept = ! empty($data['recipient_department_id'])
                ? Department::withTrashed()->find((int) $data['recipient_department_id'])
                : null;
            $data['recipient'] = trim((string) ($data['recipient'] ?? ''))
                ?: ($targetDept ? "{$targetDept->code} - {$targetDept->name}" : 'Departemen Tujuan');
            if (! $existing) {
                $data['followup_status'] = $data['followup_status'] ?? 'not_required';
            }
        }

        unset($data['department_ids'], $data['attachments'], $data['remove_attachment_ids'], $data['file']);

        return [$data, $targetDeptIds];
    }

    /**
     * Collect all uploaded files from both attachments[] and legacy single file input.
     *
     * @return array<int, \Illuminate\Http\UploadedFile>
     */
    private function collectUploadedFiles(Request $request): array
    {
        $files = [];
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $f) {
                if ($f) {
                    $files[] = $f;
                }
            }
        }
        if ($request->hasFile('file')) {
            $files[] = $request->file('file');
        }

        return $files;
    }

    /**
     * Store a newly created letter.
     */
    public function store(LetterRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $requiredPerm = $request->input('scope') === 'external'
            ? 'create_letters_external'
            : 'create_letters_internal';

        if (! $user?->hasPermission($requiredPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencatat surat pada modul ini.');
        }

        $validated = $request->validated();
        [$data, $targetDeptIds] = $this->normalizeLetterPayload($validated);

        // Isolasi departemen untuk peran department_only agar tidak bisa mencatat surat untuk departemen lain
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $user->department_id) {
                abort(403, 'Akses Ditolak: Akun Anda belum memiliki unit kerja/departemen yang ditetapkan.');
            }
            $userDeptId = (int) $user->department_id;
            $rawRecipientDeptId = $validated['recipient_department_id'] ?? null;
            $rawSenderDeptId = $validated['sender_department_id'] ?? null;

            if (! empty($rawRecipientDeptId) && (int) $rawRecipientDeptId !== $userDeptId) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
            }
            if (! empty($rawSenderDeptId) && (int) $rawSenderDeptId !== $userDeptId) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
            }
            foreach ($targetDeptIds as $tid) {
                if ((int) $tid !== $userDeptId) {
                    abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
                }
            }

            if ($data['direction'] === 'incoming') {
                $data['sender_department_id'] = $userDeptId;
            } else {
                $data['recipient_department_id'] = $userDeptId;
                if ($data['direction'] === 'outgoing') {
                    $targetDeptIds = [$userDeptId];
                }
            }
        }

        // Outgoing letters by users without approve_letter require Pimpinan Komisaris / Super Admin approval
        if ($data['direction'] === 'outgoing' && ! $user->hasPermission('approve_letter')) {
            $data['approval_status'] = 'pending_approval';
            if (empty($data['letter_number'])) {
                $data['letter_number'] = 'DRAFT-' . strtoupper(Str::random(8));
            }
        } else {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            if ($data['direction'] === 'outgoing' && empty($data['letter_number'])) {
                $data['letter_number'] = DocumentNumberService::generateLetterNumber(
                    (string) ($data['letter_type_code'] ?? 'SD'),
                    Carbon::parse($data['letter_date'])
                );
            }
        }

        $data['created_by'] = $user->id;
        $uploadedFiles = $this->collectUploadedFiles($request);

        $letter = DB::transaction(function () use ($data, $targetDeptIds, $uploadedFiles, $user) {
            $letter = Letter::create($data);

            if ($letter->direction === 'outgoing') {
                $letter->targetDepartments()->sync($targetDeptIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($letter, $uploadedFiles, 'letters', 'surat', false, $user->id);
                if ($stored->isNotEmpty()) {
                    $letter->update(['file_path' => $stored->first()->stored_path]);
                }
            }

            return $letter;
        });

        if ($letter->approval_status === 'pending_approval') {
            NotificationService::notifyPendingLetterApproval($letter);
        }

        ActivityLogger::log(
            'CREATE_LETTER',
            "Mencatat surat {$letter->scope} ({$letter->direction}): {$letter->letter_number} - {$letter->subject} [Status: {$letter->approval_status}]"
        );

        $redirectRoute = $letter->scope === 'external' ? 'letters.external' : 'letters.internal';

        return redirect()->route($redirectRoute)
            ->with('success', "Surat {$letter->letter_number} berhasil disimpan.");
    }

    /**
     * Update the specified letter.
     */
    public function update(LetterRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();
        $oldScopePerm = $letter->scope === 'external'
            ? 'update_letters_external'
            : 'update_letters_internal';
        $newScope = $request->input('scope', $letter->scope);
        $newScopePerm = $newScope === 'external'
            ? 'update_letters_external'
            : 'update_letters_internal';

        $auditeeExternalMetaBlocked = ($letter->scope === 'external' || $newScope === 'external')
            && $user->isDepartmentScoped()
            && ! $user->hasPermission('create_letters_external');

        if (! $user?->hasPermission($oldScopePerm) || ! $user?->hasPermission($newScopePerm) || $auditeeExternalMetaBlocked) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui surat.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $this->isLetterInUserDepartment($letter, $user)) {
                abort(403, 'Akses Ditolak: Anda hanya berhak memperbarui surat milik departemen Anda.');
            }
            $userDeptId = (int) $user->department_id;
            $requestedDeptId = $request->input('recipient_department_id');
            if ($requestedDeptId !== null && $requestedDeptId !== '' && (int) $requestedDeptId !== $userDeptId) {
                abort(403, 'Akses Ditolak: Anda tidak berhak memindahkan surat ke departemen lain.');
            }
            $requestedSenderDeptId = $request->input('sender_department_id');
            if ($requestedSenderDeptId !== null && $requestedSenderDeptId !== '' && (int) $requestedSenderDeptId !== $userDeptId) {
                abort(403, 'Akses Ditolak: Anda tidak berhak memindahkan surat ke departemen lain.');
            }
            $requestedDeptIds = $request->input('department_ids', []);
            if (is_array($requestedDeptIds)) {
                foreach ($requestedDeptIds as $tid) {
                    if ($tid !== null && $tid !== '' && (int) $tid !== $userDeptId) {
                        abort(403, 'Akses Ditolak: Anda tidak berhak memindahkan surat ke departemen lain.');
                    }
                }
            }
        }

        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar yang telah disahkan telah terkunci dan tidak dapat diubah.');
        }

        $validated = $request->validated();
        $removeAttachmentIds = $validated['remove_attachment_ids'] ?? [];
        [$data, $targetDeptIds] = $this->normalizeLetterPayload($validated, $letter);

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if ($data['direction'] === 'incoming') {
                $data['sender_department_id'] = $user->department_id;
            } else {
                $data['recipient_department_id'] = $user->department_id;
                if ($data['direction'] === 'outgoing') {
                    $targetDeptIds = [(int) $user->department_id];
                }
            }
        }

        if (empty($data['letter_number'])) {
            $data['letter_number'] = $letter->letter_number;
        }

        // Cegah bypass approval saat surat masuk/tembusan diubah menjadi surat keluar oleh non-approver
        $switchedToOutgoing = $letter->direction !== 'outgoing' && ($data['direction'] ?? $letter->direction) === 'outgoing';
        $needsNewApproval = false;
        if ($switchedToOutgoing && ! $user->hasPermission('approve_letter') && $user->role !== 'super_admin') {
            $data['approval_status'] = 'pending_approval';
            $data['approved_by'] = null;
            $data['approval_notes'] = null;
            $currentNum = trim((string) ($data['letter_number'] ?? ''));
            if ($currentNum === '' || ! preg_match('/^(DRAFT|KONSEP)/i', $currentNum)) {
                $typeCode = strtoupper((string) ($data['letter_type_code'] ?? $letter->letter_type_code ?? 'SD'));
                $data['letter_number'] = 'DRAFT-' . $typeCode . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
            }
            $needsNewApproval = true;
        }

        $nextDirection = $data['direction'] ?? $letter->direction;
        $wasRejected = ($letter->direction === 'outgoing' && $letter->approval_status === 'rejected');
        $resubmittedOutgoing = $wasRejected && $nextDirection === 'outgoing';
        if ($resubmittedOutgoing) {
            $data['approval_status'] = 'pending_approval';
        } elseif ($wasRejected && in_array($nextDirection, ['incoming', 'cc'], true)) {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
        }

        $fieldsToTrack = [
            'letter_number', 'subject', 'direction', 'scope', 'letter_date',
            'sender', 'sender_department_id', 'sender_pic', 'recipient_institution', 'recipient', 'recipient_pic', 'recipient_department_id',
            'letter_type_id', 'classification_id', 'confidentiality',
            'followup_status', 'followup_due_date', 'followup_notes',
            'approval_status',
        ];
        $oldValues = $letter->only($fieldsToTrack);
        $uploadedFiles = $this->collectUploadedFiles($request);

        DB::transaction(function () use ($letter, $data, $targetDeptIds, $removeAttachmentIds, $uploadedFiles, $user) {
            $letter->update($data);

            if ($letter->direction === 'outgoing') {
                $letter->targetDepartments()->sync($targetDeptIds);
            } else {
                $letter->targetDepartments()->sync([]);
            }

            if (! empty($removeAttachmentIds)) {
                AttachmentService::deleteByIds($letter, $removeAttachmentIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($letter, $uploadedFiles, 'letters', 'surat', false, $user->id);
                if ($stored->isNotEmpty()) {
                    $letter->update(['file_path' => $stored->first()->stored_path]);
                }
            } else {
                $firstRemaining = $letter->attachments()->first();
                if ($firstRemaining) {
                    $letter->update(['file_path' => $firstRemaining->stored_path]);
                }
            }
        });

        $letter->refresh();
        $newValues = $letter->only($fieldsToTrack);

        if ($needsNewApproval) {
            NotificationService::notifyPendingLetterApproval($letter);
        } elseif ($resubmittedOutgoing) {
            NotificationService::notifyResubmittedLetter($letter);
        }

        ActivityLogger::log(
            'UPDATE_LETTER',
            $wasRejected
                ? "Memperbarui dan mengajukan ulang persetujuan surat: {$letter->letter_number}"
                : "Memperbarui data surat: {$letter->letter_number}",
            null,
            $oldValues,
            $newValues
        );

        $successMsg = $wasRejected
            ? "Surat {$letter->letter_number} berhasil diperbarui dan diajukan ulang untuk persetujuan Pimpinan."
            : "Surat {$letter->letter_number} berhasil diperbarui.";

        return redirect()->back()->with('success', $successMsg);
    }

    /**
     * Approve or reject an outgoing letter (Pimpinan Komisaris or Super Admin).
     */
    public function approve(LetterApprovalRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->hasPermission('approve_letter')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memberikan persetujuan surat keluar.');
        }

        if ($letter->direction !== 'outgoing') {
            abort(403, 'Akses Ditolak: Persetujuan hanya berlaku untuk surat keluar.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $this->isLetterInUserDepartment($letter, $user)) {
                abort(403, 'Akses Ditolak: Anda hanya berhak menyetujui surat keluar milik departemen Anda.');
            }
        }

        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar ini telah disahkan dan status persetujuannya telah terkunci.');
        }

        $updatePayload = [
            'approval_status' => $request->approval_status,
            'approved_by' => $user->id,
            'approval_notes' => $request->approval_notes,
        ];

        if ($request->approval_status === 'approved' && $letter->direction === 'outgoing') {
            $currentNum = trim((string) $letter->letter_number);
            if ($currentNum === '' || preg_match('/^(DRAFT|KONSEP)/i', $currentNum) || ! preg_match('~^\d{3}/(KOM-BSP|LHA-KOM|DK-BSP|LHA-DK|SPI|LHA-SPI)/~', $currentNum)) {
                $updatePayload['letter_number'] = DocumentNumberService::generateLetterNumber(
                    (string) ($letter->letter_type_code ?: 'SD'),
                    $letter->letter_date ? Carbon::parse($letter->letter_date) : Carbon::now()
                );
            }
        }

        $letter->update($updatePayload);

        DB::table('notifications')
            ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
            ->where('data', 'like', '%"reference_type":"letter_approval"%')
            ->delete();

        NotificationService::notifyApprovalDecision($letter->fresh());

        ActivityLogger::log(
            'APPROVE_LETTER',
            "Menetapkan status persetujuan '{$request->approval_status}' pada surat {$letter->letter_number}"
        );

        return redirect()->back()
            ->with('success', "Status persetujuan surat {$letter->letter_number} berhasil diperbarui.");
    }

    /**
     * Update Follow-up status for external letter.
     */
    public function updateFollowUp(UpdateFollowUpRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->hasPermission('update_letters_external')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui tindak lanjut surat eksternal.');
        }

        if ($letter->scope !== 'external') {
            abort(403, 'Akses Ditolak: Pembaruan tindak lanjut hanya berlaku untuk surat eksternal.');
        }

        if ($letter->approval_status !== 'approved') {
            abort(403, 'Akses Ditolak: Surat belum disahkan sehingga belum dapat ditindaklanjuti.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $this->isLetterInUserDepartment($letter, $user)) {
                abort(403, 'Akses Ditolak: Anda hanya berhak memperbarui tindak lanjut surat yang ditujukan ke unit kerja Anda.');
            }
        }

        $data = $request->validated();
        $letter->update($data);

        ActivityLogger::log(
            'UPDATE_LETTER_FOLLOWUP',
            "Memperbarui status tindak lanjut surat eksternal {$letter->letter_number} menjadi {$data['followup_status']}"
        );

        return redirect()->back()
            ->with('success', "Status tindak lanjut surat {$letter->letter_number} berhasil diperbarui.");
    }

    /**
     * Remove the specified letter (Soft Delete).
     */
    public function destroy(Letter $letter): RedirectResponse
    {
        $user = Auth::user();
        $requiredPerm = $letter->scope === 'external'
            ? 'delete_letters_external'
            : 'delete_letters_internal';

        if (! $user?->hasPermission($requiredPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus surat.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $this->isLetterInUserDepartment($letter, $user)) {
                abort(403, 'Akses Ditolak: Anda hanya berhak menghapus surat milik departemen Anda.');
            }
        }

        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar yang telah disahkan telah terkunci dan tidak dapat dihapus.');
        }

        $num = $letter->letter_number;
        $letter->delete();

        ActivityLogger::log(
            'DELETE_LETTER',
            "Menghapus (soft delete) surat: {$num}"
        );

        return redirect()->back()
            ->with('success', "Surat {$num} berhasil dihapus.");
    }

    /**
     * Download primary letter attachment.
     */
    public function download(Letter $letter): StreamedResponse
    {
        $user = Auth::user();
        $readPerm = $letter->scope === 'external'
            ? 'read_letters_external'
            : 'read_letters_internal';

        if (! $user?->hasPermission($readPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran surat ini.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            $isOwnDepartment = $this->isLetterInUserDepartment($letter, $user);
            $isVisibleStatus = in_array($letter->direction, ['incoming', 'cc'], true)
                || $letter->approval_status === 'approved';

            if (! $isOwnDepartment || ! $isVisibleStatus) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran surat ini.');
            }
        }

        $path = $letter->file_path;
        $downloadName = $path ? basename($path) : null;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            $firstAttachment = $letter->attachments()->first();
            if ($firstAttachment && Storage::disk('local')->exists($firstAttachment->stored_path)) {
                $path = $firstAttachment->stored_path;
                $downloadName = $firstAttachment->original_name ?: basename($path);
            } else {
                abort(404, 'Lampiran surat tidak ditemukan di server.');
            }
        }

        ActivityLogger::log(
            'DOWNLOAD_LETTER_ATTACHMENT',
            "Mengunduh lampiran file surat: {$letter->letter_number}"
        );

        return Storage::disk('local')->download($path, $downloadName);
    }
}
