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

        /** @var list<int> $canonicalProjectIds */
        $canonicalProjectIds = [];

        DB::transaction(function () use ($projects, $typeIds, &$designationIdsByType, &$canonicalProjectIds): void {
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
                $canonicalProjectIds[] = (int) $project->getKey();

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

                    // Prefer an existing same-name row on a duplicate project of this category.
                    if (! $designation) {
                        $designation = HrmsDesignation::query()
                            ->where('employeeTypeId', $typeId)
                            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                            ->whereNotNull('projectId')
                            ->orderBy('id')
                            ->first();
                    }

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

                // Deactivate leftover titles on the canonical project that are not in the seed list.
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

            $this->deactivateDuplicateProjectDesignations($canonicalProjectIds, $typeIds);
            $this->deactivateOrphanTestDesignations($typeIds);
            $this->syncPivots($typeIds, $designationIdsByType, $canonicalProjectIds);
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
     * @param  list<int>  $canonicalProjectIds
     * @param  array<string, int>  $typeIds
     */
    private function deactivateDuplicateProjectDesignations(array $canonicalProjectIds, array $typeIds): void
    {
        $canonicalProjectIds = array_values(array_unique(array_filter($canonicalProjectIds)));
        if ($canonicalProjectIds === []) {
            return;
        }

        $canonicalNames = HrmsProject::query()
            ->whereIn('id', $canonicalProjectIds)
            ->pluck('name', 'id')
            ->map(static fn ($name): string => mb_strtolower(trim((string) $name)))
            ->all();

        $duplicateProjectIds = HrmsProject::query()
            ->whereNotIn('id', $canonicalProjectIds)
            ->whereIn('category', [HrmsProject::CATEGORY_PSDP, HrmsProject::CATEGORY_SHORT_TERM])
            ->where('status', 'active')
            ->get(['id', 'name', 'category'])
            ->filter(function (HrmsProject $project) use ($canonicalNames): bool {
                $nameKey = mb_strtolower(trim((string) $project->name));

                return $nameKey !== '' && in_array($nameKey, $canonicalNames, true);
            })
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($duplicateProjectIds === []) {
            // Still ensure designations on already-inactive duplicate projects stay inactive.
            $inactiveDuplicateIds = HrmsProject::query()
                ->whereNotIn('id', $canonicalProjectIds)
                ->whereIn('category', [HrmsProject::CATEGORY_PSDP, HrmsProject::CATEGORY_SHORT_TERM])
                ->where('status', 'inactive')
                ->get(['id', 'name'])
                ->filter(function (HrmsProject $project) use ($canonicalNames): bool {
                    $nameKey = mb_strtolower(trim((string) $project->name));

                    return $nameKey !== '' && in_array($nameKey, $canonicalNames, true);
                })
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if ($inactiveDuplicateIds !== []) {
                HrmsDesignation::query()
                    ->whereIn('projectId', $inactiveDuplicateIds)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive', 'updatedAt' => now()]);
            }

            return;
        }

        $dupDesignationIds = HrmsDesignation::query()
            ->whereIn('projectId', $duplicateProjectIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($dupDesignationIds !== []) {
            if (Schema::hasTable('hrms_designation_employee_types')) {
                DB::table('hrms_designation_employee_types')
                    ->whereIn('designationId', $dupDesignationIds)
                    ->delete();
            }

            HrmsDesignation::query()
                ->whereIn('id', $dupDesignationIds)
                ->update(['status' => 'inactive', 'updatedAt' => now()]);
        }

        HrmsProject::query()
            ->whereIn('id', $duplicateProjectIds)
            ->update(['status' => 'inactive', 'updatedAt' => now()]);

        $this->command?->info('Deactivated '.count($duplicateProjectIds).' duplicate PSDP/Short Term project(s) and their designations.');
    }

    /**
     * @param  array<string, int>  $typeIds
     */
    private function deactivateOrphanTestDesignations(array $typeIds): void
    {
        $shortTermTypeId = (int) ($typeIds['short_term_expert'] ?? 0);
        if ($shortTermTypeId <= 0) {
            return;
        }

        $updated = HrmsDesignation::query()
            ->where('employeeTypeId', $shortTermTypeId)
            ->whereNull('projectId')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['test'])
            ->where('status', 'active')
            ->update(['status' => 'inactive', 'updatedAt' => now()]);

        if ($updated > 0) {
            $this->command?->info("Deactivated {$updated} orphan Short Term test designation(s).");
        }
    }

    /**
     * @param  array<string, int>  $typeIds
     * @param  array<string, list<int>>  $designationIdsByType
     * @param  list<int>  $canonicalProjectIds
     */
    private function syncPivots(array $typeIds, array $designationIdsByType, array $canonicalProjectIds): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        $canonicalProjectIds = array_values(array_unique(array_filter($canonicalProjectIds)));
        $canonicalDesignationIds = $canonicalProjectIds === []
            ? []
            : HrmsDesignation::query()
                ->whereIn('projectId', $canonicalProjectIds)
                ->where('status', 'active')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

        if ($canonicalDesignationIds !== []) {
            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', array_values($typeIds))
                ->whereIn('designationId', $canonicalDesignationIds)
                ->delete();
        }

        // Also drop pivots for inactive project-linked designations of these types.
        $inactiveProjectDesignationIds = HrmsDesignation::query()
            ->whereIn('employeeTypeId', array_values($typeIds))
            ->whereNotNull('projectId')
            ->where('status', 'inactive')
            ->pluck('id')
            ->all();

        if ($inactiveProjectDesignationIds !== []) {
            DB::table('hrms_designation_employee_types')
                ->whereIn('designationId', $inactiveProjectDesignationIds)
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
