<?php

use App\Models\HrmsEmployeeType;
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

        $keepCodes = HrmsEmployeeType::EMPLOYMENT_DETAIL_CODES;

        $keepIds = DB::table('hrms_employee_types')
            ->whereIn('code', $keepCodes)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($keepIds === []) {
            return;
        }

        $fallbackId = (int) (DB::table('hrms_employee_types')
            ->where('code', 'regular')
            ->value('id') ?? $keepIds[0]);

        $removeIds = DB::table('hrms_employee_types')
            ->whereNotIn('code', $keepCodes)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($removeIds === []) {
            return;
        }

        // Remap references so FK deletes are safe.
        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'employeeTypeId')) {
            DB::table('hrms_employees')
                ->whereIn('employeeTypeId', $removeIds)
                ->update(['employeeTypeId' => $fallbackId]);
        }

        if (Schema::hasTable('hrms_employee_appointment_periods')
            && Schema::hasColumn('hrms_employee_appointment_periods', 'employeeTypeId')) {
            DB::table('hrms_employee_appointment_periods')
                ->whereIn('employeeTypeId', $removeIds)
                ->update(['employeeTypeId' => $fallbackId]);
        }

        DB::table('hrms_employee_types')
            ->whereIn('id', $removeIds)
            ->delete();
    }

    public function down(): void
    {
        // Irreversible cleanup of non-Employment-Detail types.
    }
};
