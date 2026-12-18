<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'SD', 'name' => 'Surat Dinas', 'description' => 'Surat korespondensi dinas resmi Komisaris'],
            ['code' => 'LHA', 'name' => 'Laporan Hasil Audit / LHA', 'description' => 'Laporan hasil evaluasi dan audit pengawasan'],
            ['code' => 'ND', 'name' => 'Nota Dinas', 'description' => 'Komunikasi kedinasan internal Komisaris'],
            ['code' => 'UND', 'name' => 'Undangan', 'description' => 'Surat undangan rapat atau kegiatan resmi'],
            ['code' => 'ST', 'name' => 'Surat Tugas', 'description' => 'Penugasan resmi Komisaris dan Komite Audit'],
            ['code' => 'MM', 'name' => 'Memo', 'description' => 'Memo internal singkat Komisaris'],
            ['code' => 'LAP', 'name' => 'Laporan', 'description' => 'Laporan berkala dan pelaporan khusus'],
        ];

        foreach ($items as $item) {
            LetterType::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
