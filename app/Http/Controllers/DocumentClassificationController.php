<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentClassificationRequest;
use App\Models\DocumentClassification;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DocumentClassificationController extends Controller
{
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master status & kerahasiaan.');
        }

        $search = $request->input('search');
        $query = DocumentClassification::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return Inertia::render('MasterData/DocumentClassifications/Index', [
            'classifications' => $query->orderBy('id')->paginate(10)->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(DocumentClassificationRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        $trashed = DocumentClassification::onlyTrashed()
            ->where('code', $data['code'])
            ->orWhere(fn ($q) => $q->onlyTrashed()->where('name', $data['name']))
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $cls = $trashed;
        } else {
            $cls = DocumentClassification::create($data);
        }

        ActivityLogger::log('CREATE_DOCUMENT_CLASSIFICATION', "Menambahkan master status & kerahasiaan: {$cls->code} - {$cls->name}");

        return redirect()->route('document-classifications.index')
            ->with('success', "Status / kerahasiaan '{$cls->name}' berhasil ditambahkan.");
    }

    public function update(DocumentClassificationRequest $request, DocumentClassification $documentClassification): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        if ($data['code'] !== $documentClassification->code && DocumentClassification::onlyTrashed()->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => "Kode klasifikasi '{$data['code']}' sudah ada pada arsip terhapus."]);
        }
        if ($data['name'] !== $documentClassification->name && DocumentClassification::onlyTrashed()->where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => "Nama klasifikasi '{$data['name']}' sudah ada pada arsip terhapus."]);
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $documentClassification->update($data);

        ActivityLogger::log('UPDATE_DOCUMENT_CLASSIFICATION', "Memperbarui master status & kerahasiaan: {$documentClassification->code} - {$documentClassification->name}");

        return redirect()->back()->with('success', "Status / kerahasiaan '{$documentClassification->name}' berhasil diperbarui.");
    }

    public function destroy(DocumentClassification $documentClassification): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $usedDocs = MasterDocument::where('classification_id', $documentClassification->id)
            ->orWhere('confidentiality', $documentClassification->name)
            ->count();
        $usedLetters = Letter::where('classification_id', $documentClassification->id)
            ->orWhere('confidentiality', $documentClassification->name)
            ->count();

        if (($usedDocs + $usedLetters) > 0) {
            return redirect()->back()
                ->with('error', "Status '{$documentClassification->name}' tidak dapat dihapus karena masih digunakan oleh {$usedDocs} dokumen dan {$usedLetters} surat aktif.");
        }

        $name = $documentClassification->name;
        $documentClassification->delete();

        ActivityLogger::log('DELETE_DOCUMENT_CLASSIFICATION', "Menghapus (soft delete) master status & kerahasiaan: {$name}");

        return redirect()->back()->with('success', "Status / kerahasiaan '{$name}' berhasil dihapus.");
    }
}
