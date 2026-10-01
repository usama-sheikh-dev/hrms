<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared upsert / deactivate / pivot helpers for designation catalog seeders.
 */
trait SeedsHrmsDesignationCatalog
{
    /**
     * @return list<mixed>|array<mixed>
     */
    protected function loadDesignationCatalog(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            return [];
        }

        /** @var list<mixed>|array<mixed> $rows */
        $rows = require $absolutePath;

        return is_array($rows) ? $rows : [];
    }

    protected function employeeTypeIdByCode(string $code): ?int
    {
        $id = HrmsEmployeeType::query()->where('code', $code)->value('id');

        return filled($id) ? (int) $id : null;
    }

    /**
     * Find-or-create a designation scoped by optional project + name.
     *
     * @param  array{name: string, payScale: string, employeeTypeId: int, projectId?: int|null, allowsTimeScale?: bool}  $row
     */
    protected function upsertCatalogDesignation(array $row): int
    {
        $name = trim((string) ($row['name'] ?? ''));
        $employeeTypeId = (int) ($row['employeeTypeId'] ?? 0);
        $projectId = array_key_exists('projectId', $row) && filled($row['projectId'] ?? null)
            ? (int) $row['projectId']
            : null;

        $payScaleGrade = HrmsPayScaleGrades::normalize(trim((string) ($row['payScale'] ?? '')));
        $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($employeeTypeId, $payScaleGrade);

        $query = HrmsDesignation::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)]);
        if ($projectId === null) {
            $query->whereNull('projectId');
        } else {
            $query->where('projectId', $projectId);
        }

        $designation = $query->orderBy('id')->first();

        $payload = [
            'name' => $name,
            'projectId' => $projectId,
            'payScaleId' => $payScaleId,
            'payScaleGrade' => $payScaleGrade,
            'allowsTimeScale' => (bool) ($row['allowsTimeScale'] ?? false),
            'status' => 'active',
            'employeeTypeId' => $employeeTypeId,
        ];

        if ($designation) {
            $designation->fill($payload)->save();
        } else {
            $designation = HrmsDesignation::query()->create($payload);
        }

        return (int) $designation->getKey();
    }

    /**
     * Soft-deactivate active designations in scope whose names are not in $activeNames.
     *
     * @param  array<string, true>  $activeNames  lowercase name => true
     */
    protected function deactivateMissingCatalogDesignations(
        int $employeeTypeId,
        ?int $projectId,
        array $activeNames,
    ): void {
        $query = HrmsDesignation::query()
            ->where('status', 'active')
            ->orderBy('id');

        if ($projectId === null) {
            $query->whereNull('projectId')->where('employeeTypeId', $employeeTypeId);
        } else {
            $query->where('projectId', $projectId);
        }

        $query->each(function (HrmsDesignation $designation) use ($activeNames): void {
            $key = mb_strtolower(trim((string) $designation->name));
            if ($key === '' || isset($activeNames[$key])) {
                return;
            }

            $designation->status = 'inactive';
            $designation->save();
        });
    }

    /**
     * Replace all pivot rows for an employment type with the given designation ids.
     *
     * @param  list<int>  $designationIds
     */
    protected function replaceDesignationTypePivots(int $employeeTypeId, array $designationIds): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        $designationIds = array_values(array_unique(array_map('intval', $designationIds)));
        if ($designationIds === []) {
            return;
        }

        DB::table('hrms_designation_employee_types')
            ->where('employeeTypeId', $employeeTypeId)
            ->delete();

        $pivotRows = array_map(
            fn (int $designationId): array => [
                'designationId' => $designationId,
                'employeeTypeId' => $employeeTypeId,
            ],
            $designationIds,
        );

        foreach (array_chunk($pivotRows, 100) as $chunk) {
            DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
        }
    }

    protected function resolveOrCreateProjectByName(string $name): ?HrmsProject
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $project = HrmsProject::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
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
}
