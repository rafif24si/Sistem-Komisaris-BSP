<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('document_statuses')) {
            return;
        }

        $now = now();

        // 1. Pastikan status TERKENDALI bernama 'Berlaku'
        $berlaku = DB::table('document_statuses')->where('code', 'TERKENDALI')->first();
        if ($berlaku) {
            DB::table('document_statuses')->where('id', $berlaku->id)->update([
                'name' => 'Berlaku',
                'is_system' => true,
                'is_active' => true,
                'deleted_at' => null,
                'updated_at' => $now,
            ]);
            $berlakuId = $berlaku->id;
        } else {
            $berlakuId = DB::table('document_statuses')->insertGetId([
                'code' => 'TERKENDALI',
                'name' => 'Berlaku',
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Pastikan status KADALUARSA bernama 'Tidak Berlaku'
        $tidakBerlaku = DB::table('document_statuses')->where('code', 'KADALUARSA')->first();
        if ($tidakBerlaku) {
            DB::table('document_statuses')->where('id', $tidakBerlaku->id)->update([
                'name' => 'Tidak Berlaku',
                'is_system' => true,
                'is_active' => true,
                'deleted_at' => null,
                'updated_at' => $now,
            ]);
            $tidakBerlakuId = $tidakBerlaku->id;
        } else {
            $tidakBerlakuId = DB::table('document_statuses')->insertGetId([
                'code' => 'KADALUARSA',
                'name' => 'Tidak Berlaku',
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Alihkan dokumen lama berstatus TIDAK_TERKENDALI (jika ada) ke KADALUARSA ('Tidak Berlaku') lalu soft-delete TIDAK_TERKENDALI
        $uncontrolled = DB::table('document_statuses')->where('code', 'TIDAK_TERKENDALI')->first();
        if ($uncontrolled) {
            if (Schema::hasTable('master_documents')) {
                DB::table('master_documents')
                    ->where('control_status', 'TIDAK_TERKENDALI')
                    ->orWhere('document_status_id', $uncontrolled->id)
                    ->update([
                        'control_status' => 'KADALUARSA',
                        'document_status_id' => $tidakBerlakuId,
                    ]);
            }

            DB::table('document_statuses')->where('id', $uncontrolled->id)->update([
                'is_system' => false,
                'is_active' => false,
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 4. Pastikan seluruh baris master_documents tertaut ke ID status terbaru
        if (Schema::hasTable('master_documents')) {
            DB::table('master_documents')
                ->where('control_status', 'TERKENDALI')
                ->whereNull('document_status_id')
                ->update(['document_status_id' => $berlakuId]);

            DB::table('master_documents')
                ->where('control_status', 'KADALUARSA')
                ->whereNull('document_status_id')
                ->update(['document_status_id' => $tidakBerlakuId]);
        }
    }

    public function down(): void
    {
        // Non-destructive data migration
    }
};
