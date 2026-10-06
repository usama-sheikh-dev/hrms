<?php

declare(strict_types=1);

use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsEmployeeTypeTerms;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split Contract into Contract 1 / Contract 2:
 * - Rename code `contract` → `contract_2` (Contract 2)
 * - Ensure `contract_1` exists (Contract 1)
 * - Move Short Term designation / pay-scale / sanctioned-strength catalog to Contract 1
 * - Leave Short Term employees on Short Term
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $now = now();

        $this->ensureContract1($now);
        $this->renameOrMergeLegacyContract($now);
        $this->syncCanonicalTypeMetadata($now);
        $this->moveShortTermCatalogToContract1();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $contract1Id = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_1);
        $contract2Id = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_2);
        $shortTermId = $this->typeId(HrmsEmployeeTypeCatalog::CODE_SHORT_TERM);
        $legacyId = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY);

        // Best-effort reverse: Contract 2 → contract; Contract 1 catalog → Short Term.
        if ($contract2Id && ! $legacyId) {
            DB::table('hrms_employee_types')->where('id', $contract2Id)->update([
                'code' => HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY,
                'name' => 'Contract',
                'updatedAt' => now(),
            ]);
            $contract2Id = null;
            $legacyId = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY);
        }

        if ($contract1Id && $shortTermId) {
            $this->retargetDesignationEmployeeTypes($contract1Id, $shortTermId);
            $this->retargetPayScales($contract1Id, $shortTermId);
            $this->retargetSanctionedStrengths($contract1Id, $shortTermId);
        }
    }

    private function ensureContract1($now): void
    {
        if ($this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_1)) {
            return;
        }

        $def = collect(HrmsEmployeeTypeCatalog::definitions())
            ->firstWhere('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_1);

        DB::table('hrms_employee_types')->insert([
            'code' => HrmsEmployeeTypeCatalog::CODE_CONTRACT_1,
            'name' => (string) ($def['name'] ?? 'Contract (SPPS)'),
            'category' => HrmsEmployeeTypeCatalog::CATEGORY_CONTRACT,
            'sortOrder' => (int) ($def['sortOrder'] ?? 5),
            'status' => 'active',
            'calculationBasis' => $def['calculationBasis'] ?? HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION,
            'retirementAgeYears' => $def['retirementAgeYears'] ?? null,
            'durationDays' => $def['durationDays'] ?? null,
            'durationMonths' => $def['durationMonths'] ?? null,
            'durationYears' => $def['durationYears'] ?? 1,
            'maxExtensionYears' => $def['maxExtensionYears'] ?? null,
            'isExtendable' => (int) ($def['isExtendable'] ?? true),
            'durationLabel' => $def['durationLabel'] ?? 'Project term (extendable)',
            'employeeTypeNotes' => $def['employeeTypeNotes'] ?? null,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
    }

    private function renameOrMergeLegacyContract($now): void
    {
        $legacyId = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY);
        $contract2Id = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_2);

        if (! $legacyId && $contract2Id) {
            return;
        }

        if ($legacyId && ! $contract2Id) {
            $def = collect(HrmsEmployeeTypeCatalog::definitions())
                ->firstWhere('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2);

            DB::table('hrms_employee_types')->where('id', $legacyId)->update([
                'code' => HrmsEmployeeTypeCatalog::CODE_CONTRACT_2,
                'name' => (string) ($def['name'] ?? 'Contract (PSDP)'),
                'category' => HrmsEmployeeTypeCatalog::CATEGORY_CONTRACT,
                'sortOrder' => (int) ($def['sortOrder'] ?? 6),
                'calculationBasis' => $def['calculationBasis'] ?? HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION,
                'durationYears' => $def['durationYears'] ?? 1,
                'isExtendable' => (int) ($def['isExtendable'] ?? true),
                'durationLabel' => $def['durationLabel'] ?? 'Project term (extendable)',
                'employeeTypeNotes' => $def['employeeTypeNotes'] ?? null,
                'status' => 'active',
                'updatedAt' => $now,
            ]);

            return;
        }

        if ($legacyId && $contract2Id && $legacyId !== $contract2Id) {
            $this->retargetEmployees($legacyId, $contract2Id);
            $this->retargetDesignationEmployeeTypes($legacyId, $contract2Id);
            $this->retargetPayScales($legacyId, $contract2Id);
            $this->retargetSanctionedStrengths($legacyId, $contract2Id);
            DB::table('hrms_employee_types')->where('id', $legacyId)->delete();
        }

        if (! $contract2Id && ! $legacyId) {
            $def = collect(HrmsEmployeeTypeCatalog::definitions())
                ->firstWhere('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT_2);

            DB::table('hrms_employee_types')->insert([
                'code' => HrmsEmployeeTypeCatalog::CODE_CONTRACT_2,
                'name' => (string) ($def['name'] ?? 'Contract (PSDP)'),
                'category' => HrmsEmployeeTypeCatalog::CATEGORY_CONTRACT,
                'sortOrder' => (int) ($def['sortOrder'] ?? 6),
                'status' => 'active',
                'calculationBasis' => $def['calculationBasis'] ?? HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION,
                'retirementAgeYears' => null,
                'durationDays' => null,
                'durationMonths' => null,
                'durationYears' => $def['durationYears'] ?? 1,
                'maxExtensionYears' => null,
                'isExtendable' => (int) ($def['isExtendable'] ?? true),
                'durationLabel' => $def['durationLabel'] ?? 'Project term (extendable)',
                'employeeTypeNotes' => $def['employeeTypeNotes'] ?? null,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }
    }

    private function syncCanonicalTypeMetadata($now): void
    {
        foreach (HrmsEmployeeTypeCatalog::definitions() as $row) {
            $id = $this->typeId((string) $row['code']);
            if (! $id) {
                continue;
            }

            DB::table('hrms_employee_types')->where('id', $id)->update([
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
                'isExtendable' => (int) ($row['isExtendable'] ?? false),
                'durationLabel' => $row['durationLabel'] ?? null,
                'employeeTypeNotes' => $row['employeeTypeNotes'] ?? null,
                'updatedAt' => $now,
            ]);
        }
    }

    private function moveShortTermCatalogToContract1(): void
    {
        $shortTermId = $this->typeId(HrmsEmployeeTypeCatalog::CODE_SHORT_TERM);
        $contract1Id = $this->typeId(HrmsEmployeeTypeCatalog::CODE_CONTRACT_1);

        if (! $shortTermId || ! $contract1Id || $shortTermId === $contract1Id) {
            return;
        }

        $this->retargetDesignationEmployeeTypes($shortTermId, $contract1Id);
        $this->retargetPayScales($shortTermId, $contract1Id);
        $this->retargetSanctionedStrengths($shortTermId, $contract1Id);
    }

    private function typeId(string $code): ?int
    {
        $id = DB::table('hrms_employee_types')->where('code', $code)->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function retargetEmployees(int $fromTypeId, int $toTypeId): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        DB::table('hrms_employees')
            ->where('employeeTypeId', $fromTypeId)
            ->update(['employeeTypeId' => $toTypeId]);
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
        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
            DB::table('hrms_designations')
                ->where('employeeTypeId', $fromTypeId)
                ->update(['employeeTypeId' => $toTypeId]);
        }

        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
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
};
