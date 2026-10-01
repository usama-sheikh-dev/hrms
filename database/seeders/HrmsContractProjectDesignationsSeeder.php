<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds Contract designations scoped by project (PPS).
 * Requires HrmsProjectsSeeder + HrmsEmployeeTypesSeeder first.
 *
 * Data: database/seeders/data/hrms_contract_project_designations.php
 */
class HrmsContractProjectDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_project_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('Contract project designations data file missing.');

            return;
        }

        /** @var list<array{projectName: string, designations: list<array{sortOrder: int, name: string, payScale: string}>}> $bundles */
        $bundles = require $path;

        $contractTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_CONTRACT)
            ->value('id');

        if (! $contractTypeId) {
            $this->command?->warn('Contract employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $contractTypeId = (int) $contractTypeId;
        $designationIds = [];

        DB::transaction(function () use ($bundles, $contractTypeId, &$designationIds): void {
            foreach ($bundles as $bundle) {
                $projectName = trim((string) ($bundle['projectName'] ?? ''));
                if ($projectName === '') {
                    continue;
                }

                $project = $this->resolveProjectByName($projectName);
                if (! $project) {
                    $this->command?->warn("Project [{$projectName}] missing; run HrmsProjectsSeeder first.");

                    continue;
                }

                $activeNames = [];

                foreach ($bundle['designations'] ?? [] as $row) {
                    $name = trim((string) ($row['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }

                    $activeNames[mb_strtolower($name)] = true;
                    $payScaleGrade = HrmsPayScaleGrades::normalize(trim((string) ($row['payScale'] ?? '')));
                    $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($contractTypeId, $payScaleGrade);

                    $designation = HrmsDesignation::query()
                        ->where('projectId', (int) $project->id)
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                        ->orderBy('id')
                        ->first();

                    $payload = [
                        'name' => $name,
                        'projectId' => (int) $project->id,
                        'payScaleId' => $payScaleId,
                        'payScaleGrade' => $payScaleGrade,
                        'allowsTimeScale' => false,
                        'status' => 'active',
                        'employeeTypeId' => $contractTypeId,
                    ];

                    if ($designation) {
                        $designation->fill($payload)->save();
                    } else {
                        $designation = HrmsDesignation::query()->create($payload);
                    }

                    $designationIds[] = (int) $designation->getKey();
                }

                HrmsDesignation::query()
                    ->where('projectId', (int) $project->id)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->each(function (HrmsDesignation $designation) use ($activeNames): void {
                        $key = mb_strtolower(trim((string) $designation->name));
                        if ($key === '' || isset($activeNames[$key])) {
                            return;
                        }

                        $designation->status = 'inactive';
                        $designation->save();
                    });
            }

            $this->syncPivots($contractTypeId, $designationIds);
        });

        $this->command?->info(sprintf(
            'Contract project designations: %d posts linked to Contract.',
            count(array_unique($designationIds)),
        ));
    }

    private function resolveProjectByName(string $name): ?HrmsProject
    {
        $nameKey = mb_strtolower(trim($name));
        if ($nameKey === '') {
            return null;
        }

        $project = HrmsProject::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
            ->orderBy('id')
            ->first();

        if ($project) {
            if ($project->status !== 'active') {
                $project->status = 'active';
                $project->save();
            }

            return $project;
        }

        return HrmsProject::query()->create([
            'name' => $name,
            'status' => 'active',
        ]);
    }

    /**
     * @param  list<int>  $designationIds
     */
    private function syncPivots(int $contractTypeId, array $designationIds): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        $designationIds = array_values(array_unique(array_map('intval', $designationIds)));
        if ($designationIds === []) {
            return;
        }

        // Replace all Contract pivots so SPPS (null-project) leftovers drop off.
        DB::table('hrms_designation_employee_types')
            ->where('employeeTypeId', $contractTypeId)
            ->delete();

        $pivotRows = array_map(
            fn (int $designationId): array => [
                'designationId' => $designationId,
                'employeeTypeId' => $contractTypeId,
            ],
            $designationIds,
        );

        foreach (array_chunk($pivotRows, 100) as $chunk) {
            DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
        }
    }
}
