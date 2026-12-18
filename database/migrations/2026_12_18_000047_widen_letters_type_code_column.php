<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `letters` MODIFY COLUMN `letter_type_code` VARCHAR(30) NULL');

        $typeMap = DB::table('letter_types')->pluck('id', 'code')->all();
        foreach ($typeMap as $code => $id) {
            DB::table('letters')
                ->where('letter_type_code', $code)
                ->whereNull('letter_type_id')
                ->update(['letter_type_id' => $id]);
        }
    }

    public function down(): void
    {
        // Keep VARCHAR(30) nullable to preserve dynamic master letter_types data safely.
    }
};
