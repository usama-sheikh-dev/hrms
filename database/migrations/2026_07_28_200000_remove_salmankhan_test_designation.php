<?php

declare(strict_types=1);

/**
 * Remove leftover test designation "SalmanKhan" from hrms_designations.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        $ids = DB::table('hrms_designations')
            ->whereRaw('LOWER(name) = ?', ['salmankhan'])
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        if (Schema::hasTable('hrms_designation_employee_types')) {
            DB::table('hrms_designation_employee_types')
                ->whereIn('designationId', $ids)
                ->delete();
        }

        DB::table('hrms_designations')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Irreversible cleanup of test data.
    }
};

