<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')
            ->where('role', 'super_admin')
            ->where(function ($query) {
                $query->where('email', 'superadmin@bsp.co.id')
                    ->orWhere('email', 'superadmin@bsp.com')
                    ->orWhereIn(DB::raw('LOWER(TRIM(name))'), [
                        'h. heriyanto, s.h',
                        'h. heriyanto, sh',
                        'superadmin@bsp.co.id',
                        'superadmin@bsp.com',
                        '',
                    ]);
            })
            ->update(['name' => 'Super Admin']);
    }

    public function down(): void
    {
        // Non-destructive data migration
    }
};
