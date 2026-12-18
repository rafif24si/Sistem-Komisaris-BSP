<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        $superAdmins = DB::table('users')
            ->where('role', 'super_admin')
            ->get(['id', 'employee_id', 'email']);

        if ($superAdmins->isEmpty()) {
            return;
        }

        $linkedEmployeeIds = $superAdmins
            ->pluck('employee_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $superAdminEmails = $superAdmins
            ->pluck('email')
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values()
            ->all();

        // 1. Lepas tautan employee_id pada seluruh akun Super Admin (tetap menjaga name/email/department_id akun)
        DB::table('users')
            ->where('role', 'super_admin')
            ->whereNotNull('employee_id')
            ->update([
                'employee_id' => null,
                'updated_at' => $now,
            ]);

        // 2. Kumpulkan ID pegawai non-Super Admin yang aktif tertaut agar tidak pernah terhapus
        $nonSuperAdminEmployeeIds = DB::table('users')
            ->where('role', '!=', 'super_admin')
            ->whereNotNull('employee_id')
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // 3. Soft-delete entri Data Master Pegawai yang hanya milik akun Super Admin (tanpa forceDelete)
        $candidateIds = DB::table('employees')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($linkedEmployeeIds, $superAdminEmails) {
                if (! empty($linkedEmployeeIds)) {
                    $q->whereIn('id', $linkedEmployeeIds);
                }
                if (! empty($superAdminEmails)) {
                    $method = empty($linkedEmployeeIds) ? 'whereIn' : 'orWhereIn';
                    $q->{$method}(DB::raw('LOWER(email)'), $superAdminEmails);
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => in_array($id, $nonSuperAdminEmployeeIds, true))
            ->values()
            ->all();

        if (! empty($candidateIds)) {
            DB::table('employees')
                ->whereIn('id', $candidateIds)
                ->update([
                    'deleted_at' => $now,
                    'updated_at' => $now,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op non-destruktif agar Super Admin tidak ditautkan kembali ke Data Master Pegawai.
    }
};
