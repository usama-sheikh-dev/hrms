<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAppointmentTypeCatalog;
use Illuminate\Database\Seeder;

class HrmsEmployeeTypesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (HrmsAppointmentTypeCatalog::definitions() as $row) {
            HrmsEmployeeType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'category' => HrmsAppointmentTypeCatalog::categoryForCode($row['code']),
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

        $this->migrateConsolidatedPps();
        $this->deactivateNonCanonicalTypes();
        $this->purgeRemovedAppointmentTypes(
            HrmsEmployeeType::query()->where('code', 'regular')->value('id'),
        );
    }

    /**
     * Legacy single "pps" row → default 1-year PPS variant.
     */
    private function migrateConsolidatedPps(): void
    {
        $legacyPpsId = HrmsEmployeeType::query()->where('code', 'pps')->value('id');
        $targetId = HrmsEmployeeType::query()->where('code', 'pps_1_year')->value('id');

        if (! $legacyPpsId || ! $targetId) {
            return;
        }

        HrmsEmployee::query()
            ->where('employeeTypeId', $legacyPpsId)
            ->update(['employeeTypeId' => $targetId]);

        HrmsEmployeeType::query()->whereKey($legacyPpsId)->delete();
    }

    private function deactivateNonCanonicalTypes(): void
    {
        $regularId = HrmsEmployeeType::query()->where('code', 'regular')->value('id');

        $nonCanonical = HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsAppointmentTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->pluck('id')
            ->all();

        if ($regularId && $nonCanonical !== []) {
            HrmsEmployee::query()
                ->whereIn('employeeTypeId', $nonCanonical)
                ->update(['employeeTypeId' => $regularId]);
        }

        HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsAppointmentTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->update(['status' => 'inactive']);
    }

    private function purgeRemovedAppointmentTypes(?int $fallbackTypeId): void
    {
        foreach (HrmsEmployeeType::REMOVED_CODES as $code) {
            $typeId = HrmsEmployeeType::query()->where('code', $code)->value('id');

            if (! $typeId) {
                continue;
            }

            if ($fallbackTypeId) {
                HrmsEmployee::query()
                    ->where('employeeTypeId', $typeId)
                    ->update(['employeeTypeId' => $fallbackTypeId]);
            }

            HrmsEmployeeType::query()->whereKey($typeId)->delete();
        }
    }
}
