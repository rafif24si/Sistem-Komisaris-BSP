<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Sinkronisasi nama default Super Administrator menjadi H. Heriyanto, SH jika masih memakai label lama
        DB::table('users')
            ->where('role', 'super_admin')
            ->where('name', 'Super Administrator Komisaris')
            ->update([
                'name' => 'H. Heriyanto, SH',
                'updated_at' => $now,
            ]);

        // 2. Perluasan tabel letters
        Schema::table('letters', function (Blueprint $table) {
            if (! Schema::hasColumn('letters', 'sender_department_id')) {
                $table->foreignId('sender_department_id')
                    ->nullable()
                    ->after('sender')
                    ->constrained('departments')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('letters', 'letter_type_id')) {
                $table->foreignId('letter_type_id')
                    ->nullable()
                    ->after('letter_type_code')
                    ->constrained('letter_types')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('letters', 'classification_id')) {
                $table->foreignId('classification_id')
                    ->nullable()
                    ->after('confidentiality')
                    ->constrained('document_classifications')
                    ->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE `letters` MODIFY COLUMN `confidentiality` VARCHAR(50) NOT NULL DEFAULT 'Biasa'");

        $biasaId = DB::table('document_classifications')->where('code', 'BIASA')->value('id');
        $rahasiaId = DB::table('document_classifications')->where('code', 'RAHASIA')->value('id');

        DB::table('letters')->where('confidentiality', 'Sangat Rahasia')->update(['confidentiality' => 'Rahasia']);
        DB::table('letters')->where('confidentiality', 'Terbatas')->update(['confidentiality' => 'Biasa']);

        if ($rahasiaId) {
            DB::table('letters')->where('confidentiality', 'Rahasia')->whereNull('classification_id')->update(['classification_id' => $rahasiaId]);
        }
        if ($biasaId) {
            DB::table('letters')->where('confidentiality', 'Biasa')->whereNull('classification_id')->update(['classification_id' => $biasaId]);
        }

        // Backfill pivot letter_departments untuk surat keluar eksisting
        $existingOutgoing = DB::table('letters')
            ->where('direction', 'outgoing')
            ->whereNotNull('recipient_department_id')
            ->get(['id', 'recipient_department_id']);

        foreach ($existingOutgoing as $row) {
            DB::table('letter_departments')->updateOrInsert(
                ['letter_id' => $row->id, 'department_id' => $row->recipient_department_id],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }

        // 3. Perluasan tabel master_documents
        Schema::table('master_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('master_documents', 'classification_id')) {
                $table->foreignId('classification_id')
                    ->nullable()
                    ->after('confidentiality')
                    ->constrained('document_classifications')
                    ->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE `master_documents` MODIFY COLUMN `confidentiality` VARCHAR(50) NOT NULL DEFAULT 'Biasa'");
        DB::table('master_documents')->where('confidentiality', 'Sangat Rahasia')->update(['confidentiality' => 'Rahasia']);
        DB::table('master_documents')->where('confidentiality', 'Terbatas')->update(['confidentiality' => 'Biasa']);

        if ($rahasiaId) {
            DB::table('master_documents')->where('confidentiality', 'Rahasia')->whereNull('classification_id')->update(['classification_id' => $rahasiaId]);
        }
        if ($biasaId) {
            DB::table('master_documents')->where('confidentiality', 'Biasa')->whereNull('classification_id')->update(['classification_id' => $biasaId]);
        }

        // 4. Perluasan & penyelarasan tabel dispositions (Sifat Perintah: Segera / Biasa + lampiran)
        Schema::table('dispositions', function (Blueprint $table) {
            if (! Schema::hasColumn('dispositions', 'attachment_path')) {
                $table->string('attachment_path', 255)->nullable()->after('completion_notes');
            }
        });

        DB::table('dispositions')->where('urgency', 'Rahasia')->update(['urgency' => 'Segera']);
        DB::statement("ALTER TABLE `dispositions` MODIFY COLUMN `urgency` ENUM('Biasa', 'Segera') NOT NULL DEFAULT 'Biasa'");

        // 5. Penyelarasan tabel meetings (Sifat Rapat: Umum / Terbatas)
        DB::statement("ALTER TABLE `meetings` MODIFY COLUMN `confidentiality` VARCHAR(50) NOT NULL DEFAULT 'Umum'");
        DB::table('meetings')->where('confidentiality', 'Biasa')->update(['confidentiality' => 'Umum']);
        DB::table('meetings')->whereIn('confidentiality', ['Rahasia', 'Sangat Rahasia'])->update(['confidentiality' => 'Terbatas']);

        // 6. Perluasan tabel kpis (relasi kpi_unit_id ke kpi_units)
        Schema::table('kpis', function (Blueprint $table) {
            if (! Schema::hasColumn('kpis', 'kpi_unit_id')) {
                $table->foreignId('kpi_unit_id')
                    ->nullable()
                    ->after('unit')
                    ->constrained('kpi_units')
                    ->nullOnDelete();
            }
        });

        $unitMap = DB::table('kpi_units')->pluck('id', 'name')->all();
        $symbolMap = DB::table('kpi_units')->pluck('id', 'symbol')->all();

        $kpis = DB::table('kpis')->whereNull('kpi_unit_id')->get(['id', 'unit']);
        foreach ($kpis as $kpi) {
            $u = trim((string) ($kpi->unit ?? ''));
            $matchedId = $unitMap[$u]
                ?? $symbolMap[$u]
                ?? ($u === '%' ? ($unitMap['Persen'] ?? null) : null);
            if ($matchedId) {
                DB::table('kpis')->where('id', $kpi->id)->update(['kpi_unit_id' => $matchedId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('kpis', function (Blueprint $table) {
            if (Schema::hasColumn('kpis', 'kpi_unit_id')) {
                $table->dropForeign(['kpi_unit_id']);
                $table->dropColumn('kpi_unit_id');
            }
        });

        Schema::table('dispositions', function (Blueprint $table) {
            if (Schema::hasColumn('dispositions', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });

        Schema::table('master_documents', function (Blueprint $table) {
            if (Schema::hasColumn('master_documents', 'classification_id')) {
                $table->dropForeign(['classification_id']);
                $table->dropColumn('classification_id');
            }
        });

        Schema::table('letters', function (Blueprint $table) {
            foreach (['classification_id', 'letter_type_id', 'sender_department_id'] as $col) {
                if (Schema::hasColumn('letters', $col)) {
                    $table->dropForeign([$col]);
                    $table->dropColumn($col);
                }
            }
        });
    }
};
