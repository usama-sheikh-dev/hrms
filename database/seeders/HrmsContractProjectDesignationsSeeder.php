<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\HrmsEmployeeTypeCatalog;
use Database\Seeders\Concerns\SeedsHrmsDesignationCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds Contract designations scoped by project (PPS).
 * Requires HrmsProjectsSeeder + HrmsEmployeeTypesSeeder first.
 *
 * Data: database/seeders/data/hrms_contract_project_designations.php
 */
class HrmsContractProjectDesignationsSeeder extends Seeder
{
    use SeedsHrmsDesignationCatalog;

    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_project_designations.php');
        $bundles = $this->loadDesignationCatalog($path);
        if ($bundles === []) {
            $this->command?->warn('Contract project designations data file missing or empty.');

            return;
        }

        $typeId = $this->employeeTypeIdByCode(HrmsEmployeeTypeCatalog::CODE_CONTRACT);
        if ($typeId === null) {
            $this->command?->warn('Contract employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $designationIds = [];

        DB::transaction(function () use ($bundles, $typeId, &$designationIds): void {
            foreach ($bundles as $bundle) {
                if (! is_array($bundle)) {
                    continue;
                }

                $projectName = trim((string) ($bundle['projectName'] ?? ''));
                if ($projectName === '') {
                    continue;
                }

                $project = $this->resolveOrCreateProjectByName($projectName);
                if (! $project) {
                    $this->command?->warn("Project [{$projectName}] missing; run HrmsProjectsSeeder first.");

                    continue;
                }

                $activeNames = [];
                $projectId = (int) $project->id;

                foreach ($bundle['designations'] ?? [] as $row) {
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
                        'projectId' => $projectId,
                    ]);
                }

                $this->deactivateMissingCatalogDesignations($typeId, $projectId, $activeNames);
            }

            $this->replaceDesignationTypePivots($typeId, $designationIds);
        });

        $this->command?->info(sprintf(
            'Contract project designations: %d posts linked to Contract.',
            count(array_unique($designationIds)),
        ));
    }
}
