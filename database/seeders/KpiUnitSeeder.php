<?php

namespace Database\Seeders;

use App\Models\KpiUnit;
use Illuminate\Database\Seeder;

class KpiUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Dokumen', 'symbol' => 'Dokumen'],
            ['name' => 'Kegiatan', 'symbol' => 'Kegiatan'],
            ['name' => 'Hari', 'symbol' => 'Hari'],
            ['name' => 'Persen', 'symbol' => '%'],
            ['name' => 'Laporan', 'symbol' => 'Laporan'],
        ];

        foreach ($units as $unit) {
            KpiUnit::updateOrCreate(
                ['name' => $unit['name']],
                [
                    'symbol' => $unit['symbol'],
                    'is_active' => true,
                ]
            );
        }
    }
}
