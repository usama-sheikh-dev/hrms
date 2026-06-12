<?php

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAppointmentTypeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        foreach (HrmsAppointmentTypeCatalog::definitions() as $row) {
            HrmsEmployeeType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                    'calculationBasis' => $row['calculationBasis'],
                    'retirementAgeYears' => $row['retirementAgeYears'] ?? null,
                    'durationDays' => $row['durationDays'] ?? null,
                    'durationMonths' => $row['durationMonths'] ?? null,
                    'durationYears' => $row['durationYears'] ?? null,
                    'maxExtensionYears' => $row['maxExtensionYears'] ?? null,
                    'isExtendable' => $row['isExtendable'] ?? false,
                    'durationLabel' => $row['durationLabel'] ?? null,
                    'appointmentNotes' => $row['appointmentNotes'] ?? null,
                ],
            );
        }

        $legacyPpsId = HrmsEmployeeType::query()->where('code', 'pps')->value('id');
        $targetId = HrmsEmployeeType::query()->where('code', 'pps_1_year')->value('id');

        if ($legacyPpsId && $targetId && Schema::hasTable('hrms_employees')) {
            HrmsEmployee::query()
                ->where('employeeTypeId', $legacyPpsId)
                ->update(['employeeTypeId' => $targetId]);

            HrmsEmployeeType::query()->whereKey($legacyPpsId)->delete();
        }

        $regularId = HrmsEmployeeType::query()->where('code', 'regular')->value('id');
        $nonCanonicalIds = HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsAppointmentTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->pluck('id')
            ->all();

        if ($regularId && $nonCanonicalIds !== [] && Schema::hasTable('hrms_employees')) {
            HrmsEmployee::query()
                ->whereIn('employeeTypeId', $nonCanonicalIds)
                ->update(['employeeTypeId' => $regularId]);
        }

        HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsAppointmentTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->update(['status' => 'inactive']);
    }

    public function down(): void
    {
        // Official catalog is not reverted.
    }
};
