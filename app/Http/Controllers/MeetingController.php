<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeetingMinutesRequest;
use App\Http\Requests\MeetingRequest;
use App\Http\Requests\MeetingRsvpReasonRequest;
use App\Http\Requests\MeetingRsvpRequest;
use App\Http\Requests\PastMeetingArchiveRequest;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use App\Services\MeetingMailService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MeetingController extends Controller
{
    /**
     * Display a listing of scheduled and completed meetings.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_meeting')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Manajemen Rapat.');
        }

        $search = $request->input('search');
        $status = $request->input('status');
        $meetingType = $request->input('meeting_type');
        $year = $request->input('year');

        $query = Meeting::with(['creator', 'attendances', 'attachments'])
            ->where('is_past_archive', false);

        if ($year) {
            $query->whereYear('meeting_date_start', $year);
        }

        // Access filter berdasarkan klasifikasi kerahasiaan (Biasa / Terbatas / Rahasia)
        $query->accessibleBy($user);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('discussion_points', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($meetingType) {
            $query->where('meeting_type', $meetingType);
        }

        $meetings = $query->orderByDesc('meeting_date_start')
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $allUsers = User::with('department')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'department_id']);

        $employees = Employee::with('department')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'department_id']);

        $meetingTypes = MeetingType::orderBy('name')->get(['id', 'name']);
        $meetingRooms = MeetingRoom::orderBy('name')->get(['id', 'name', 'capacity']);
        $meetingPlatforms = MeetingPlatform::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $availableYears = Meeting::where('is_past_archive', false)
            ->accessibleBy($user)
            ->whereNotNull('meeting_date_start')
            ->selectRaw('DISTINCT YEAR(meeting_date_start) as year')
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        if (!in_array((int) date('Y'), $availableYears)) {
            $availableYears[] = (int) date('Y');
        }
        if ($year && !in_array((int) $year, $availableYears)) {
            $availableYears[] = (int) $year;
        }
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        $canCreateMeeting = $user->hasPermission('create_meeting');
        $canUpdateMeeting = $user->hasPermission('update_meeting');
        $canDeleteMeeting = $user->hasPermission('delete_meeting');

        return Inertia::render('Meetings/Index', [
            'meetings' => $meetings,
            'allUsers' => $allUsers,
            'employees' => $employees,
            'meetingTypes' => $meetingTypes,
            'meetingRooms' => $meetingRooms,
            'meetingPlatforms' => $meetingPlatforms,
            'availableYears' => $availableYears,
            'canCreateMeeting' => $canCreateMeeting,
            'canUpdateMeeting' => $canUpdateMeeting,
            'canDeleteMeeting' => $canDeleteMeeting,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'meeting_type' => $meetingType,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Display the integrated E-Notulen & Risalah repository (all Selesai meetings & past archives).
     */
    public function minutesIndex(Request $request): Response
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_minutes')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat E-Notulen.');
        }

        $search = $request->input('search');
        $year = $request->input('year');
        $meetingType = $request->input('meeting_type');
        $source = $request->input('source', 'all');

        $query = Meeting::with(['creator', 'attendances', 'attachments'])
            ->where('status', 'Selesai')
            ->accessibleBy($user);

        if ($year) {
            $query->whereYear('meeting_date_start', $year);
        }

        if ($meetingType) {
            $query->where('meeting_type', $meetingType);
        }

        if ($source === 'scheduled') {
            $query->where('is_past_archive', false);
        } elseif ($source === 'archive') {
            $query->where('is_past_archive', true);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('sub_agenda', 'like', "%{$search}%")
                    ->orWhere('meeting_type', 'like', "%{$search}%")
                    ->orWhere('minutes_decisions', 'like', "%{$search}%")
                    ->orWhere('additional_minutes_points', 'like', "%{$search}%")
                    ->orWhere('decisions', 'like', "%{$search}%")
                    ->orWhere('discussion_points', 'like', "%{$search}%");
            });
        }

        $meetings = $query->orderByDesc('meeting_date_start')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $meetingTypes = MeetingType::orderBy('name')->get(['id', 'name']);
        $meetingRooms = MeetingRoom::orderBy('name')->get(['id', 'name']);
        $meetingPlatforms = MeetingPlatform::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $yearQuery = Meeting::where('status', 'Selesai')
            ->accessibleBy($user)
            ->whereNotNull('meeting_date_start');

        $availableYears = $yearQuery->selectRaw('DISTINCT YEAR(meeting_date_start) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->all();

        $canCreateArchive = $user->hasPermission('create_minutes');
        $canDeleteArchive = $user->hasPermission('delete_minutes');
        $canDeleteScheduled = $user->hasPermission('delete_meeting');

        return Inertia::render('Meetings/MinutesIndex', [
            'meetings' => $meetings,
            'meetingTypes' => $meetingTypes,
            'meetingRooms' => $meetingRooms,
            'meetingPlatforms' => $meetingPlatforms,
            'availableYears' => $availableYears,
            'canCreateArchive' => $canCreateArchive,
            'canDeleteArchive' => $canDeleteArchive,
            'canDeleteScheduled' => $canDeleteScheduled,
            'filters' => [
                'search' => $search,
                'year' => $year,
                'meeting_type' => $meetingType,
                'source' => $source,
            ],
        ]);
    }

    /**
     * Store a past meeting minutes archive directly as Selesai without sending invitation emails.
     */
    public function storePastArchive(PastMeetingArchiveRequest $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('create_minutes')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencatat arsip notulen rapat.');
        }

        $data = $request->validated();
        $inputMode = $data['input_mode'] ?? 'upload';

        $meetingMode = ($data['meeting_mode'] ?? 'Offline') === 'Offline' ? 'Offline' : 'Online';
        $platform = $meetingMode === 'Online'
            ? (trim((string) ($data['platform'] ?? '')) ?: 'Zoom Meeting')
            : 'Tatap Muka';

        $uploadedFiles = [];
        if ($request->hasFile('minutes_attachments')) {
            foreach ((array) $request->file('minutes_attachments') as $f) {
                if ($f) {
                    $uploadedFiles[] = $f;
                }
            }
        }
        if ($request->hasFile('minutes_attachment')) {
            $uploadedFiles[] = $request->file('minutes_attachment');
        }

        $meeting = DB::transaction(function () use ($data, $meetingMode, $platform, $uploadedFiles, $user) {
            $meeting = Meeting::create([
                'title' => $data['title'],
                'letter_number' => ! empty($data['letter_number']) ? trim((string) $data['letter_number']) : null,
                'sub_agenda' => ! empty($data['sub_agenda']) ? trim((string) $data['sub_agenda']) : null,
                'meeting_type' => $data['meeting_type'],
                'meeting_mode' => $meetingMode,
                'platform' => $platform,
                'meeting_date_start' => $data['meeting_date_start'],
                'meeting_date_end' => $data['meeting_date_end'] ?? null,
                'start_time' => ! empty($data['start_time']) ? substr((string) $data['start_time'], 0, 5) : null,
                'end_time' => ! empty($data['end_time']) ? substr((string) $data['end_time'], 0, 5) : null,
                'location' => ! empty($data['location']) ? trim((string) $data['location']) : null,
                'invitees' => [],
                'confidentiality' => $data['confidentiality'],
                'status' => 'Selesai',
                'is_past_archive' => true,
                'minutes_attachment_path' => null,
                'created_by' => $user->id,
            ]);

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($meeting, $uploadedFiles, 'meetings/minutes', 'notulen', true, $user->id);
                if ($stored->isNotEmpty()) {
                    $meeting->update(['minutes_attachment_path' => $stored->first()->stored_path]);
                }
            }

            return $meeting;
        });

        $modeLabel = $inputMode === 'manual' ? 'Catatan Manual' : 'Unggah File Notulen';
        ActivityLogger::log(
            'CREATE_PAST_MEETING_ARCHIVE',
            "Mencatat arsip notulen rapat ({$modeLabel}): {$meeting->title} ({$meeting->meeting_date_start?->format('Y-m-d')})"
        );

        if ($inputMode === 'manual') {
            return redirect()->route('minutes.show', $meeting->id)
                ->with('success', 'Arsip rapat berhasil dibuat. Anda dapat mengunggah berkas notulen atau mengisi catatan.');
        }

        return redirect()->route('minutes.index')
            ->with('success', "Arsip e-Notulen rapat '{$meeting->title}' berhasil disimpan.");
    }

    /**
     * Display meeting details and E-Notulen form.
     */
    public function show(Meeting $meeting): Response
    {
        $user = Auth::user();

        // Enforce Permission + Confidentiality Security
        $hasModuleRead = $meeting->is_past_archive
            ? $user->hasPermission('read_minutes')
            : ($user->hasPermission('read_meeting') || $user->hasPermission('read_minutes'));

        if (! $hasModuleRead || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki hak akses untuk membuka rapat atau notulen ini.');
        }

        $meeting->load(['creator', 'attendances', 'attachments']);

        $komisarisUser = \App\Models\User::where('role', 'komisaris')->orderBy('id')->first();
        $komisarisName = $komisarisUser
            ? $komisarisUser->getFormalSignerName()
            : \App\Models\User::DEFAULT_COMMISSIONER_NAME;
        $directorName = \App\Models\User::where('role', 'direktur')->orderBy('id')->value('name') ?: 'Direktur';

        return Inertia::render('Meetings/Show', [
            'meeting' => $meeting,
            'canEditNotulen' => $user->hasPermission('update_minutes') && $meeting->status === 'Selesai',
            'canChangeStatus' => $user->hasPermission('update_meeting'),
            'komisarisName' => $komisarisName,
            'directorName' => $directorName,
        ]);
    }

    /**
     * Store a newly scheduled meeting.
     */
    public function store(MeetingRequest $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('create_meeting')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menjadwalkan rapat.');
        }

        $data = $request->validated();

        if (($data['meeting_mode'] ?? 'Offline') === 'Offline') {
            $data['platform'] = 'Tatap Muka';
        } elseif (empty($data['platform'])) {
            $data['platform'] = 'Zoom';
        }

        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $f) {
                if ($f) {
                    $uploadedFiles[] = $f;
                }
            }
        }
        if ($request->hasFile('attachment')) {
            $uploadedFiles[] = $request->file('attachment');
        }
        unset($data['attachment'], $data['attachments'], $data['remove_attachment_ids'], $data['is_resend_email']);

        $data['status'] = 'Terjadwal';
        $data['created_by'] = Auth::id();
        $meeting = DB::transaction(function () use ($data, $uploadedFiles, $user) {
            $meeting = Meeting::create($data);
            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($meeting, $uploadedFiles, 'meetings', 'rapat', true, $user->id);
                if ($stored->isNotEmpty()) {
                    $meeting->update(['attachment_path' => $stored->first()->stored_path]);
                }
            }
            return $meeting;
        });

        // Sinkronisasi daftar peserta ke tabel meeting_attendances (token RSVP unik)
        $attendances = $this->syncMeetingAttendances($meeting);
        $recipientCount = $attendances->count();

        // Distribusi email undangan secara asynchronous di background agar respon form instan
        if ($recipientCount > 0) {
            MeetingMailService::dispatchMeetingEmails($meeting, 'invitation');
        }

        $startDateText = $meeting->meeting_date_start?->format('Y-m-d') ?? '-';
        $endDateText = $meeting->meeting_date_end?->format('Y-m-d');
        $dateInfo = $startDateText . ($endDateText ? " s/d {$endDateText}" : '');
        ActivityLogger::log(
            'CREATE_MEETING',
            "Menjadwalkan rapat: {$meeting->title} ({$meeting->meeting_type}) pada {$dateInfo} (Antrean email: {$recipientCount} peserta)"
        );

        return redirect()->route('meetings.index')
            ->with('success', "Jadwal rapat '{$meeting->title}' berhasil diterbitkan" . ($recipientCount > 0 ? " dan email undangan sedang dikirim ke {$recipientCount} peserta." : '.'));
    }

    /**
     * Update meeting schedule and details.
     */
    public function update(MeetingRequest $request, Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('update_meeting') || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui jadwal rapat ini.');
        }

        if ($meeting->is_past_archive) {
            abort(403, 'Akses Ditolak: Arsip rapat lampau berstatus Selesai permanen dan hanya dapat diperbarui melalui halaman E-Notulen.');
        }

        $data = $request->validated();
        $isResendEmail = $request->boolean('is_resend_email');
        unset($data['is_resend_email']);

        if (($data['meeting_mode'] ?? 'Offline') === 'Offline') {
            $data['platform'] = 'Tatap Muka';
        } elseif (empty($data['platform'])) {
            $data['platform'] = 'Zoom';
        }

        $removeAttachmentIds = $data['remove_attachment_ids'] ?? [];
        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $f) {
                if ($f) {
                    $uploadedFiles[] = $f;
                }
            }
        }
        if ($request->hasFile('attachment')) {
            $uploadedFiles[] = $request->file('attachment');
        }
        unset($data['attachment'], $data['attachments'], $data['remove_attachment_ids']);

        $oldValues = $meeting->only([
            'title', 'sub_agenda', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status', 'discussion_points', 'attachment_path',
        ]);

        DB::transaction(function () use ($meeting, $data, $removeAttachmentIds, $uploadedFiles, $user) {
            $meeting->update($data);

            if (! empty($removeAttachmentIds)) {
                AttachmentService::deleteByIds($meeting, $removeAttachmentIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($meeting, $uploadedFiles, 'meetings', 'rapat', true, $user->id);
                if ($stored->isNotEmpty()) {
                    $meeting->update(['attachment_path' => $stored->first()->stored_path]);
                }
            }
        });
        $meeting->refresh();

        // Sinkronisasi daftar peserta & token RSVP
        $attendances = $this->syncMeetingAttendances($meeting);

        $newValues = $meeting->only([
            'title', 'sub_agenda', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status', 'discussion_points', 'attachment_path',
        ]);

        $changedFields = $this->detectMeetingChangedFields($oldValues, $newValues);

        // Kirim ulang notifikasi email revisi secara asynchronous di background jika opsi dicentang
        $recipientCount = $attendances->count();
        $dispatchedRevision = $isResendEmail && $recipientCount > 0;
        if ($dispatchedRevision) {
            MeetingMailService::dispatchMeetingEmails($meeting, 'updated', $changedFields);
        }

        ActivityLogger::logChange(
            'UPDATE_MEETING',
            "Memperbarui agenda rapat: {$meeting->title}" . ($dispatchedRevision ? " (Antrean email revisi: {$recipientCount} peserta)" : ''),
            $oldValues,
            $newValues
        );

        $successMessage = "Agenda rapat '{$meeting->title}' berhasil diperbarui" .
            ($dispatchedRevision ? " dan email revisi sedang dikirim ke {$recipientCount} peserta." : '.');

        return redirect()->back()
            ->with('success', $successMessage);
    }

    /**
     * Save Hybrid E-Notulen (physical attachment file and/or 6 executive discussion points).
     */
    public function updateMinutes(MeetingMinutesRequest $request, Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('update_minutes') || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengisi atau memperbarui E-Notulen ini.');
        }

        if ($meeting->status !== 'Selesai') {
            abort(403, 'Akses Ditolak: Pengisian E-Notulen hanya diperbolehkan apabila status rapat telah Selesai.');
        }

        $trackedFields = [
            'letter_number',
            'location',
            'start_time',
            'end_time',
            'sub_agenda',
            'minutes_attendees',
            'minutes_basis',
            'minutes_opening',
            'minutes_directions',
            'minutes_responses',
            'minutes_decisions',
            'minutes_point_titles',
            'additional_minutes_points',
            'discussion_points',
            'decisions',
            'minutes_attachment_path',
            'status',
        ];
        $oldValues = $meeting->only($trackedFields);
        $data = $request->validated();
        $requestedStatus = $data['status'] ?? null;
        if ($meeting->is_past_archive) {
            $data['status'] = 'Selesai';
        } else {
            $data['status'] = in_array($requestedStatus, ['Selesai', 'Dibatalkan'], true)
                ? $requestedStatus
                : 'Selesai';
        }

        if (! $meeting->is_past_archive) {
            unset($data['start_time'], $data['end_time']);
        } else {
            if ($request->exists('start_time')) {
                $data['start_time'] = ! empty($data['start_time']) ? substr((string) $data['start_time'], 0, 5) : null;
            }
            if ($request->exists('end_time')) {
                $data['end_time'] = ! empty($data['end_time']) ? substr((string) $data['end_time'], 0, 5) : null;
            }
        }

        if ($request->has('minutes_point_titles')) {
            $submittedTitles = is_array($data['minutes_point_titles'] ?? null) ? $data['minutes_point_titles'] : [];
            $normalizedTitles = [];
            foreach (Meeting::DEFAULT_MINUTES_POINT_TITLES as $key => $defaultTitle) {
                $val = isset($submittedTitles[$key]) ? trim((string) $submittedTitles[$key]) : '';
                $normalizedTitles[$key] = $val !== '' ? $val : $defaultTitle;
            }
            $data['minutes_point_titles'] = $normalizedTitles;
        }

        if ($request->has('additional_minutes_points') || $request->boolean('sync_additional_points')) {
            $rawExtra = is_array($data['additional_minutes_points'] ?? null) ? $data['additional_minutes_points'] : [];
            $normalizedExtra = [];
            foreach ($rawExtra as $point) {
                if (! is_array($point)) {
                    continue;
                }
                $title = trim((string) ($point['title'] ?? ''));
                $content = trim((string) ($point['content'] ?? ''));
                if ($title !== '' || $content !== '') {
                    $normalizedExtra[] = [
                        'title' => $title,
                        'content' => $content,
                    ];
                }
            }
            $data['additional_minutes_points'] = array_values($normalizedExtra);
        }
        unset($data['sync_additional_points']);

        $removeAttachmentIds = $data['remove_attachment_ids'] ?? [];
        $uploadedMinutesFiles = [];
        if ($request->hasFile('minutes_attachments')) {
            foreach ((array) $request->file('minutes_attachments') as $f) {
                if ($f) {
                    $uploadedMinutesFiles[] = $f;
                }
            }
        }
        if ($request->hasFile('minutes_attachment')) {
            $uploadedMinutesFiles[] = $request->file('minutes_attachment');
        }

        if ($request->boolean('remove_minutes_attachment')) {
            $this->deleteMinutesAttachmentFile($meeting->minutes_attachment_path);
            $data['minutes_attachment_path'] = null;
        }
        unset($data['minutes_attachment'], $data['minutes_attachments'], $data['remove_minutes_attachment'], $data['remove_attachment_ids']);

        // Sinkronisasi discussion_points dan decisions untuk kompatibilitas data lama
        if (! empty($data['minutes_directions']) && empty($data['discussion_points'])) {
            $data['discussion_points'] = $data['minutes_directions'];
        }
        if (! empty($data['minutes_decisions']) && empty($data['decisions'])) {
            $data['decisions'] = $data['minutes_decisions'];
        }

        DB::transaction(function () use ($meeting, $data, $removeAttachmentIds, $uploadedMinutesFiles, $user) {
            $meeting->update($data);

            if (! empty($removeAttachmentIds)) {
                AttachmentService::deleteByIds($meeting, $removeAttachmentIds);
            }

            if (! empty($uploadedMinutesFiles)) {
                $stored = AttachmentService::storeMany($meeting, $uploadedMinutesFiles, 'meetings/minutes', 'notulen', true, $user->id);
                if ($stored->isNotEmpty()) {
                    $meeting->update(['minutes_attachment_path' => $stored->first()->stored_path]);
                }
            } else {
                $firstRemaining = $meeting->attachments()->first();
                if ($firstRemaining && ! $meeting->minutes_attachment_path) {
                    $meeting->update(['minutes_attachment_path' => $firstRemaining->stored_path]);
                }
            }
        });
        $meeting->refresh();
        $newValues = $meeting->only($trackedFields);

        ActivityLogger::logChange(
            'UPDATE_NOTULEN',
            "Memperbarui E-Notulen hasil rapat: {$meeting->title} (Status: {$data['status']})",
            $oldValues,
            $newValues
        );

        if ($data['status'] === 'Dibatalkan') {
            $cancelRedirect = $user->hasPermission('read_meeting')
                ? redirect()->route('meetings.index')
                : redirect()->back();

            return $cancelRedirect
                ->with('success', 'Status rapat berhasil diperbarui menjadi Dibatalkan.');
        }

        $redirect = $user->hasPermission('read_minutes')
            ? redirect()->route('minutes.show', $meeting->id)
            : redirect()->back();

        return $redirect
            ->with('success', 'E-Notulen berhasil disimpan dan tercatat di halaman E-Notulen.');
    }

    /**
     * Direct status update (e.g. from Meeting Detail to mark as Selesai).
     */
    public function updateStatus(Request $request, Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('update_meeting') || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui status rapat ini.');
        }

        if ($meeting->is_past_archive) {
            abort(403, 'Akses Ditolak: Arsip rapat lampau berstatus Selesai permanen dan hanya dapat diperbarui melalui halaman E-Notulen.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Terjadwal,Selesai,Dibatalkan'],
        ]);

        $oldStatus = $meeting->status;
        $meeting->update(['status' => $validated['status']]);

        ActivityLogger::logChange(
            'UPDATE_MEETING_STATUS',
            "Mengubah status rapat '{$meeting->title}' dari {$oldStatus} menjadi {$validated['status']}",
            ['status' => $oldStatus],
            ['status' => $validated['status']]
        );

        return redirect()->back()
            ->with('success', "Status rapat berhasil diperbarui menjadi '{$validated['status']}'.");
    }

    /**
     * Remove the specified meeting (Soft Delete).
     */
    public function destroy(Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        $requiredPerm = $meeting->is_past_archive ? 'delete_minutes' : 'delete_meeting';
        if (! $user?->hasPermission($requiredPerm) || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menghapus data ini.');
        }

        $title = $meeting->title;
        $isPastArchive = (bool) $meeting->is_past_archive;
        $meeting->delete();

        ActivityLogger::log(
            'DELETE_MEETING',
            "Menghapus (soft delete) agenda rapat: {$title}"
        );

        return redirect()->route($isPastArchive ? 'minutes.index' : 'meetings.index')
            ->with('success', $isPastArchive
                ? "Arsip notulen rapat '{$title}' berhasil dihapus."
                : "Agenda rapat '{$title}' berhasil dihapus.");
    }

    /**
     * Download meeting material or attendance sheet attachment.
     */
    public function downloadAttachment(Meeting $meeting): StreamedResponse
    {
        $user = Auth::user();

        $hasPerm = $meeting->is_past_archive
            ? $user->hasPermission('read_minutes')
            : ($user->hasPermission('read_meeting') || $user->hasPermission('read_minutes'));
        if (! $hasPerm || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran rapat ini.');
        }

        $path = $meeting->attachment_path;
        $matchedAttachment = $path ? $meeting->attachments()->where('stored_path', $path)->first() : null;
        $downloadName = $matchedAttachment?->original_name ?: ($path ? basename($path) : null);
        if (! $path || ! Storage::disk('local')->exists($path)) {
            $fallback = $meeting->attachments()
                ->where('stored_path', 'not like', '%/minutes/%')
                ->first();
            if ($fallback && Storage::disk('local')->exists($fallback->stored_path)) {
                $path = $fallback->stored_path;
                $downloadName = $fallback->original_name ?: basename($path);
            } else {
                abort(404, 'Berkas lampiran rapat tidak ditemukan di server.');
            }
        }

        ActivityLogger::log(
            'DOWNLOAD_MEETING_ATTACHMENT',
            "Mengunduh lampiran materi/notulen rapat: {$meeting->title}"
        );

        return Storage::disk('local')->download($path, $downloadName);
    }

    /**
     * Download uploaded physical minutes attachment from private storage.
     */
    public function downloadMinutesAttachment(Meeting $meeting): StreamedResponse
    {
        $user = Auth::user();

        if (! $user->hasPermission('read_minutes') || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh file notulen rapat ini.');
        }

        if ($meeting->status !== 'Selesai' && ! $meeting->is_past_archive) {
            abort(403, 'Akses Ditolak: File notulen hanya tersedia untuk rapat yang telah selesai atau arsip rapat lampau.');
        }

        $path = $meeting->minutes_attachment_path;
        $matchedAttachment = $path ? $meeting->attachments()->where('stored_path', $path)->first() : null;
        $downloadName = $matchedAttachment?->original_name ?: null;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            $fallback = $meeting->attachments()
                ->where('stored_path', 'like', '%/minutes/%')
                ->first();
            if ($fallback && Storage::disk('local')->exists($fallback->stored_path)) {
                $path = $fallback->stored_path;
                $downloadName = $fallback->original_name ?: basename($path);
            } else {
                abort(404, 'Berkas file notulen rapat tidak ditemukan di server.');
            }
        }

        ActivityLogger::log(
            'DOWNLOAD_MINUTES_ATTACHMENT',
            "Mengunduh file dokumen notulen rapat: {$meeting->title}"
        );

        if (! $downloadName) {
            $storedBase = basename($path);
            $isLegacyHashName = (bool) preg_match('/^[A-Za-z0-9]{40}\.[A-Za-z0-9]+$/', $storedBase);
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
            $safeBase = Str::slug($meeting->title ?: 'Notulen-Rapat-' . $meeting->id);
            $downloadName = $isLegacyHashName ? "Notulen_{$safeBase}.{$ext}" : $storedBase;
        }

        return Storage::disk('local')->download($path, $downloadName);
    }

    /**
     * Export meeting minutes (E-Notulen) as an official PDF document.
     */
    public function exportPdf(Meeting $meeting): HttpResponse
    {
        $user = Auth::user();

        // Enforce Meeting Permission + Confidentiality Security
        if (! $user->hasPermission('read_minutes') || ! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh PDF notulen rapat ini.');
        }

        if ($meeting->status !== 'Selesai') {
            abort(403, 'Akses Ditolak: Cetak PDF E-Notulen hanya tersedia apabila status rapat telah Selesai.');
        }

        $meeting->load(['creator.department']);

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        ActivityLogger::log(
            'EXPORT_MEETING_PDF',
            "Mengunduh risalah notulen PDF resmi: {$meeting->title}"
        );

        $rawTitle = trim($meeting->title ?: 'Notulen Rapat');
        // Bersihkan karakter yang tidak valid untuk nama file (Windows / Linux)
        $cleanTitle = trim(preg_replace('~[\\\\/:*?"<>|]~', ' ', $rawTitle));
        $cleanTitle = preg_replace('/\s+/', ' ', $cleanTitle);
        if (empty($cleanTitle)) {
            $cleanTitle = 'Notulen Rapat ' . $meeting->id;
        }
        $fileName = "{$cleanTitle}.pdf";

        $komisarisUser = \App\Models\User::where('role', 'komisaris')->orderBy('id')->first();
        $komisarisName = $komisarisUser
            ? $komisarisUser->getFormalSignerName()
            : \App\Models\User::DEFAULT_COMMISSIONER_NAME;
        $directorName = \App\Models\User::where('role', 'direktur')->orderBy('id')->value('name') ?: 'Direktur';

        $pdf = Pdf::loadView('pdf.notulen', [
            'meeting' => $meeting,
            'bspLogoBase64' => $bspLogoBase64,
            'skkLogoBase64' => $skkLogoBase64,
            'logoBase64' => $bspLogoBase64, // fallback if referenced
            'komisarisName' => $komisarisName,
            'directorName' => $directorName,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }

    /**
     * Public RSVP response handler triggered from email invitation buttons.
     */
    public function respondRsvp(string $token, string $status): View
    {
        if (! in_array($status, ['attending', 'declined'], true)) {
            abort(404, 'Status konfirmasi kehadiran tidak valid.');
        }

        if (strlen($token) < 16 || strlen($token) > 100 || ! ctype_alnum($token)) {
            abort(404, 'Tautan konfirmasi kehadiran tidak valid.');
        }

        $attendance = MeetingAttendance::with(['meeting.creator'])
            ->where('token', $token)
            ->firstOrFail();

        $meeting = $attendance->meeting;
        if (! $meeting || $meeting->trashed() || in_array($meeting->status, ['Dibatalkan', 'Selesai'], true)) {
            abort(404, 'Tautan konfirmasi kehadiran sudah tidak berlaku karena rapat telah dibatalkan, selesai, atau dihapus.');
        }

        // Idempoten: hindari duplikasi update, notifikasi, dan audit log saat redirect PRG atau reload tautan yang sama
        if ((session()->has('reason_saved') || $attendance->responded_at !== null) && $attendance->status === $status) {
            return view('meetings.rsvp_confirmation', [
                'attendance' => $attendance,
                'meeting' => $meeting,
            ]);
        }

        $updatePayload = [
            'status' => $status,
            'responded_at' => now(),
        ];
        if ($status === 'attending') {
            $updatePayload['decline_reason'] = null;
        }
        $attendance->update($updatePayload);

        NotificationService::notifyMeetingRsvp($meeting, $attendance);

        $statusText = $status === 'attending' ? 'HADIR' : 'TIDAK HADIR';
        ActivityLogger::log(
            'MEETING_RSVP',
            "Konfirmasi RSVP ({$statusText}) oleh {$attendance->email} untuk rapat: {$meeting->title}"
        );

        return view('meetings.rsvp_confirmation', [
            'attendance' => $attendance,
            'meeting' => $meeting,
        ]);
    }

    /**
     * Save decline reason submitted from the public email RSVP confirmation page.
     */
    public function saveRsvpReason(MeetingRsvpReasonRequest $request, string $token): RedirectResponse
    {
        if (strlen($token) < 16 || strlen($token) > 100 || ! ctype_alnum($token)) {
            abort(404, 'Tautan konfirmasi kehadiran tidak valid.');
        }

        $attendance = MeetingAttendance::with(['meeting.creator'])
            ->where('token', $token)
            ->firstOrFail();

        $meeting = $attendance->meeting;
        if (! $meeting || $meeting->trashed() || in_array($meeting->status, ['Dibatalkan', 'Selesai'], true)) {
            abort(404, 'Tautan konfirmasi kehadiran sudah tidak berlaku karena rapat telah dibatalkan, selesai, atau dihapus.');
        }

        $reason = trim((string) $request->validated('decline_reason'));

        $attendance->update([
            'status' => 'declined',
            'decline_reason' => $reason,
            'responded_at' => now(),
        ]);

        NotificationService::notifyMeetingRsvp($meeting, $attendance);

        ActivityLogger::log(
            'MEETING_RSVP',
            "Keterangan ketidakhadiran RSVP oleh {$attendance->email} untuk rapat '{$meeting->title}': {$reason}"
        );

        return redirect()
            ->route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'declined'])
            ->with('reason_saved', 'Keterangan alasan berhalangan hadir berhasil disimpan dan diteruskan ke Sekretariat.');
    }

    /**
     * In-app RSVP confirmation for logged-in invited participants.
     */
    public function respondRsvpInApp(MeetingRsvpRequest $request, Meeting $meeting): RedirectResponse
    {
        if (in_array($meeting->status, ['Dibatalkan', 'Selesai'], true) || $meeting->is_past_archive) {
            return redirect()->back()
                ->with('error', 'Konfirmasi kehadiran tidak dapat dilakukan karena agenda rapat telah dibatalkan, selesai, atau merupakan arsip lampau.');
        }

        $user = Auth::user();
        if (! $meeting->canBeAccessedBy($user)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses agenda rapat dengan klasifikasi kerahasiaan ini.');
        }

        $userEmails = Meeting::collectUserEmails($user);

        $attendance = $meeting->attendances()
            ->whereIn('email', $userEmails)
            ->first();

        if (! $attendance) {
            abort(403, 'Akses Ditolak: Akun Anda tidak terdaftar dalam daftar undangan rapat ini.');
        }

        $status = $request->validated('status');
        $declineReason = $status === 'declined'
            ? (trim((string) ($request->validated('decline_reason') ?? '')) ?: null)
            : null;
        $oldValues = [
            'status' => $attendance->status,
            'decline_reason' => $attendance->decline_reason,
        ];

        $attendance->update([
            'status' => $status,
            'decline_reason' => $declineReason,
            'responded_at' => now(),
        ]);

        $meeting->loadMissing('creator');
        NotificationService::notifyMeetingRsvp($meeting, $attendance);

        $statusText = $status === 'attending' ? 'HADIR' : 'TIDAK HADIR';
        $reasonSuffix = $declineReason ? " (Alasan: {$declineReason})" : '';
        ActivityLogger::logChange(
            'MEETING_RSVP',
            "Konfirmasi RSVP dalam aplikasi ({$statusText}) oleh {$attendance->email} untuk rapat: {$meeting->title}{$reasonSuffix}",
            $oldValues,
            ['status' => $status, 'decline_reason' => $declineReason]
        );

        $friendlyStatus = $status === 'attending' ? 'Hadir' : 'Tidak Hadir';

        return redirect()->back()
            ->with('success', "Konfirmasi kehadiran Anda sebagai '{$friendlyStatus}' berhasil disimpan.");
    }

    /**
     * Detect which meeting sections actually changed (normalizing date/time formats to avoid false positives).
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<int, string>
     */
    private function detectMeetingChangedFields(array $old, array $new): array
    {
        $normText = static fn ($v): string => trim((string) ($v ?? ''));
        $normDate = static function ($v): string {
            if (empty($v)) {
                return '';
            }
            return substr(trim((string) $v), 0, 10);
        };
        $normTime = static function ($v): string {
            if (empty($v)) {
                return '';
            }
            return substr(trim((string) $v), 0, 5);
        };

        $changed = [];

        if ($normText($old['title'] ?? null) !== $normText($new['title'] ?? null)) {
            $changed[] = 'title';
        }
        if ($normText($old['meeting_type'] ?? null) !== $normText($new['meeting_type'] ?? null)) {
            $changed[] = 'meeting_type';
        }
        if ($normText($old['confidentiality'] ?? null) !== $normText($new['confidentiality'] ?? null)) {
            $changed[] = 'confidentiality';
        }
        if ($normText($old['status'] ?? null) !== $normText($new['status'] ?? null)) {
            $changed[] = 'status';
        }
        if (
            $normDate($old['meeting_date_start'] ?? null) !== $normDate($new['meeting_date_start'] ?? null) ||
            $normDate($old['meeting_date_end'] ?? null) !== $normDate($new['meeting_date_end'] ?? null)
        ) {
            $changed[] = 'date';
        }
        if (
            $normTime($old['start_time'] ?? null) !== $normTime($new['start_time'] ?? null) ||
            $normTime($old['end_time'] ?? null) !== $normTime($new['end_time'] ?? null)
        ) {
            $changed[] = 'time';
        }
        if (
            $normText($old['meeting_mode'] ?? null) !== $normText($new['meeting_mode'] ?? null) ||
            $normText($old['platform'] ?? null) !== $normText($new['platform'] ?? null)
        ) {
            $changed[] = 'mode';
        }
        if ($normText($old['location'] ?? null) !== $normText($new['location'] ?? null)) {
            $changed[] = 'location';
        }
        if (
            $normText($old['discussion_points'] ?? null) !== $normText($new['discussion_points'] ?? null) ||
            $normText($old['sub_agenda'] ?? null) !== $normText($new['sub_agenda'] ?? null)
        ) {
            $changed[] = 'discussion';
        }
        if ($normText($old['attachment_path'] ?? null) !== $normText($new['attachment_path'] ?? null)) {
            $changed[] = 'attachment';
        }

        return $changed;
    }

    /**
     * Sync meeting invitee emails into meeting_attendances with unique tokens.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, MeetingAttendance>
     */
    private function syncMeetingAttendances(Meeting $meeting)
    {
        $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
        $validEmails = [];
        foreach ($invitees as $raw) {
            $email = strtolower(trim((string) $raw));
            if (! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validEmails[$email] = $email;
            }
        }

        $employeeNames = Employee::whereIn('email', array_values($validEmails))
            ->get(['email', 'name'])
            ->mapWithKeys(fn ($e) => [strtolower(trim($e->email)) => $e->name])
            ->all();

        $existing = $meeting->attendances()->get()->keyBy(fn ($a) => strtolower(trim($a->email)));

        // Hapus peserta yang sudah dicabut dari daftar undangan
        $emailsToKeep = array_keys($validEmails);
        if (empty($emailsToKeep)) {
            $meeting->attendances()->delete();
        } else {
            $meeting->attendances()
                ->whereNotIn('email', $emailsToKeep)
                ->delete();
        }

        foreach ($validEmails as $email) {
            if ($existing->has($email)) {
                $att = $existing->get($email);
                if (! $att->name && isset($employeeNames[$email])) {
                    $att->update(['name' => $employeeNames[$email]]);
                }
            } else {
                MeetingAttendance::create([
                    'meeting_id' => $meeting->id,
                    'email' => $email,
                    'name' => $employeeNames[$email] ?? null,
                    'status' => 'pending',
                    'token' => Str::random(40),
                ]);
            }
        }

        return $meeting->attendances()->orderBy('id')->get();
    }

    /**
     * Delete physical minutes attachment and remove its empty unique subfolder if applicable.
     */
    private function deleteMinutesAttachmentFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        $dir = dirname($path);
        if (str_starts_with($dir, 'meetings/minutes/arc_') && empty(Storage::disk('local')->files($dir))) {
            Storage::disk('local')->deleteDirectory($dir);
        }
    }
}
