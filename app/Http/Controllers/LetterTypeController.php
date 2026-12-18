<?php

namespace App\Http\Controllers;

use App\Http\Requests\LetterTypeRequest;
use App\Models\Letter;
use App\Models\LetterType;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LetterTypeController extends Controller
{
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master jenis surat.');
        }

        $search = $request->input('search');
        $query = LetterType::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return Inertia::render('MasterData/LetterTypes/Index', [
            'letterTypes' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(LetterTypeRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        $trashed = LetterType::onlyTrashed()
            ->where('code', $data['code'])
            ->orWhere(fn ($q) => $q->onlyTrashed()->where('name', $data['name']))
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $letterType = $trashed;
        } else {
            $letterType = LetterType::create($data);
        }

        ActivityLogger::log('CREATE_LETTER_TYPE', "Menambahkan master jenis surat: {$letterType->code} - {$letterType->name}");

        return redirect()->route('letter-types.index')
            ->with('success', "Jenis surat '{$letterType->name}' berhasil ditambahkan.");
    }

    public function update(LetterTypeRequest $request, LetterType $letterType): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));

        if ($data['code'] !== $letterType->code && LetterType::onlyTrashed()->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => "Kode jenis surat '{$data['code']}' sudah ada pada arsip terhapus."]);
        }
        if ($data['name'] !== $letterType->name && LetterType::onlyTrashed()->where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => "Nama jenis surat '{$data['name']}' sudah ada pada arsip terhapus."]);
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $letterType->update($data);

        ActivityLogger::log('UPDATE_LETTER_TYPE', "Memperbarui master jenis surat: {$letterType->code} - {$letterType->name}");

        return redirect()->back()->with('success', "Jenis surat '{$letterType->name}' berhasil diperbarui.");
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $usedCount = Letter::where('letter_type_id', $letterType->id)->count();
        if ($usedCount > 0) {
            return redirect()->back()
                ->with('error', "Jenis surat '{$letterType->name}' tidak dapat dihapus karena masih digunakan oleh {$usedCount} surat aktif.");
        }

        $name = $letterType->name;
        $letterType->delete();

        ActivityLogger::log('DELETE_LETTER_TYPE', "Menghapus (soft delete) master jenis surat: {$name}");

        return redirect()->back()->with('success', "Jenis surat '{$name}' berhasil dihapus.");
    }
}
