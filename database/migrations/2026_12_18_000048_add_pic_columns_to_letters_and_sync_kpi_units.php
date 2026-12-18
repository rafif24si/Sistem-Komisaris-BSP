<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (! Schema::hasColumn('letters', 'sender_pic')) {
                $table->string('sender_pic', 150)->nullable()->after('sender_department_id');
            }
            if (! Schema::hasColumn('letters', 'recipient_pic')) {
                $table->string('recipient_pic', 150)->nullable()->after('recipient');
            }
        });

        // Pastikan seluruh 5 satuan ukur KPI utama tersedia secara idempoten tanpa mereset data lokal
        if (Schema::hasTable('kpi_units')) {
            $now = now();
            $units = [
                ['name' => 'Dokumen', 'symbol' => 'Dokumen'],
                ['name' => 'Kegiatan', 'symbol' => 'Kegiatan'],
                ['name' => 'Hari', 'symbol' => 'Hari'],
                ['name' => 'Persen', 'symbol' => '%'],
                ['name' => 'Laporan', 'symbol' => 'Laporan'],
            ];

            foreach ($units as $unit) {
                $existing = DB::table('kpi_units')->where('name', $unit['name'])->first();
                if ($existing) {
                    DB::table('kpi_units')
                        ->where('id', $existing->id)
                        ->update([
                            'symbol' => $unit['symbol'],
                            'is_active' => true,
                            'deleted_at' => null,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('kpi_units')->insert([
                        'name' => $unit['name'],
                        'symbol' => $unit['symbol'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (Schema::hasColumn('letters', 'recipient_pic')) {
                $table->dropColumn('recipient_pic');
            }
            if (Schema::hasColumn('letters', 'sender_pic')) {
                $table->dropColumn('sender_pic');
            }
        });
    }
};
