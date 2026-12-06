<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('timetables')) {
            DB::statement("ALTER TABLE `timetables` MODIFY COLUMN `type` VARCHAR(32) NOT NULL DEFAULT 'Lecture'");
        }
        if (Schema::hasTable('timetable_generation_entries')) {
            DB::statement("ALTER TABLE `timetable_generation_entries` MODIFY COLUMN `type` VARCHAR(32) NOT NULL DEFAULT 'Lecture'");
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive to avoid truncating 'Lunch'/'Assembly'/'Activity' rows
    }
};
