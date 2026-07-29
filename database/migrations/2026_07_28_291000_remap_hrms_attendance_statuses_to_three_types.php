<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Map legacy attendance status labels onto Present / Absent / Late.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_attendance') || ! Schema::hasColumn('hrms_attendance', 'status')) {
            return;
        }

        DB::table('hrms_attendance')
            ->whereRaw("LOWER(TRIM(status)) IN ('late', 'too late')")
            ->update(['status' => 'Late']);

        DB::table('hrms_attendance')
            ->whereRaw("LOWER(TRIM(status)) = 'absent'")
            ->update(['status' => 'Absent']);

        DB::table('hrms_attendance')
            ->whereRaw("LOWER(TRIM(status)) = 'present'")
            ->update(['status' => 'Present']);

        // Former "on duty / leave / tour / other" rows count as Present under the new 3-status model.
        DB::table('hrms_attendance')
            ->whereNotNull('status')
            ->where('status', '!=', '')
            ->whereRaw("LOWER(TRIM(status)) NOT IN ('present', 'absent', 'late')")
            ->update(['status' => 'Present']);
    }

    public function down(): void
    {
        // Irreversible data remap.
    }
};
