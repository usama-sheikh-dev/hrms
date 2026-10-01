<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\HrmsEmployeeTypeCatalog;
use Database\Seeders\Concerns\SeedsHrmsDesignationCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds Short Term designations (SPPS-style grades, no project).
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
            $this->command?->warn('Short Term designations data file missing or empty.');

            return;
        }

        $typeId = $this->employeeTypeIdByCode(HrmsEmployeeTypeCatalog::CODE_SHORT_TERM);
        if ($typeId === null) {
            $this->command?->warn('Short Term employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $designationIds = [];
        $activeNames = [];

        DB::transaction(function () use ($rows, $typeId, &$designationIds, &$activeNames): void {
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
        });

        $this->command?->info(sprintf(
            'Short Term designations: %d posts linked.',
            count(array_unique($designationIds)),
        ));
    }
}
