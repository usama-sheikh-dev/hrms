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

        $this->mergeLegacyContractIntoContract2();
        $this->mergeLegacyPsdpIntoContract2();
        $this->moveShortTermCatalogToContract1();
        $this->mergeLegacySppsCatalogToContract1();
        $this->migrateLegacyPpsTypes();
        $this->deactivateNonCanonicalTypes();
        $this->purgeRemovedEmployeeTypes(
            HrmsEmployeeType::query()->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)->value('id'),
        );
    }

    /**
     * Rename / merge pre-split `contract` rows into Contract 2.
     */
    private function mergeLegacyContractIntoContract2(): void
    {
        $contract2Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2)
            ->value('id');
        $legacyId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY)
            ->value('id');

        if (! $legacyId) {
            return;
        }

        $legacyId = (int) $legacyId;

        if (! $contract2Id) {
            HrmsEmployeeType::query()->whereKey($legacyId)->update([
                'code' => HrmsEmployeeTypeCatalog::CODE_CONTRACT_2,
                'name' => 'Contract 2',
                'category' => HrmsEmployeeTypeCatalog::CATEGORY_CONTRACT,
                'status' => 'active',
            ]);

            return;
        }

        $contract2Id = (int) $contract2Id;
        if ($legacyId === $contract2Id) {
            return;
        }

        $this->retargetEmployees($legacyId, $contract2Id);
        $this->retargetDesignationEmployeeTypes($legacyId, $contract2Id);
        $this->retargetPayScales($legacyId, $contract2Id);
        $this->retargetSanctionedStrengths($legacyId, $contract2Id);

        HrmsEmployeeType::query()->whereKey($legacyId)->delete();
    }

    /**
     * Merge Contract (PSDP) into Contract 2.
     */
    private function mergeLegacyPsdpIntoContract2(): void
    {
        $contract2Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2)
            ->value('id');
        if (! $contract2Id) {
            return;
        }

        $fromId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP)
            ->value('id');
        if (! $fromId || (int) $fromId === (int) $contract2Id) {
            return;
        }

        $this->retargetEmployees((int) $fromId, (int) $contract2Id, clearContractScheme: true);
        $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $contract2Id);
        $this->retargetPayScales((int) $fromId, (int) $contract2Id);
        $this->retargetSanctionedStrengths((int) $fromId, (int) $contract2Id);

        HrmsEmployeeType::query()->whereKey($fromId)->delete();
    }

    /**
     * Move Short Term designation / pay-scale / sanctioned-strength catalog to Contract 1.
     * Short Term employees stay on Short Term.
     */
    private function moveShortTermCatalogToContract1(): void
    {
        $shortTermId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)
            ->value('id');
        $contract1Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_1)
            ->value('id');

        if (! $shortTermId || ! $contract1Id || (int) $shortTermId === (int) $contract1Id) {
            return;
        }

        $this->retargetDesignationEmployeeTypes((int) $shortTermId, (int) $contract1Id);
        $this->retargetPayScales((int) $shortTermId, (int) $contract1Id);
        $this->retargetSanctionedStrengths((int) $shortTermId, (int) $contract1Id);
    }

    /**
     * Legacy contract_spps / spps: catalog → Contract 1; employees → Short Term.
     */
    private function mergeLegacySppsCatalogToContract1(): void
    {
        $contract1Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_1)
            ->value('id');
        $shortTermId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)
            ->value('id');

        if (! $contract1Id) {
            return;
        }

        foreach ([HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS, 'spps'] as $legacyCode) {
            $fromId = HrmsEmployeeType::query()->where('code', $legacyCode)->value('id');
            if (! $fromId || (int) $fromId === (int) $contract1Id) {
                continue;
            }

            $fromId = (int) $fromId;
            $employeeTargetId = $shortTermId ? (int) $shortTermId : (int) $contract1Id;

            $this->retargetEmployees($fromId, $employeeTargetId, clearContractScheme: true);
            $this->retargetDesignationEmployeeTypes($fromId, (int) $contract1Id);
            $this->retargetPayScales($fromId, (int) $contract1Id);
            $this->retargetSanctionedStrengths($fromId, (int) $contract1Id);

            HrmsEmployeeType::query()->whereKey($fromId)->delete();
        }
    }

    /**
     * Map old PPS duration rows → Contract 2.
     */
    private function migrateLegacyPpsTypes(): void
    {
        $contract2Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2)
            ->value('id');

        if (! $contract2Id) {
            return;
        }

        foreach (['pps', 'pps_6_months', 'pps_1_year', 'pps_5_years'] as $code) {
            $fromId = HrmsEmployeeType::query()->where('code', $code)->value('id');
            if (! $fromId) {
                continue;
            }

            $this->retargetEmployees((int) $fromId, (int) $contract2Id, clearContractScheme: true);
            $this->retargetDesignationEmployeeTypes((int) $fromId, (int) $contract2Id);
            $this->retargetPayScales((int) $fromId, (int) $contract2Id);
            $this->retargetSanctionedStrengths((int) $fromId, (int) $contract2Id);
            HrmsEmployeeType::query()->whereKey($fromId)->delete();
        }
    }

    private function retargetEmployees(int $fromTypeId, int $toTypeId, bool $clearContractScheme = false): void
    {
        $payload = ['employeeTypeId' => $toTypeId];
        if ($clearContractScheme && Schema::hasColumn('hrms_employees', 'contractScheme')) {
            $payload['contractScheme'] = null;
        }

        HrmsEmployee::query()
            ->where('employeeTypeId', $fromTypeId)
            ->update($payload);
    }

    private function retargetPayScales(int $fromTypeId, int $toTypeId): void
    {
        if (! Schema::hasTable('hrms_pay_scales') || ! Schema::hasColumn('hrms_pay_scales', 'employeeTypeId')) {
            return;
        }

        $rows = DB::table('hrms_pay_scales')
            ->where('employeeTypeId', $fromTypeId)
            ->get(['id', 'name']);

        foreach ($rows as $row) {
            $exists = DB::table('hrms_pay_scales')
                ->where('employeeTypeId', $toTypeId)
                ->where('name', $row->name)
                ->exists();

            if ($exists) {
                DB::table('hrms_pay_scales')->where('id', $row->id)->delete();
            } else {
                DB::table('hrms_pay_scales')
                    ->where('id', $row->id)
                    ->update(['employeeTypeId' => $toTypeId]);
            }
        }
    }

    private function retargetSanctionedStrengths(int $fromTypeId, int $toTypeId): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')
            || ! Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
            return;
        }

        DB::table('hrms_sanctioned_strengths')
            ->where('employeeTypeId', $fromTypeId)
            ->update(['employeeTypeId' => $toTypeId]);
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
        $contract1Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_1)
            ->value('id');
        $contract2Id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2)
            ->value('id');
        $shortTermId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)
            ->value('id');

        foreach (HrmsEmployeeType::REMOVED_CODES as $code) {
            $typeId = HrmsEmployeeType::query()->where('code', $code)->value('id');

            if (! $typeId) {
                continue;
            }

            $targetId = $fallbackTypeId;
            if ($code === 'contract_psdp' && $contract2Id) {
                $targetId = (int) $contract2Id;
            } elseif (in_array($code, ['contract_spps', 'spps'], true)) {
                $targetId = $shortTermId ? (int) $shortTermId : ($contract1Id ? (int) $contract1Id : $fallbackTypeId);
            } elseif (in_array($code, ['pps', 'pps_6_months', 'pps_1_year', 'pps_5_years'], true) && $contract2Id) {
                $targetId = (int) $contract2Id;
            }

            if ($targetId) {
                $catalogTarget = $targetId;
                if (in_array($code, ['contract_spps', 'spps'], true) && $contract1Id) {
                    $catalogTarget = (int) $contract1Id;
                    $this->retargetEmployees((int) $typeId, $shortTermId ? (int) $shortTermId : (int) $contract1Id, clearContractScheme: true);
                    $this->retargetDesignationEmployeeTypes((int) $typeId, $catalogTarget);
                    $this->retargetPayScales((int) $typeId, $catalogTarget);
                    $this->retargetSanctionedStrengths((int) $typeId, $catalogTarget);
                } else {
                    $this->retargetEmployees((int) $typeId, (int) $targetId, clearContractScheme: true);
                    $this->retargetDesignationEmployeeTypes((int) $typeId, (int) $targetId);
                    $this->retargetPayScales((int) $typeId, (int) $targetId);
                    $this->retargetSanctionedStrengths((int) $typeId, (int) $targetId);
                }
            }

            HrmsEmployeeType::query()->whereKey($typeId)->delete();
        }
    }
}
