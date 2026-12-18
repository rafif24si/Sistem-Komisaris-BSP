<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('letter_types')) {
            Schema::create('letter_types', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 150)->unique();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('kpi_units')) {
            Schema::create('kpi_units', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('symbol', 30)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('document_classifications')) {
            Schema::create('document_classifications', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('file_attachments')) {
            Schema::create('file_attachments', function (Blueprint $table) {
                $table->id();
                $table->string('attachable_type');
                $table->unsignedBigInteger('attachable_id');
                $table->string('original_name');
                $table->string('stored_path', 500);
                $table->string('mime_type', 150)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['attachable_type', 'attachable_id'], 'file_attachments_attachable_idx');
            });
        }

        if (! Schema::hasTable('letter_departments')) {
            Schema::create('letter_departments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['letter_id', 'department_id']);
            });
        }

        $now = now();

        // Seed awal Data Master Jenis Surat
        $letterTypes = [
            ['code' => 'SD', 'name' => 'Surat Dinas', 'description' => 'Surat korespondensi dinas resmi Komisaris'],
            ['code' => 'LHA', 'name' => 'Laporan Hasil Audit / LHA', 'description' => 'Laporan hasil evaluasi dan audit pengawasan'],
            ['code' => 'ND', 'name' => 'Nota Dinas', 'description' => 'Komunikasi kedinasan internal Komisaris'],
            ['code' => 'UND', 'name' => 'Undangan', 'description' => 'Surat undangan rapat atau kegiatan resmi'],
            ['code' => 'ST', 'name' => 'Surat Tugas', 'description' => 'Penugasan resmi Komisaris dan Komite Audit'],
            ['code' => 'MM', 'name' => 'Memo', 'description' => 'Memo internal singkat Komisaris'],
            ['code' => 'LAP', 'name' => 'Laporan', 'description' => 'Laporan berkala dan pelaporan khusus'],
        ];
        foreach ($letterTypes as $lt) {
            if (! DB::table('letter_types')->where('code', $lt['code'])->exists()) {
                DB::table('letter_types')->insert([
                    ...$lt,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed awal Data Master Satuan Ukur KPI (Persen, Hari, Dokumen, Laporan)
        $kpiUnits = [
            ['name' => 'Persen', 'symbol' => '%'],
            ['name' => 'Hari', 'symbol' => 'Hari'],
            ['name' => 'Dokumen', 'symbol' => 'Dokumen'],
            ['name' => 'Laporan', 'symbol' => 'Laporan'],
        ];
        foreach ($kpiUnits as $unit) {
            if (! DB::table('kpi_units')->where('name', $unit['name'])->exists()) {
                DB::table('kpi_units')->insert([
                    ...$unit,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed awal Data Master Status & Kerahasiaan Dokumen (Hanya Biasa & Rahasia)
        $classifications = [
            ['code' => 'BIASA', 'name' => 'Biasa'],
            ['code' => 'RAHASIA', 'name' => 'Rahasia'],
        ];
        foreach ($classifications as $cls) {
            if (! DB::table('document_classifications')->where('code', $cls['code'])->exists()) {
                DB::table('document_classifications')->insert([
                    ...$cls,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_departments');
        Schema::dropIfExists('file_attachments');
        Schema::dropIfExists('document_classifications');
        Schema::dropIfExists('kpi_units');
        Schema::dropIfExists('letter_types');
    }
};
