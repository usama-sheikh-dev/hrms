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

        $this->mergeLegacyContractTypesIntoContract();
        $this->migrateLegacyPpsAndSppsTypes();
        $this->deactivateNonCanonicalTypes();
        $this->purgeRemovedEmployeeTypes(
            HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)->value('id'),
        );
    }

    /**
     * Merge Contract (PSDP) / Contract (SPPS) into the single Contract type.
     */
    private function mergeLegacyContractTypesIntoContract(): void
    {
        $contractId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT)->value('id');
        if (! $contractId) {
            return;
        }

        $contractId = (int) $contractId;
        $hasScheme = Schema::hasColumn('hrms_employees', 'contractScheme');

        foreach ([HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP, HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS] as $legacyCode) {
            $fromId = HrmsEmployeeType::query()->where('code', $legacyCode)->value('id');
            if (! $fromId) {
                continue;
            }

            $fromId = (int) $fromId;
            if ($fromId === $contractId) {
                continue;
            }

            $employeeUpdate = ['employeeTypeId' => $contractId];
            if ($hasScheme) {
                // Scheme no longer drives employment type; clear for consistency.
                $employeeUpdate['contractScheme'] = null;
            }

            HrmsEmployee::query()
                ->where('employeeTypeId', $fromId)
                ->update($employeeUpdate);

            $this->retargetDesignationEmployeeTypes($fromId, $contractId);

            // Retarget pay scales belonging to the legacy type onto Contract where needed.
            if (Schema::hasTable('hrms_pay_scales') && Schema::hasColumn('hrms_pay_scales', 'employeeTypeId')) {
                DB::table('hrms_pay_scales')
                    ->where('employeeTypeId', $fromId)
                    ->update(['employeeTypeId' => $contractId]);
            }

            HrmsEmployeeType::query()->whereKey($fromId)->delete();
        }
    }

    /**
     * Map old PPS duration rows → Contract; standalone SPPS → Short Term
     * (SPPS designation catalog now belongs to Short Term).
     */
    private function migrateLegacyPpsAndSppsTypes(): void
    {
        $contractId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT)->value('id');
        $shortTermId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)->value('id');

        if ($contractId) {
            foreach (['pps', 'pps_6_months', 'pps_1_year', 'pps_5_years'] as $code) {
                $fromId = HrmsEmployeeType::query()->where('code', $code)->value('id');
                if (! $fromId) {
                    continue;
                }
                HrmsEmployee::query()->where('employeeTypeId', $fromId)->update([
                    'employeeTypeId' => $contractId,
                    ...(Schema::hasColumn('hrms_employees', 'contractScheme') ? ['contractScheme' => null] : []),
                ]);
                $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $contractId);
                HrmsEmployeeType::query()->whereKey($fromId)->delete();
            }
        }

        if ($shortTermId) {
            $fromId = HrmsEmployeeType::query()->where('code', 'spps')->value('id');
            if ($fromId) {
                HrmsEmployee::query()->where('employeeTypeId', $fromId)->update([
                    'employeeTypeId' => $shortTermId,
                    ...(Schema::hasColumn('hrms_employees', 'contractScheme') ? ['contractScheme' => null] : []),
                ]);
                $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $shortTermId);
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
            $typeId = HrmsEmployeeType::query()->where('code', $code)->value('id');

            if (! $typeId) {
                continue;
            }

            // Prefer Contract as fallback for legacy contract_* rows.
            $targetId = $fallbackTypeId;
            if (in_array($code, ['contract_psdp', 'contract_spps'], true)) {
                $contractId = HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT)->value('id');
                if ($contractId) {
                    $targetId = (int) $contractId;
                }
            }

            if ($targetId) {
                HrmsEmployee::query()
                    ->where('employeeTypeId', $typeId)
                    ->update(['employeeTypeId' => $targetId]);
                $this->retargetDesignationEmployeeTypes((int) $typeId, (int) $targetId);
            }

            HrmsEmployeeType::query()->whereKey($typeId)->delete();
        }
    }
}
