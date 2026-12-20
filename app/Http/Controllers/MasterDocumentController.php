<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDocumentRequest;
use App\Models\Department;
use App\Models\DocumentClassification;
use App\Models\DocumentStatus;
use App\Models\DocumentType;
use App\Models\MasterDocument;
use App\Services\ActivityLogger;
use App\Services\AttachmentService;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDocumentController extends Controller
{
    /**
     * Display a listing of master documents.
     */
    public function index(Request $request): Response
    {
        if (! Auth::user()?->hasPermission('read_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Dokumen Master SOP.');
        }

        MasterDocument::syncRetentionStatuses();

        $tab = $request->input('tab', 'active');
        $search = $request->input('search');
        $year = $request->input('year');
        $departmentId = $request->input('department_id');
        $documentTypeId = $request->input('document_type_id') ?? $request->input('document_type');
        $confidentiality = $request->input('confidentiality');

        $query = MasterDocument::with(['department', 'creator', 'documentType', 'classification', 'documentStatus', 'attachments']);

        if ($tab === 'expired') {
            $query->where('control_status', 'KADALUARSA');
        } elseif ($tab === 'active') {
            $query->where('control_status', 'TERKENDALI');
        }

        if ($year) {
            $query->whereYear('effective_date', $year);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($documentTypeId) {
            if (is_numeric($documentTypeId)) {
                $query->where('document_type_id', $documentTypeId);
            } else {
                $query->whereHas('documentType', fn ($q) => $q->where('code', $documentTypeId));
            }
        }

        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }

        $documents = $query->latest('effective_date')->paginate(10)->withQueryString();
        $documentTypes = DocumentType::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $classifications = DocumentClassification::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']);
        $documentStatuses = DocumentStatus::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']);

        $yearsQuery = MasterDocument::whereNotNull('effective_date');
        if ($tab === 'expired') {
            $yearsQuery->where('control_status', 'KADALUARSA');
        } elseif ($tab === 'active') {
            $yearsQuery->where('control_status', 'TERKENDALI');
        }

        $availableYears = $yearsQuery
            ->selectRaw('DISTINCT YEAR(effective_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        if ($year && ! in_array((int) $year, $availableYears, true)) {
            $availableYears[] = (int) $year;
            rsort($availableYears);
        }

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
            'departments' => Department::orderBy('name')->get(['id', 'code', 'name']),
            'documentTypes' => $documentTypes,
            'classifications' => $classifications,
            'documentStatuses' => $documentStatuses,
            'availableYears' => $availableYears,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'year' => $year,
                'department_id' => $departmentId,
                'document_type_id' => $documentTypeId,
                'confidentiality' => $confidentiality,
            ],
        ]);
    }

    /**
     * Generate document number preview.
     */
    public function generateNumber(Request $request)
    {
        if (! Auth::user()?->hasPermission('create_sop') && ! Auth::user()?->hasPermission('update_sop')) {
            abort(403, 'Akses Ditolak.');
        }

        $deptId = (int) $request->input('department_id');
        $type = $request->input('document_type_id') ?? $request->input('document_type', 'SOP');

        $number = DocumentNumberService::generateMasterDocumentNumber($deptId, $type);

        return response()->json(['document_number' => $number]);
    }

    /**
     * Resolve classification_id <-> confidentiality from Data Master.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveClassification(array $data, ?MasterDocument $existing = null): array
    {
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

        if (! empty($data['document_status_id'])) {
            $statusModel = DocumentStatus::withTrashed()->find((int) $data['document_status_id']);
            if ($statusModel) {
                $data['document_status_id'] = $statusModel->id;
                $data['control_status'] = $statusModel->code;
            }
        } else {
            $code = (string) ($data['control_status'] ?? $existing?->control_status ?? 'TERKENDALI');
            $statusModel = DocumentStatus::where('code', $code)->first()
                ?? DocumentStatus::where('code', 'TERKENDALI')->first();
            $data['control_status'] = $statusModel ? $statusModel->code : $code;
            $data['document_status_id'] = $statusModel?->id;
        }

        unset($data['file'], $data['attachments'], $data['remove_attachment_ids']);

        return $data;
    }

    /**
     * Collect uploaded files from attachments[] and legacy file input.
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
     * Store a newly created master document.
     */
    public function store(MasterDocumentRequest $request): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('create_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menambahkan dokumen master.');
        }

        $data = $this->resolveClassification($request->validated());

        if (empty($data['version'])) {
            $baseNumber = $data['document_number'];
            $existingDocuments = MasterDocument::withTrashed()
                ->where(function ($q) use ($baseNumber) {
                    $q->where('document_number', $baseNumber)
                        ->orWhere('document_number', 'like', "{$baseNumber}-v%");
                })
                ->get();

            if ($existingDocuments->isEmpty()) {
                $version = '01';
            } else {
                $maxVersion = 0;
                foreach ($existingDocuments as $doc) {
                    $verNum = (int) $doc->version;
                    if ($verNum > $maxVersion) {
                        $maxVersion = $verNum;
                    }
                }
                $nextVersion = $maxVersion > 0 ? $maxVersion + 1 : count($existingDocuments) + 1;
                $version = sprintf('%02d', $nextVersion);
            }
            $data['version'] = $version;
        }

        if (empty($data['expired_date']) && ! empty($data['effective_date'])) {
            $data['expired_date'] = Carbon::parse($data['effective_date'])->addYears(3)->toDateString();
        }
        if (($data['control_status'] ?? null) === 'TERKENDALI' && ! empty($data['expired_date']) && $data['expired_date'] <= Carbon::today()->toDateString()) {
            $data['control_status'] = 'KADALUARSA';
            $data['document_status_id'] = DocumentStatus::where('code', 'KADALUARSA')->value('id') ?? $data['document_status_id'] ?? null;
        }

        if ($data['control_status'] !== 'TERKENDALI' && MasterDocument::where('document_number', $data['document_number'])->exists()) {
            return back()
                ->withErrors(['document_number' => "Nomor dokumen '{$data['document_number']}' sudah digunakan oleh dokumen aktif lain."])
                ->withInput();
        }

        $data['created_by'] = Auth::id();
        $data['file_path'] = '';
        $uploadedFiles = $this->collectUploadedFiles($request);

        $archivedLogInfo = null;
        $document = DB::transaction(function () use ($data, $uploadedFiles, &$archivedLogInfo) {
            $trashedConflict = MasterDocument::onlyTrashed()->where('document_number', $data['document_number'])->first();
            if ($trashedConflict) {
                $delSuffix = "-del-{$trashedConflict->id}";
                $delBase = Str::limit($trashedConflict->document_number, max(1, 100 - strlen($delSuffix)), '');
                $safeDeletedNumber = "{$delBase}{$delSuffix}";
                $delCounter = 2;
                while (MasterDocument::withTrashed()->where('document_number', $safeDeletedNumber)->exists()) {
                    $extraSuffix = "{$delSuffix}-{$delCounter}";
                    $delBase = Str::limit($trashedConflict->document_number, max(1, 100 - strlen($extraSuffix)), '');
                    $safeDeletedNumber = "{$delBase}{$extraSuffix}";
                    $delCounter++;
                }
                $trashedConflict->update(['document_number' => $safeDeletedNumber]);
            }

            if ($data['control_status'] === 'TERKENDALI') {
                $existing = MasterDocument::where('document_number', $data['document_number'])->first();
                if ($existing) {
                    $verSuffix = "-v{$existing->version}";
                    $arcBase = Str::limit($existing->document_number, max(1, 100 - strlen($verSuffix)), '');
                    $archivedNumber = "{$arcBase}{$verSuffix}";
                    $suffix = 2;
                    while (MasterDocument::withTrashed()->where('document_number', $archivedNumber)->exists()) {
                        $extraSuffix = "{$verSuffix}-{$suffix}";
                        $arcBase = Str::limit($existing->document_number, max(1, 100 - strlen($extraSuffix)), '');
                        $archivedNumber = "{$arcBase}{$extraSuffix}";
                        $suffix++;
                    }

                    $existing->update([
                        'document_number' => $archivedNumber,
                        'control_status' => 'KADALUARSA',
                        'document_status_id' => DocumentStatus::where('code', 'KADALUARSA')->value('id') ?? $existing->document_status_id,
                        'expired_date' => Carbon::today()->toDateString(),
                    ]);

                    $archivedLogInfo = [
                        'version' => $existing->version,
                        'archived_number' => $archivedNumber,
                    ];
                }
            }

            $doc = MasterDocument::create($data);
            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($doc, $uploadedFiles, 'documents', 'dokumen', false, Auth::id());
                if ($stored->isNotEmpty()) {
                    $doc->update(['file_path' => $stored->first()->stored_path]);
                }
            }

            return $doc;
        });

        if ($archivedLogInfo) {
            ActivityLogger::log(
                'ARCHIVE_SOP',
                "Dokumen versi {$archivedLogInfo['version']} dialihkan statusnya menjadi KADALUARSA dengan nomor arsip {$archivedLogInfo['archived_number']}"
            );
        }

        ActivityLogger::log(
            'CREATE_MASTER_DOCUMENT',
            "Menambahkan dokumen master: {$document->document_number} ({$document->title}) versi {$document->version}"
        );

        return redirect()->route('documents.index')
            ->with('success', "Dokumen master {$document->document_number} versi {$document->version} berhasil disimpan.");
    }

    /**
     * Update the specified master document.
     */
    public function update(MasterDocumentRequest $request, MasterDocument $document): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui dokumen master.');
        }

        $validated = $request->validated();
        $removeIds = $validated['remove_attachment_ids'] ?? [];
        $data = $this->resolveClassification($validated, $document);

        if (empty($data['version'])) {
            $data['version'] = $document->version;
        }
        if (empty($data['expired_date']) && ! empty($data['effective_date'])) {
            $data['expired_date'] = Carbon::parse($data['effective_date'])->addYears(3)->toDateString();
        }
        if (($data['control_status'] ?? null) === 'TERKENDALI' && ! empty($data['expired_date']) && $data['expired_date'] <= Carbon::today()->toDateString()) {
            $data['control_status'] = 'KADALUARSA';
            $data['document_status_id'] = DocumentStatus::where('code', 'KADALUARSA')->value('id') ?? $data['document_status_id'] ?? null;
        }

        $fieldsToTrack = [
            'document_number', 'title', 'department_id', 'document_type_id',
            'version', 'effective_date', 'expired_date', 'control_status',
            'document_status_id', 'classification_id', 'confidentiality',
        ];
        $oldValues = $document->only($fieldsToTrack);
        $uploadedFiles = $this->collectUploadedFiles($request);

        DB::transaction(function () use ($document, $data, $removeIds, $uploadedFiles) {
            $document->update($data);

            if (! empty($removeIds)) {
                AttachmentService::deleteByIds($document, $removeIds);
            }

            if (! empty($uploadedFiles)) {
                $stored = AttachmentService::storeMany($document, $uploadedFiles, 'documents', 'dokumen', false, Auth::id());
                if ($stored->isNotEmpty()) {
                    $document->update(['file_path' => $stored->first()->stored_path]);
                }
            } else {
                $firstRemaining = $document->attachments()->first();
                if ($firstRemaining) {
                    $document->update(['file_path' => $firstRemaining->stored_path]);
                }
            }
        });

        $document->refresh();
        $newValues = $document->only($fieldsToTrack);

        ActivityLogger::log(
            'UPDATE_MASTER_DOCUMENT',
            "Memperbarui dokumen master: {$document->document_number} ({$document->title})",
            null,
            $oldValues,
            $newValues
        );

        return redirect()->back()
            ->with('success', "Dokumen master {$document->document_number} berhasil diperbarui.");
    }

    /**
     * Remove the specified master document (Soft Delete).
     */
    public function destroy(MasterDocument $document): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('delete_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menghapus dokumen master.');
        }

        $docNumber = $document->document_number;
        $document->delete();

        ActivityLogger::log(
            'DELETE_MASTER_DOCUMENT',
            "Menghapus (soft delete) dokumen master: {$docNumber}"
        );

        return redirect()->back()
            ->with('success', "Dokumen master {$docNumber} berhasil dipindahkan ke arsip sampah.");
    }

    /**
     * Download or view document file with role & confidentiality verification.
     */
    public function download(MasterDocument $document): StreamedResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh Dokumen Master SOP.');
        }

        if (in_array(strtolower(trim((string) $document->confidentiality)), ['rahasia', 'sangat rahasia'], true)) {
            $hasSpecialRole = ! $user->isDepartmentScoped() || (bool) $user->is_pjs_active;
            $isOwnerDepartment = $user->department_id !== null
                && $document->department_id !== null
                && (int) $user->department_id === (int) $document->department_id;

            if (! $hasSpecialRole && ! $isOwnerDepartment) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh dokumen dengan klasifikasi kerahasiaan ini.');
            }
        }

        $path = $document->file_path;
        $downloadName = $path ? basename($path) : null;
        if (empty($path) || ! Storage::disk('local')->exists($path)) {
            $fallback = $document->attachments()->first();
            if ($fallback && Storage::disk('local')->exists($fallback->stored_path)) {
                $path = $fallback->stored_path;
                $downloadName = $fallback->original_name ?: basename($path);
            } else {
                abort(404, 'File dokumen tidak ditemukan di penyimpanan server.');
            }
        }

        ActivityLogger::log(
            'DOWNLOAD_MASTER_DOCUMENT',
            "Mengunduh file dokumen master: {$document->document_number}"
        );

        return Storage::disk('local')->download($path, $downloadName);
    }
}
