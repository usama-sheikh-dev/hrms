<?php

use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsEmployeeTypeTerms;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $now = now();

        // Ensure dedicated Contract type exists for Employment Detail dropdown.
        $exists = DB::table('hrms_employee_types')->where('code', 'contract')->exists();
        if (! $exists) {
            $maxSort = (int) (DB::table('hrms_employee_types')->max('sortOrder') ?? 0);

            DB::table('hrms_employee_types')->insert([
                'code' => 'contract',
                'name' => 'Contract',
                'category' => HrmsEmployeeTypeCatalog::CATEGORY_CONTRACT,
                'sortOrder' => $maxSort + 1,
                'status' => 'active',
                'calculationBasis' => HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION,
                'retirementAgeYears' => null,
                'durationDays' => null,
                'durationMonths' => null,
                'durationYears' => 1,
                'maxExtensionYears' => null,
                'isExtendable' => 1,
                'durationLabel' => '1 year (extendable)',
                'employeeTypeNotes' => 'Contract appointment — duration from joining date.',
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        } else {
            DB::table('hrms_employee_types')
                ->where('code', 'contract')
                ->update([
                    'name' => 'Contract',
                    'status' => 'active',
                    'updatedAt' => $now,
                ]);
        }

        // Keep the five Employment Detail types active.
        DB::table('hrms_employee_types')
            ->whereIn('code', HrmsEmployeeType::EMPLOYMENT_DETAIL_CODES)
            ->update([
                'status' => 'active',
                'updatedAt' => $now,
            ]);
    }

    public function down(): void
    {
        // Keep Contract type; do not drop data that may be referenced.
    }
};
