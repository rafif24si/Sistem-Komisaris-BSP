<?php

namespace Database\Seeders;

use App\Models\DocumentClassification;
use Illuminate\Database\Seeder;

class DocumentClassificationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'BIASA', 'name' => 'Biasa'],
            ['code' => 'RAHASIA', 'name' => 'Rahasia'],
        ];

        foreach ($items as $item) {
            DocumentClassification::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
