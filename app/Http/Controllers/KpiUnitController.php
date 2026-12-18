<?php

namespace App\Http\Controllers;

use App\Http\Requests\KpiUnitRequest;
use App\Models\Kpi;
use App\Models\KpiUnit;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KpiUnitController extends Controller
{
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master satuan ukur KPI.');
        }

        $search = $request->input('search');
        $query = KpiUnit::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        return Inertia::render('MasterData/KpiUnits/Index', [
            'kpiUnits' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(KpiUnitRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['symbol'] = ! empty($data['symbol']) ? trim($data['symbol']) : $data['name'];
        $data['is_active'] = $request->boolean('is_active', true);

        $trashed = KpiUnit::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $unit = $trashed;
        } else {
            $unit = KpiUnit::create($data);
        }

        ActivityLogger::log('CREATE_KPI_UNIT', "Menambahkan master satuan ukur KPI: {$unit->name} ({$unit->symbol})");

        return redirect()->route('kpi-units.index')
            ->with('success', "Satuan ukur KPI '{$unit->name}' berhasil ditambahkan.");
    }

    public function update(KpiUnitRequest $request, KpiUnit $kpiUnit): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['symbol'] = ! empty($data['symbol']) ? trim($data['symbol']) : $data['name'];
        if ($data['name'] !== $kpiUnit->name && KpiUnit::onlyTrashed()->where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => "Satuan ukur '{$data['name']}' sudah ada pada arsip terhapus."]);
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $kpiUnit->update($data);

        ActivityLogger::log('UPDATE_KPI_UNIT', "Memperbarui master satuan ukur KPI: {$kpiUnit->name} ({$kpiUnit->symbol})");

        return redirect()->back()->with('success', "Satuan ukur KPI '{$kpiUnit->name}' berhasil diperbarui.");
    }

    public function destroy(KpiUnit $kpiUnit): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $usedCount = Kpi::where('kpi_unit_id', $kpiUnit->id)->count();
        if ($usedCount > 0) {
            return redirect()->back()
                ->with('error', "Satuan ukur '{$kpiUnit->name}' tidak dapat dihapus karena masih dipakai oleh {$usedCount} indikator KPI aktif.");
        }

        $name = $kpiUnit->name;
        $kpiUnit->delete();

        ActivityLogger::log('DELETE_KPI_UNIT', "Menghapus (soft delete) master satuan ukur KPI: {$name}");

        return redirect()->back()->with('success', "Satuan ukur KPI '{$name}' berhasil dihapus.");
    }
}
