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
 * Seeds PSDP projects + designations:
 * - SDP → Contract (Project Pay Scales Under PSDP)
 * - PMYSDP → Short Term
 *
 * Idempotent after hrms:standardize-codes (PROJ-####): resolves projects by
 * semantic code OR name+category so re-seed does not create duplicates.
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
                if (! isset($typeIds[$typeCode])) {
                    $this->command?->warn("Employee type [{$typeCode}] missing for project {$bundle['project']['code']}.");

                    continue;
                }

                $project = $this->resolveOrCreateProject(
                    $bundle['project'] ?? [],
                    $typeCode === 'short_term_expert'
                        ? HrmsProject::CATEGORY_SHORT_TERM
                        : HrmsProject::CATEGORY_PSDP,
                );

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
    private function resolveOrCreateProject(array $projectMeta, string $category): HrmsProject
    {
        $semanticCode = trim((string) ($projectMeta['code'] ?? ''));
        $name = trim((string) ($projectMeta['name'] ?? ''));
        $nameKey = mb_strtolower($name);

        $project = null;

        if ($semanticCode !== '') {
            $project = HrmsProject::query()->where('code', $semanticCode)->orderBy('id')->first();
        }

        // After hrms:standardize-codes, codes become PROJ-#### — match by name + category.
        if (! $project && $nameKey !== '') {
            $project = HrmsProject::query()
                ->where('category', $category)
                ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
                ->orderBy('id')
                ->first();
        }

        if ($project) {
            $project->fill([
                'name' => $name !== '' ? $name : $project->name,
                'category' => $category,
                'status' => 'active',
                // Keep existing PROJ-#### (or other) code; do not overwrite with semantic SDP/PMYSDP.
            ])->save();

            return $project;
        }

        return HrmsProject::query()->create([
            'code' => $semanticCode !== '' ? $semanticCode : null,
            'name' => $name,
            'category' => $category,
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
