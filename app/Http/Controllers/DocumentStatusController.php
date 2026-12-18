<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentStatusRequest;
use App\Models\DocumentStatus;
use App\Models\MasterDocument;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DocumentStatusController extends Controller
{
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master status kelayakan dokumen.');
        }

        $search = $request->input('search');
        $query = DocumentStatus::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return Inertia::render('MasterData/DocumentStatuses/Index', [
            'statuses' => $query->orderBy('id')->paginate(10)->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(DocumentStatusRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_system'] = false;
        $data['is_active'] = $request->boolean('is_active', true);

        $trashed = DocumentStatus::onlyTrashed()
            ->where('code', $data['code'])
            ->orWhere(fn ($q) => $q->onlyTrashed()->where('name', $data['name']))
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $status = $trashed;
        } else {
            $status = DocumentStatus::create($data);
        }

        ActivityLogger::log('CREATE_DOCUMENT_STATUS', "Menambahkan master status kelayakan dokumen: {$status->code} - {$status->name}");

        return redirect()->route('document-statuses.index')
            ->with('success', "Status kelayakan dokumen '{$status->name}' berhasil ditambahkan.");
    }

    public function update(DocumentStatusRequest $request, DocumentStatus $documentStatus): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = $documentStatus->is_system
            ? $documentStatus->code
            : strtoupper(trim($data['code']));

        if ($data['code'] !== $documentStatus->code && DocumentStatus::onlyTrashed()->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => "Kode status '{$data['code']}' sudah ada pada arsip terhapus."]);
        }
        if ($data['name'] !== $documentStatus->name && DocumentStatus::onlyTrashed()->where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => "Nama status '{$data['name']}' sudah ada pada arsip terhapus."]);
        }

        $oldCode = $documentStatus->code;
        if ($request->has('is_active')) {
            $data['is_active'] = $documentStatus->is_system ? true : $request->boolean('is_active');
        }

        $documentStatus->update($data);

        if (! $documentStatus->is_system && $oldCode !== $documentStatus->code) {
            MasterDocument::withTrashed()
                ->where('document_status_id', $documentStatus->id)
                ->update(['control_status' => $documentStatus->code]);
        }

        ActivityLogger::log('UPDATE_DOCUMENT_STATUS', "Memperbarui master status kelayakan dokumen: {$documentStatus->code} - {$documentStatus->name}");

        return redirect()->back()->with('success', "Status kelayakan dokumen '{$documentStatus->name}' berhasil diperbarui.");
    }

    public function destroy(DocumentStatus $documentStatus): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        if ($documentStatus->is_system) {
            return redirect()->back()
                ->with('error', "Status inti sistem '{$documentStatus->name}' tidak dapat dihapus karena digunakan oleh mekanisme retensi dan kontrol versi otomatis.");
        }

        $usedDocs = MasterDocument::where('document_status_id', $documentStatus->id)
            ->orWhere('control_status', $documentStatus->code)
            ->count();

        if ($usedDocs > 0) {
            return redirect()->back()
                ->with('error', "Status kelayakan '{$documentStatus->name}' tidak dapat dihapus karena masih digunakan oleh {$usedDocs} dokumen aktif.");
        }

        $name = $documentStatus->name;
        $documentStatus->delete();

        ActivityLogger::log('DELETE_DOCUMENT_STATUS', "Menghapus (soft delete) master status kelayakan dokumen: {$name}");

        return redirect()->back()->with('success', "Status kelayakan dokumen '{$name}' berhasil dihapus.");
    }
}
