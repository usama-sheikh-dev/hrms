<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_deputation_in')) {
            return;
        }

        if (
            Schema::hasColumn('hrms_employee_deputation_in', 'initialDeputationPeriodYears')
            && ! Schema::hasColumn('hrms_employee_deputation_in', 'initialDeputationPeriodMonths')
        ) {
            // Legacy values were stored as years (typically 1–5). Convert before rename.
            DB::table('hrms_employee_deputation_in')
                ->whereNotNull('initialDeputationPeriodYears')
                ->where('initialDeputationPeriodYears', '>', 0)
                ->where('initialDeputationPeriodYears', '<=', 10)
                ->update([
                    'initialDeputationPeriodYears' => DB::raw('initialDeputationPeriodYears * 12'),
                ]);

            DB::statement(
                'ALTER TABLE `hrms_employee_deputation_in`
                 CHANGE `initialDeputationPeriodYears` `initialDeputationPeriodMonths` INT UNSIGNED NULL'
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_deputation_in')) {
            return;
        }

        if (
            Schema::hasColumn('hrms_employee_deputation_in', 'initialDeputationPeriodMonths')
            && ! Schema::hasColumn('hrms_employee_deputation_in', 'initialDeputationPeriodYears')
        ) {
            DB::table('hrms_employee_deputation_in')
                ->whereNotNull('initialDeputationPeriodMonths')
                ->where('initialDeputationPeriodMonths', '>', 0)
                ->update([
                    'initialDeputationPeriodMonths' => DB::raw(
                        'GREATEST(1, ROUND(initialDeputationPeriodMonths / 12))'
                    ),
                ]);

            DB::statement(
                'ALTER TABLE `hrms_employee_deputation_in`
                 CHANGE `initialDeputationPeriodMonths` `initialDeputationPeriodYears` INT UNSIGNED NULL'
            );
        }
    }
};
