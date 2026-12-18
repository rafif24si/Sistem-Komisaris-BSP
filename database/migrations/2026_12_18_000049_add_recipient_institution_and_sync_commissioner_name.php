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
            if (! Schema::hasColumn('letters', 'recipient_institution')) {
                $table->string('recipient_institution', 255)->nullable()->after('recipient');
            }
        });

        // Sinkronisasi nama default akun Pak Komisaris / Super Admin menjadi 'H. Heriyanto, S.H'
        if (Schema::hasTable('users')) {
            $now = now();
            $genericLowerNames = [
                '',
                'superadmin',
                'super admin',
                'super administrator',
                'super administrator komisaris',
                'super admin komisaris',
                'komisaris',
                'administrator',
                'admin',
                'h. heriyanto, sh',
            ];

            $candidates = DB::table('users')
                ->where(function ($q) {
                    $q->where('role', 'super_admin')
                        ->orWhereIn('email', ['superadmin@bsp.co.id', 'superadmin@bsp.com'])
                        ->orWhere('name', 'H. Heriyanto, SH');
                })
                ->get(['id', 'name', 'employee_id']);

            foreach ($candidates as $row) {
                $trimmed = trim((string) ($row->name ?? ''));
                $lower = strtolower($trimmed);
                $needsFix = $trimmed === ''
                    || str_contains($trimmed, '@')
                    || in_array($lower, $genericLowerNames, true)
                    || str_contains($lower, 'super admin');

                if ($needsFix) {
                    DB::table('users')
                        ->where('id', $row->id)
                        ->update([
                            'name' => 'H. Heriyanto, S.H',
                            'updated_at' => $now,
                        ]);

                    if (! empty($row->employee_id) && Schema::hasTable('employees')) {
                        DB::table('employees')
                            ->where('id', $row->employee_id)
                            ->update([
                                'name' => 'H. Heriyanto, S.H',
                                'updated_at' => $now,
                            ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (Schema::hasColumn('letters', 'recipient_institution')) {
                $table->dropColumn('recipient_institution');
            }
        });
    }
};
