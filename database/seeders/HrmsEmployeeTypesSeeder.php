<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsEmployeeTypesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (HrmsEmployeeTypeCatalog::definitions() as $row) {
            HrmsEmployeeType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'category' => HrmsEmployeeTypeCatalog::categoryForCode($row['code']),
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
                    'employeeTypeNotes' => $row['employeeTypeNotes'] ?? null,
                ],
            );
        }

        $this->migrateLegacyContractType();
        $this->migrateLegacyPpsAndSppsTypes();
        $this->deactivateNonCanonicalTypes();
        $this->purgeRemovedEmployeeTypes(
            HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)->value('id'),
        );
    }

    /**
     * Split legacy single "contract" type into Contract (PSDP) / Contract (SPPS).
     */
    private function migrateLegacyContractType(): void
    {
        $legacyId = HrmsEmployeeType::query()->where('code', 'contract')->value('id');
        $psdpId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP)->value('id');
        $sppsId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS)->value('id');

        if (! $legacyId || ! $psdpId || ! $sppsId) {
            return;
        }

        $hasScheme = Schema::hasColumn('hrms_employees', 'contractScheme');

        if ($hasScheme) {
            HrmsEmployee::query()
                ->where('employeeTypeId', $legacyId)
                ->where('contractScheme', 'spps')
                ->update([
                    'employeeTypeId' => $sppsId,
                    'contractScheme' => 'spps',
                ]);

            HrmsEmployee::query()
                ->where('employeeTypeId', $legacyId)
                ->update([
                    'employeeTypeId' => $psdpId,
                    'contractScheme' => 'psdp',
                ]);
        } else {
            HrmsEmployee::query()
                ->where('employeeTypeId', $legacyId)
                ->update(['employeeTypeId' => $psdpId]);
        }

        $this->retargetDesignationEmployeeTypes((int) $legacyId, (int) $psdpId);
        HrmsEmployeeType::query()->whereKey($legacyId)->delete();
    }

    /**
     * Map old PPS duration rows → Contract (PSDP); standalone SPPS → Contract (SPPS).
     */
    private function migrateLegacyPpsAndSppsTypes(): void
    {
        $psdpId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP)->value('id');
        $sppsId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS)->value('id');

        if ($psdpId) {
            foreach (['pps', 'pps_6_months', 'pps_1_year', 'pps_5_years'] as $code) {
                $fromId = HrmsEmployeeType::query()->where('code', $code)->value('id');
                if (! $fromId) {
                    continue;
                }
                HrmsEmployee::query()->where('employeeTypeId', $fromId)->update([
                    'employeeTypeId' => $psdpId,
                    ...(Schema::hasColumn('hrms_employees', 'contractScheme') ? ['contractScheme' => 'psdp'] : []),
                ]);
                $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $psdpId);
                HrmsEmployeeType::query()->whereKey($fromId)->delete();
            }
        }

        if ($sppsId) {
            $fromId = HrmsEmployeeType::query()->where('code', 'spps')->value('id');
            if ($fromId) {
                HrmsEmployee::query()->where('employeeTypeId', $fromId)->update([
                    'employeeTypeId' => $sppsId,
                    ...(Schema::hasColumn('hrms_employees', 'contractScheme') ? ['contractScheme' => 'spps'] : []),
                ]);
                $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $sppsId);
                HrmsEmployeeType::query()->whereKey($fromId)->delete();
            }
        }
    }

    private function retargetDesignationEmployeeTypes(int $fromTypeId, int $toTypeId): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        if (Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
            DB::table('hrms_designations')
                ->where('employeeTypeId', $fromTypeId)
                ->update(['employeeTypeId' => $toTypeId]);
        }

        $designationIds = DB::table('hrms_designation_employee_types')
            ->where('employeeTypeId', $fromTypeId)
            ->pluck('designationId');

        foreach ($designationIds as $designationId) {
            $exists = DB::table('hrms_designation_employee_types')
                ->where('designationId', $designationId)
                ->where('employeeTypeId', $toTypeId)
                ->exists();

            if ($exists) {
                DB::table('hrms_designation_employee_types')
                    ->where('designationId', $designationId)
                    ->where('employeeTypeId', $fromTypeId)
                    ->delete();
            } else {
                DB::table('hrms_designation_employee_types')
                    ->where('designationId', $designationId)
                    ->where('employeeTypeId', $fromTypeId)
                    ->update(['employeeTypeId' => $toTypeId]);
            }
        }
    }

    private function deactivateNonCanonicalTypes(): void
    {
        $regularId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)->value('id');

        $nonCanonical = HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsEmployeeTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->pluck('id')
            ->all();

        if ($regularId && $nonCanonical !== []) {
            HrmsEmployee::query()
                ->whereIn('employeeTypeId', $nonCanonical)
                ->update(['employeeTypeId' => $regularId]);
        }

        HrmsEmployeeType::query()
            ->whereNotIn('code', HrmsEmployeeTypeCatalog::CANONICAL_CODES)
            ->whereNotIn('code', HrmsEmployeeType::REMOVED_CODES)
            ->update(['status' => 'inactive']);
    }

    private function purgeRemovedEmployeeTypes(?int $fallbackTypeId): void
    {
        foreach (HrmsEmployeeType::REMOVED_CODES as $code) {
            if (in_array($code, ['contract', 'pps', 'pps_6_months', 'pps_1_year', 'pps_5_years', 'spps'], true)) {
                // Already migrated/deleted above when present.
            }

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
