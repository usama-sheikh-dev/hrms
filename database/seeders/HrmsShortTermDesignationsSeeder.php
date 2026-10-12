<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\HrmsEmployeeTypeCatalog;
use Database\Seeders\Concerns\SeedsHrmsDesignationCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds former Short Term (SPPS) designations onto Contract 1 (projectId null catalog).
 * Short Term employment type remains, but its designation catalog is empty.
 *
 * Data: database/seeders/data/hrms_short_term_designations.php
 */
class HrmsShortTermDesignationsSeeder extends Seeder
{
    use SeedsHrmsDesignationCatalog;

    public function run(): void
    {
        $path = database_path('seeders/data/hrms_short_term_designations.php');
        $rows = $this->loadDesignationCatalog($path);
        if ($rows === []) {
            $this->command?->warn('Contract 1 (ex-Short Term) designations data file missing or empty.');

            return;
        }

        $typeId = $this->employeeTypeIdByCode(HrmsEmployeeTypeCatalog::CODE_CONTRACT_1);
        if ($typeId === null) {
            $this->command?->warn('Contract 1 employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        // Ensure Short Term no longer owns designation pivots after the split.
        $shortTermId = $this->employeeTypeIdByCode(HrmsEmployeeTypeCatalog::CODE_SHORT_TERM);

        $designationIds = [];
        $activeNames = [];

        DB::transaction(function () use ($rows, $typeId, $shortTermId, &$designationIds, &$activeNames): void {
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $activeNames[mb_strtolower($name)] = true;
                $designationIds[] = $this->upsertCatalogDesignation([
                    'name' => $name,
                    'payScale' => (string) ($row['payScale'] ?? ''),
                    'employeeTypeId' => $typeId,
                    'projectId' => null,
                ]);
            }

            $this->deactivateMissingCatalogDesignations($typeId, null, $activeNames);
            $this->replaceDesignationTypePivots($typeId, $designationIds);

            if ($shortTermId !== null && $shortTermId !== $typeId) {
                DB::table('hrms_designation_employee_types')
                    ->where('employeeTypeId', $shortTermId)
                    ->delete();

                if (\Illuminate\Support\Facades\Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
                    DB::table('hrms_designations')
                        ->where('employeeTypeId', $shortTermId)
                        ->update(['employeeTypeId' => $typeId]);
                }
            }
        });

        $this->command?->info(sprintf(
            'Contract 1 (ex-Short Term) designations: %d posts linked.',
            count(array_unique($designationIds)),
        ));
    }
}
