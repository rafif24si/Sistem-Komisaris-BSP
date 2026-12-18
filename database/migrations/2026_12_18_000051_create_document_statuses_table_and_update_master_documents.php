<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('document_statuses')) {
            Schema::create('document_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 120)->unique();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        $now = now();
        $defaults = [
            ['code' => 'TERKENDALI', 'name' => 'Masih Layak Digunakan (Terkendali)', 'is_system' => true, 'is_active' => true],
            ['code' => 'TIDAK_TERKENDALI', 'name' => 'Tidak Terkendali', 'is_system' => true, 'is_active' => true],
            ['code' => 'KADALUARSA', 'name' => 'Kadaluarsa', 'is_system' => true, 'is_active' => true],
        ];

        foreach ($defaults as $row) {
            if (! DB::table('document_statuses')->where('code', $row['code'])->exists()) {
                DB::table('document_statuses')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        if (Schema::hasTable('master_documents')) {
            // Ubah ENUM control_status menjadi VARCHAR(50) agar mendukung status kelayakan kustom dari Data Master
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE `master_documents` MODIFY `control_status` VARCHAR(50) NOT NULL DEFAULT 'TERKENDALI'");
            } else {
                Schema::table('master_documents', function (Blueprint $table) {
                    $table->string('control_status', 50)->default('TERKENDALI')->change();
                });
            }

            if (! Schema::hasColumn('master_documents', 'document_status_id')) {
                Schema::table('master_documents', function (Blueprint $table) {
                    $table->foreignId('document_status_id')
                        ->nullable()
                        ->after('control_status')
                        ->constrained('document_statuses')
                        ->nullOnDelete();
                });
            }

            $statusMap = DB::table('document_statuses')->pluck('id', 'code');
            foreach ($statusMap as $code => $statusId) {
                DB::table('master_documents')
                    ->where('control_status', $code)
                    ->whereNull('document_status_id')
                    ->update(['document_status_id' => $statusId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('master_documents') && Schema::hasColumn('master_documents', 'document_status_id')) {
            Schema::table('master_documents', function (Blueprint $table) {
                $table->dropConstrainedForeignId('document_status_id');
            });
        }

        Schema::dropIfExists('document_statuses');
    }
};
