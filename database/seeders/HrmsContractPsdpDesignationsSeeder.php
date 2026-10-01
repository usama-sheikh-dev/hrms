<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds designations for Contract (PSDP) / Short Term projects.
 * Expects projects to exist (run HrmsProjectsSeeder first); creates by name if missing.
 *
 * Data: SDP → contract_psdp, PMYSDP → short_term_expert
 *
 * Idempotent: resolves projects/designations by name so re-seed does not create duplicates.
 */
class HrmsContractPsdpDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_psdp_projects.php');
        if (! is_file($path)) {
            $this->command?->warn('PSDP projects data file missing.');

            return;
        }

        /** @var list<array{employeeTypeCode: string, project: array{code: string, name: string}, designations: list<array{sortOrder: int, name: string, payScale: string}>}> $projects */
        $projects = require $path;

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', ['contract_psdp', 'short_term_expert'])
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($typeIds === []) {
            $this->command?->warn('Contract (PSDP) / Short Term employee types missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        /** @var array<string, list<int>> $designationIdsByType */
        $designationIdsByType = [
            'contract_psdp' => [],
            'short_term_expert' => [],
        ];

        DB::transaction(function () use ($projects, $typeIds, &$designationIdsByType): void {
            foreach ($projects as $bundle) {
                $typeCode = (string) ($bundle['employeeTypeCode'] ?? '');
                $projectLabel = (string) ($bundle['project']['name'] ?? $bundle['project']['code'] ?? 'unknown');
                if (! isset($typeIds[$typeCode])) {
                    $this->command?->warn("Employee type [{$typeCode}] missing for project {$projectLabel}.");

                    continue;
                }

                $project = $this->resolveOrCreateProject($bundle['project'] ?? []);

                $typeId = (int) $typeIds[$typeCode];
                $activeNames = [];

                foreach ($bundle['designations'] as $row) {
                    $name = trim((string) $row['name']);
                    if ($name === '') {
                        continue;
                    }

                    $activeNames[mb_strtolower($name)] = true;
                    $payScaleGrade = HrmsPayScaleGrades::normalize(trim((string) $row['payScale']));
                    $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($typeId, $payScaleGrade);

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
                        'employeeTypeId' => $typeId,
                    ];

                    if ($designation) {
                        $designation->fill($payload)->save();
                    } else {
                        $designation = HrmsDesignation::query()->create($payload);
                    }

                    $designationIdsByType[$typeCode][] = (int) $designation->getKey();
                }

                // Deactivate titles on this project that are no longer in the seed list.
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

            $this->syncPivots($typeIds, $designationIdsByType);
        });

        $this->command?->info(sprintf(
            'PSDP designations: %d Contract (SDP), %d Short Term (PMYSDP).',
            count(array_unique($designationIdsByType['contract_psdp'] ?? [])),
            count(array_unique($designationIdsByType['short_term_expert'] ?? [])),
        ));
    }

    /**
     * @param  array{code?: string, name?: string}  $projectMeta
     */
    private function resolveOrCreateProject(array $projectMeta): HrmsProject
    {
        $name = trim((string) ($projectMeta['name'] ?? ''));
        $nameKey = mb_strtolower($name);

        $project = null;

        if ($nameKey !== '') {
            $project = HrmsProject::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
                ->orderBy('id')
                ->first();
        }

        if ($project) {
            $project->fill([
                'name' => $name !== '' ? $name : $project->name,
                'status' => 'active',
            ])->save();

            return $project;
        }

        return HrmsProject::query()->create([
            'name' => $name,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, int>  $typeIds
     * @param  array<string, list<int>>  $designationIdsByType
     */
    private function syncPivots(array $typeIds, array $designationIdsByType): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        $seededIds = [];
        foreach ($designationIdsByType as $designationIds) {
            foreach ($designationIds as $designationId) {
                $seededIds[] = (int) $designationId;
            }
        }
        $seededIds = array_values(array_unique($seededIds));

        if ($seededIds !== []) {
            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', array_values($typeIds))
                ->whereIn('designationId', $seededIds)
                ->delete();
        }

        $pivotRows = [];
        foreach ($designationIdsByType as $typeCode => $designationIds) {
            $typeId = $typeIds[$typeCode] ?? null;
            if (! $typeId) {
                continue;
            }

            foreach (array_values(array_unique($designationIds)) as $designationId) {
                $pivotRows[] = [
                    'designationId' => $designationId,
                    'employeeTypeId' => $typeId,
                ];
            }
        }

        foreach (array_chunk($pivotRows, 100) as $chunk) {
            DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
        }
    }
}
