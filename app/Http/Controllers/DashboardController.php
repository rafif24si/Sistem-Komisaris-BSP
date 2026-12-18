<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Apply department filter supporting incoming (sender_department_id), outgoing (pivot/recipient), and cc (recipient).
     */
    private function applyDepartmentMatch(Builder $query, int $deptId): void
    {
        $query->where(function (Builder $q) use ($deptId) {
            $q->where('recipient_department_id', $deptId)
                ->orWhere('sender_department_id', $deptId)
                ->orWhereHas('targetDepartments', fn (Builder $sub) => $sub->where('departments.id', $deptId));
        });
    }

    /**
     * Build zero-loss department distribution rows for a collection of letters.
     *
     * @param  Collection<int, Letter>  $letters
     * @param  Collection<int, Department>  $allDepartmentsById
     * @return array<int, array<string, mixed>>
     */
    private function buildDepartmentDistribution(Collection $letters, Collection $allDepartmentsById, ?int $selectedDept = null): array
    {
        $total = $letters->count();
        if ($total === 0) {
            return [];
        }

        $buckets = [];

        foreach ($letters as $letter) {
            $deptId = null;

            if ($letter->direction === 'incoming') {
                $deptId = $letter->sender_department_id ?: $letter->recipient_department_id;
            } elseif ($letter->direction === 'outgoing') {
                if ($selectedDept) {
                    $targetIds = $letter->targetDepartments->pluck('id')->map(fn ($id) => (int) $id)->all();
                    if ((int) $letter->recipient_department_id === $selectedDept || in_array($selectedDept, $targetIds, true)) {
                        $deptId = $selectedDept;
                    }
                }
                if (! $deptId) {
                    $deptId = $letter->recipient_department_id ?: $letter->targetDepartments->first()?->id;
                }
            } else {
                // Surat Tembusan (cc) berdasarkan departemen tujuan asli
                $deptId = $letter->recipient_department_id;
            }

            $dept = $deptId ? $allDepartmentsById->get((int) $deptId) : null;
            if ($dept) {
                $key = 'dept_' . $dept->id;
                if (! isset($buckets[$key])) {
                    $buckets[$key] = [
                        'id' => $dept->id,
                        'code' => $dept->code,
                        'name' => $dept->name,
                        'count' => 0,
                    ];
                }
                $buckets[$key]['count']++;
            } else {
                $key = 'external_other';
                if (! isset($buckets[$key])) {
                    $buckets[$key] = [
                        'id' => 'external_other',
                        'code' => 'EKST',
                        'name' => 'Eksternal / Lainnya',
                        'count' => 0,
                    ];
                }
                $buckets[$key]['count']++;
            }
        }

        return collect($buckets)
            ->map(function (array $row) use ($total) {
                $row['percentage'] = $total > 0 ? round(($row['count'] / $total) * 100, 1) : 0;
                return $row;
            })
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    /**
     * Display the main SIAK executive dashboard with consistent statistics and charts.
     */
    public function index(Request $request): Response
    {
        $today = Carbon::today();
        $user = $request->user();
        $isDepartmentScoped = $user && $user->isDepartmentScoped() && ! $user->is_pjs_active;

        $applyLetterScope = function (Builder $query) use ($isDepartmentScoped, $user) {
            if ($isDepartmentScoped) {
                if ($user->department_id) {
                    $this->applyDepartmentMatch($query, (int) $user->department_id);
                    $query->where(function (Builder $q) {
                        $q->whereIn('direction', ['incoming', 'cc'])
                            ->orWhere('approval_status', 'approved');
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        };

        // 1. Dynamic Year & Filters (berdasarkan letter_date, bukan created_at)
        $yearInput = $request->input('year');
        $monthInput = $request->input('month');
        $departmentId = $request->input('department_id');

        $yearsQuery = Letter::whereNotNull('letter_date');
        $applyLetterScope($yearsQuery);
        $availableYears = $yearsQuery
            ->selectRaw('DISTINCT YEAR(letter_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->all();

        $currentYear = (int) date('Y');
        if (! in_array($currentYear, $availableYears, true)) {
            $availableYears[] = $currentYear;
        }
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        $selectedYear = ($yearInput !== null && $yearInput !== '') ? (int) $yearInput : null;
        $selectedMonth = $monthInput ? (int) $monthInput : null;
        $selectedDept = $isDepartmentScoped ? ($user->department_id ? (int) $user->department_id : null) : ($departmentId ? (int) $departmentId : null);

        $departments = $isDepartmentScoped && $user->department_id
            ? Department::where('id', $user->department_id)->orderBy('name')->get(['id', 'code', 'name'])
            : Department::orderBy('name')->get(['id', 'code', 'name']);

        $allDepartmentsById = Department::withTrashed()->get(['id', 'code', 'name'])->keyBy('id');

        // 2. Base Query for Filtered Letters (Single Source of Truth untuk Kartu Atas & Donat)
        $filteredLettersQuery = Letter::query();
        $applyLetterScope($filteredLettersQuery);
        if ($selectedYear) {
            $filteredLettersQuery->whereYear('letter_date', $selectedYear);
        }
        if ($selectedMonth) {
            $filteredLettersQuery->whereMonth('letter_date', $selectedMonth);
        }
        if ($selectedDept) {
            $this->applyDepartmentMatch($filteredLettersQuery, $selectedDept);
        }

        $filteredLetters = $filteredLettersQuery
            ->with(['targetDepartments:id,code,name'])
            ->get(['id', 'direction', 'sender_department_id', 'recipient_department_id']);

        $incomingLetters = $filteredLetters->where('direction', 'incoming')->values();
        $outgoingLetters = $filteredLetters->where('direction', 'outgoing')->values();
        $ccLetters = $filteredLetters->where('direction', 'cc')->values();

        $totalIncoming = $incomingLetters->count();
        $totalOutgoing = $outgoingLetters->count();
        $totalCc = $ccLetters->count();
        $totalLetters = $totalIncoming + $totalOutgoing + $totalCc;

        // General System Stats (8 Kontainer)
        MasterDocument::syncRetentionStatuses();
        $dispositionStatsQuery = Disposition::whereHas('letter')
            ->whereIn('status', ['pending', 'in_progress']);
        if ($isDepartmentScoped) {
            $dispositionStatsQuery->where(function ($q) use ($user) {
                $q->where('to_user_id', $user->id)
                    ->orWhereHas('recipients', fn ($rq) => $rq->where('user_id', $user->id));
            });
        }
        $activeDispositions = $dispositionStatsQuery->count();
        $controlledDocuments = MasterDocument::where('control_status', 'TERKENDALI')->count();
        $upcomingMeetingsCount = Meeting::accessibleBy($user)
            ->where('status', 'Terjadwal')
            ->where('meeting_date_start', '>=', $today)
            ->count();
        $completedMinutesCount = Meeting::accessibleBy($user)
            ->where('status', 'Selesai')
            ->count();

        // 3. Monthly Movement Data (Januari - Desember berdasarkan letter_date)
        $monthQuery = Letter::query();
        $applyLetterScope($monthQuery);
        if ($selectedYear) {
            $monthQuery->whereYear('letter_date', $selectedYear);
        }
        if ($selectedDept) {
            $this->applyDepartmentMatch($monthQuery, $selectedDept);
        }

        $monthAggregates = $monthQuery->whereNotNull('letter_date')
            ->selectRaw('MONTH(letter_date) as m, direction, COUNT(*) as count')
            ->groupBy('m', 'direction')
            ->get();

        $monthsFull = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthsShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthlyMovements = [];
        for ($m = 1; $m <= 12; $m++) {
            $inc = (int) ($monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'incoming')?->count ?? 0);
            $out = (int) ($monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'outgoing')?->count ?? 0);
            $cc = (int) ($monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'cc')?->count ?? 0);
            $monthlyMovements[] = [
                'month' => $m,
                'month_name' => $monthsFull[$m],
                'month_short' => $monthsShort[$m],
                'incoming' => $inc,
                'outgoing' => $out,
                'cc' => $cc,
                'total' => $inc + $out + $cc,
            ];
        }

        // 4. Department Distribution per Kategori (0 Selisih — Total Kartu Atas = Total Donat = Jumlah Rincian Bawah)
        $departmentDistributionByCategory = [
            'all' => $this->buildDepartmentDistribution($filteredLetters, $allDepartmentsById, $selectedDept),
            'incoming' => $this->buildDepartmentDistribution($incomingLetters, $allDepartmentsById, $selectedDept),
            'outgoing' => $this->buildDepartmentDistribution($outgoingLetters, $allDepartmentsById, $selectedDept),
            'cc' => $this->buildDepartmentDistribution($ccLetters, $allDepartmentsById, $selectedDept),
        ];

        // 5. Priority Upcoming Meetings
        $upcomingMeetings = Meeting::accessibleBy($user)
            ->where('meeting_date_start', '>=', $today)
            ->where('status', 'Terjadwal')
            ->orderBy('meeting_date_start')
            ->orderBy('start_time')
            ->limit(4)
            ->get(['id', 'title', 'meeting_type', 'meeting_date_start', 'meeting_date_end', 'start_time', 'location', 'confidentiality', 'status']);

        // 6. Recent Audit Trail Activities
        $canReadActivityLog = (bool) $user?->hasPermission('read_activity_log');
        $recentActivities = $canReadActivityLog
            ? ActivityLog::with('user:id,name,role')
                ->latest('created_at')
                ->limit(6)
                ->get(['id', 'user_id', 'action', 'description', 'ip_address', 'created_at'])
            : collect();

        return Inertia::render('Dashboard', [
            'filters' => [
                'year' => $selectedYear ? (string) $selectedYear : '',
                'month' => $selectedMonth ? (string) $selectedMonth : '',
                'department_id' => $selectedDept ? (string) $selectedDept : '',
            ],
            'availableYears' => $availableYears,
            'departments' => $departments,
            'stats' => [
                'total_letters' => $totalLetters,
                'incoming_letters' => $totalIncoming,
                'outgoing_letters' => $totalOutgoing,
                'cc_letters' => $totalCc,
                'active_dispositions' => $activeDispositions,
                'controlled_documents' => $controlledDocuments,
                'upcoming_meetings' => $upcomingMeetingsCount,
                'completed_minutes' => $completedMinutesCount,
            ],
            'monthlyMovements' => $monthlyMovements,
            'departmentDistribution' => $departmentDistributionByCategory['all'],
            'departmentDistributionByCategory' => $departmentDistributionByCategory,
            'upcomingMeetings' => $upcomingMeetings,
            'recentActivities' => $recentActivities,
        ]);
    }
}
