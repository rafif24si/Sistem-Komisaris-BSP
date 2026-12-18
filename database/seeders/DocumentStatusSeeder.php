<?php

namespace Database\Seeders;

use App\Models\DocumentStatus;
use Illuminate\Database\Seeder;

class DocumentStatusSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'TERKENDALI', 'name' => 'Berlaku', 'is_system' => true, 'is_active' => true],
            ['code' => 'KADALUARSA', 'name' => 'Tidak Berlaku', 'is_system' => true, 'is_active' => true],
        ];

        foreach ($items as $item) {
            DocumentStatus::withTrashed()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'is_system' => $item['is_system'],
                    'is_active' => $item['is_active'],
                    'deleted_at' => null,
                ]
            );
        }
    }
}
