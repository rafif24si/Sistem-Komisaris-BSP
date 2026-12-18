<?php

namespace App\Http\Controllers;

use App\Http\Requests\KpiRequest;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\KpiUnit;
use App\Models\MasterRole;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KpiController extends Controller
{
    /**
     * Display a listing of KPI targets and achievements.
     */
    public function index(Request $request): Response
    {
        if (! Auth::user()?->hasPermission('read_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Target & Capaian Kinerja.');
        }

        $kpiPeriods = KpiPeriod::orderByDesc('year')->get(['id', 'year', 'is_active']);
        $activePeriod = $kpiPeriods->firstWhere('is_active', true) ?? $kpiPeriods->first();

        $selectedPeriodId = $request->input('kpi_period_id');
        $year = $request->input('year');
        $search = $request->input('search');
        $category = $request->input('category');
        $status = $request->input('status');

        if (! $selectedPeriodId && $year) {
            $period = $kpiPeriods->firstWhere('year', (string) $year);
            if ($period) {
                $selectedPeriodId = (string) $period->id;
            }
        }

        if ($selectedPeriodId === null && ! $year && $activePeriod) {
            $selectedPeriodId = (string) $activePeriod->id;
        }

        $kpisQuery = Kpi::with(['creator:id,name', 'kpiPeriod:id,year', 'kpiUnit:id,name,symbol', 'attachments'])
            ->orderBy('order_index')
            ->latest('updated_at');

        if ($selectedPeriodId) {
            $kpisQuery->where('kpi_period_id', $selectedPeriodId);
        } elseif ($year) {
            $kpisQuery->whereHas('kpiPeriod', fn ($q) => $q->where('year', $year));
        }

        if ($search) {
            $kpisQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category) {
            $kpisQuery->where('category', $category);
        }

        if ($status) {
            $kpisQuery->where('status', $status);
        }

        $kpis = $kpisQuery->get();
        $kpiCategories = KpiCategory::orderBy('name')->get(['id', 'name']);
        $kpiUnits = KpiUnit::where('is_active', true)->orderBy('id')->get(['id', 'name', 'symbol']);

        return Inertia::render('Kpis/Index', [
            'kpis' => $kpis,
            'kpiCategories' => $kpiCategories,
            'kpiPeriods' => $kpiPeriods,
            'kpiUnits' => $kpiUnits,
            'selectedPeriodId' => $selectedPeriodId ? (int) $selectedPeriodId : null,
            'defaultPeriodId' => $activePeriod?->id ? (int) $activePeriod->id : null,
            'selectedYear' => $year ?: ($kpiPeriods->firstWhere('id', $selectedPeriodId)?->year ?? null),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $status,
                'kpi_period_id' => $selectedPeriodId ? (string) $selectedPeriodId : '',
            ],
        ]);
    }

    /**
     * Export KPI summary report to PDF.
     */
    public function exportPdfSummary(Request $request): HttpResponse
    {
        if (! Auth::user()?->hasPermission('read_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh laporan ringkasan KPI.');
        }

        $kpiPeriodId = $request->input('kpi_period_id');
        $year = $request->input('year');
        $period = null;

        if ($kpiPeriodId) {
            $period = KpiPeriod::find($kpiPeriodId);
        } elseif ($year) {
            $period = KpiPeriod::where('year', (string) $year)->first();
        }

        if (! $period) {
            $period = KpiPeriod::where('is_active', true)->first() ?? KpiPeriod::orderByDesc('year')->first();
        }

        $query = Kpi::with(['creator', 'kpiPeriod', 'kpiUnit'])
            ->orderBy('order_index')
            ->latest('updated_at');

        if ($period) {
            $query->where('kpi_period_id', $period->id);
        } elseif ($year) {
            $query->whereHas('kpiPeriod', fn ($q) => $q->where('year', $year));
        }

        $kpis = $query->get();

        $totalKpis = $kpis->count();
        $achievedKpis = $kpis->where('status', 'Tercapai')->count();
        $inProgressKpis = $kpis->where('status', 'Dalam Proses')->count();
        $needAttentionKpis = $kpis->where('status', 'Perlu Perhatian')->count();
        $notAchievedKpis = $kpis->where('status', 'Belum Tercapai')->count();

        $avgAchievement = $totalKpis > 0
            ? round($kpis->avg('achievement_percentage'), 2)
            : 0;

        $categoryStats = [];
        foreach ($kpis as $kpi) {
            $cat = $kpi->category ?: 'Lainnya';
            if (! isset($categoryStats[$cat])) {
                $categoryStats[$cat] = ['name' => $cat, 'total' => 0, 'achieved' => 0, 'totalPct' => 0];
            }
            $categoryStats[$cat]['total']++;
            if ($kpi->status === 'Tercapai') {
                $categoryStats[$cat]['achieved']++;
            }
            $categoryStats[$cat]['totalPct'] += (float) ($kpi->achievement_percentage ?? 0);
        }

        foreach ($categoryStats as $key => $val) {
            $categoryStats[$key]['avgPct'] = $val['total'] > 0 ? round($val['totalPct'] / $val['total'], 2) : 0;
        }

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        $year = $period?->year ?? date('Y');

        ActivityLogger::log(
            'EXPORT_KPI_SUMMARY_PDF',
            "Mengunduh laporan ringkasan capaian KPI Komisaris Tahun {$year}"
        );

        $authUser = Auth::user();
        $signerTitle = 'Komisaris';
        if ($authUser && $authUser->role !== 'super_admin') {
            $signerTitle = $authUser->position
                ?: MasterRole::withTrashed()->where('code', $authUser->role)->value('name')
                ?: ($authUser->role === 'manager_spi' ? 'Manager' : 'Komisaris');
        }

        $pdf = Pdf::loadView('pdf.kpi_summary', [
            'period' => $period,
            'year' => $year,
            'kpis' => $kpis,
            'totalKpis' => $totalKpis,
            'achievedKpis' => $achievedKpis,
            'inProgressKpis' => $inProgressKpis,
            'needAttentionKpis' => $needAttentionKpis,
            'notAchievedKpis' => $notAchievedKpis,
            'avgAchievement' => $avgAchievement,
            'categoryStats' => $categoryStats,
            'skkLogoBase64' => $skkLogoBase64,
            'bspLogoBase64' => $bspLogoBase64,
            'signerTitle' => $signerTitle,
            'printedBy' => $authUser ? $authUser->getFormalSignerName() : \App\Models\User::DEFAULT_COMMISSIONER_NAME,
            'printedAt' => now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Ringkasan_KPI_SIAK_{$year}.pdf");
    }

    /**
     * Normalize unit, automatic polarity, and automatic status for KPI store/update.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeKpiPayload(array $data): array
    {
        if (! empty($data['kpi_unit_id'])) {
            $unitObj = KpiUnit::withTrashed()->find((int) $data['kpi_unit_id']);
            if ($unitObj) {
                $data['kpi_unit_id'] = $unitObj->id;
                $data['unit'] = $unitObj->name;
            }
        } elseif (! empty($data['unit'])) {
            $uText = trim((string) $data['unit']);
            $unitObj = KpiUnit::where('name', $uText)->orWhere('symbol', $uText)->first();
            if ($unitObj) {
                $data['kpi_unit_id'] = $unitObj->id;
                $data['unit'] = $unitObj->name;
            }
        }

        $target = (float) ($data['target_value'] ?? 0);
        $realization = (float) ($data['realization_value'] ?? 0);

        // Polaritas & Status Ketercapaian selalu disinkronkan otomatis berdasarkan persentase capaian
        $data['polarity'] = Kpi::resolveAutomaticPolarity($target, $realization);
        $data['status'] = Kpi::resolveAutomaticStatus($target, $realization);

        unset($data['evidence'], $data['attachments'], $data['remove_attachment_ids']);

        return $data;
    }

    /**
     * Collect uploaded files from attachments[] and legacy single evidence field.
     *
     * @return array<int, \Illuminate\Http\UploadedFile>
     */
    private function collectEvidenceFiles(Request $request): array
    {
        $files = [];
        if ($request->hasFile('attachments')) {
            foreach ((array) $request->file('attachments') as $f) {
                if ($f) {
                    $files[] = $f;
                }
            }
        }
        if ($request->hasFile('evidence')) {
            $files[] = $request->file('evidence');
        }

        return $files;
    }

    /**
     * Store a newly created KPI record.
     */
    public function store(KpiRequest $request): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('create_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menambahkan indikator kinerja.');
        }

        $data = $this->normalizeKpiPayload($request->validated());
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        $uploadedFiles = $this->collectEvidenceFiles($request);

        $kpi = DB::transaction(function () use ($data, $uploadedFiles) {
            $kpi = Kpi::create($data);
            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($kpi, $uploadedFiles, 'kpis', 'kpi', false, Auth::id());
                if ($stored->isNotEmpty()) {
                    $kpi->update(['evidence_path' => $stored->first()->stored_path]);
                }
            }
            return $kpi;
        });

        $periodYear = $kpi->kpiPeriod?->year ?? '-';
        ActivityLogger::log(
            'CREATE_KPI',
            "Menambahkan target KPI baru: {$kpi->title} (Target: {$kpi->target_value} {$kpi->unit}, Capaian: {$kpi->achievement_percentage}%, Polaritas: {$kpi->polarity}, Periode: {$periodYear})"
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$kpi->title}' berhasil ditambahkan.");
    }

    /**
     * Update the specified KPI record.
     */
    public function update(KpiRequest $request, Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengubah data indikator kinerja.');
        }

        $oldValues = $kpi->only([
            'title', 'category', 'target_value', 'realization_value', 'unit', 'kpi_unit_id',
            'kpi_period_id', 'polarity', 'status', 'notes', 'evidence_path',
        ]);

        $validated = $request->validated();
        $removeIds = $validated['remove_attachment_ids'] ?? [];
        $data = $this->normalizeKpiPayload($validated);
        $data['updated_by'] = Auth::id();
        $uploadedFiles = $this->collectEvidenceFiles($request);

        DB::transaction(function () use ($kpi, $data, $removeIds, $uploadedFiles) {
            $kpi->update($data);

            if (! empty($removeIds)) {
                AttachmentService::deleteByIds($kpi, $removeIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($kpi, $uploadedFiles, 'kpis', 'kpi', false, Auth::id());
                if ($stored->isNotEmpty()) {
                    $kpi->update(['evidence_path' => $stored->first()->stored_path]);
                }
            } else {
                $firstRemaining = $kpi->attachments()->first();
                if ($firstRemaining) {
                    $kpi->update(['evidence_path' => $firstRemaining->stored_path]);
                }
            }
        });

        $kpi->refresh();
        $newValues = $kpi->only([
            'title', 'category', 'target_value', 'realization_value', 'unit', 'kpi_unit_id',
            'kpi_period_id', 'polarity', 'status', 'notes', 'evidence_path',
        ]);

        ActivityLogger::logChange(
            'UPDATE_KPI',
            "Memperbarui parameter KPI: {$kpi->title} (Capaian: {$kpi->achievement_percentage}%, Status: {$kpi->status})",
            $oldValues,
            $newValues
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$kpi->title}' berhasil diperbarui.");
    }

    /**
     * Quick progress update with multi-file evidence upload and automatic percentage & polarity calculation.
     */
    public function updateProgress(Request $request, Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk memperbarui progres capaian KPI.');
        }

        $validated = $request->validate([
            'realization_value' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'status' => [
                'nullable',
                Rule::in(['Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai']),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'max:10240', AttachmentService::safeFileRule(false)],
            'attachments' => ['nullable', 'array', 'max:15'],
            'attachments.*' => ['file', 'max:10240', AttachmentService::safeFileRule(false)],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ], [
            'realization_value.required' => 'Nilai realisasi capaian wajib diisi.',
            'realization_value.numeric' => 'Nilai realisasi harus berupa angka yang valid.',
            'realization_value.min' => 'Nilai realisasi tidak boleh negatif.',
            'realization_value.max' => 'Nilai realisasi capaian maksimal 999.999,99.',
            'status.in' => 'Status ketercapaian tidak valid.',
            'notes.max' => 'Catatan evaluasi maksimal 1.000 karakter.',
            'evidence.max' => 'Ukuran berkas bukti maksimal 10MB.',
            'attachments.*.max' => 'Ukuran setiap berkas bukti maksimal 10MB.',
        ]);

        $oldValues = [
            'realization_value' => $kpi->realization_value,
            'polarity' => $kpi->polarity,
            'status' => $kpi->status,
            'notes' => $kpi->notes,
            'evidence_path' => $kpi->evidence_path,
        ];

        $realization = (float) $validated['realization_value'];
        $target = (float) $kpi->target_value;
        $autoPolarity = Kpi::resolveAutomaticPolarity($target, $realization);
        $autoStatus = Kpi::resolveAutomaticStatus($target, $realization);

        $updateData = [
            'realization_value' => $realization,
            'polarity' => $autoPolarity,
            'status' => $autoStatus,
            'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $kpi->notes,
            'updated_by' => Auth::id(),
        ];

        $removeIds = $validated['remove_attachment_ids'] ?? [];
        $uploadedFiles = $this->collectEvidenceFiles($request);

        DB::transaction(function () use ($kpi, $updateData, $removeIds, $uploadedFiles) {
            $kpi->update($updateData);

            if (! empty($removeIds)) {
                AttachmentService::deleteByIds($kpi, $removeIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($kpi, $uploadedFiles, 'kpis', 'kpi', false, Auth::id());
                if ($stored->isNotEmpty()) {
                    $kpi->update(['evidence_path' => $stored->first()->stored_path]);
                }
            }
        });

        $kpi->refresh();

        $newValues = [
            'realization_value' => $kpi->realization_value,
            'polarity' => $kpi->polarity,
            'status' => $kpi->status,
            'notes' => $kpi->notes,
            'evidence_path' => $kpi->evidence_path,
        ];

        ActivityLogger::logChange(
            'UPDATE_KPI_PROGRESS',
            "Memperbarui progres capaian KPI: {$kpi->title} -> {$kpi->realization_value} {$kpi->unit} ({$kpi->achievement_percentage}%)",
            $oldValues,
            $newValues
        );

        return redirect()->back()->with('success', "Capaian progres KPI '{$kpi->title}' berhasil disimpan.");
    }

    /**
     * Download KPI evidence / verification file.
     */
    public function downloadEvidence(Kpi $kpi): StreamedResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if (! $user->hasPermission('read_kpi') || ($user->isDepartmentScoped() && ! $user->is_pjs_active)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh berkas bukti kinerja internal.');
        }

        $path = $kpi->evidence_path;
        $downloadName = $path ? basename($path) : null;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            $fallback = $kpi->attachments()->first();
            if ($fallback && Storage::disk('local')->exists($fallback->stored_path)) {
                $path = $fallback->stored_path;
                $downloadName = $fallback->original_name ?: basename($path);
            } else {
                abort(404, 'Berkas bukti kinerja KPI tidak ditemukan di server.');
            }
        }

        ActivityLogger::log(
            'DOWNLOAD_KPI_EVIDENCE',
            "Mengunduh berkas bukti capaian KPI: {$kpi->title}"
        );

        return Storage::disk('local')->download($path, $downloadName);
    }

    /**
     * Remove the specified KPI record (Soft Delete).
     */
    public function destroy(Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('delete_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus indikator kinerja.');
        }

        $title = $kpi->title;
        $kpi->delete();

        ActivityLogger::log(
            'DELETE_KPI',
            "Menghapus (soft delete) indikator kinerja: {$title}"
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$title}' berhasil dihapus.");
    }
}
