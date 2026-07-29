<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Collapse duplicate designation catalog rows that share the same name.
 * Keeps one canonical row (preferring rows already linked to employment types)
 * and re-points FKs so the list shows a single row with combined type tags.
 */
final class HrmsDesignationCatalogCleanup
{
    /**
     * @return int Number of duplicate designation rows removed
     */
    public static function mergeSameNameDuplicates(): int
    {
        if (! Schema::hasTable('hrms_designations')) {
            return 0;
        }

        $hasPivot = Schema::hasTable('hrms_designation_employee_types');

        $groups = DB::table('hrms_designations')
            ->selectRaw('LOWER(TRIM(name)) as name_key')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupByRaw('LOWER(TRIM(name))')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name_key');

        $removed = 0;

        foreach ($groups as $nameKey) {
            $rows = DB::table('hrms_designations')
                ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
                ->orderBy('id')
                ->get(['id', 'employeeTypeId', 'payScaleGrade', 'status']);

            if ($rows->count() < 2) {
                continue;
            }

            $typedIds = [];
            if ($hasPivot) {
                $typedIds = DB::table('hrms_designation_employee_types')
                    ->whereIn('designationId', $rows->pluck('id'))
                    ->distinct()
                    ->pluck('designationId')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
            }

            // Prefer an active row already linked to employment types.
            $canonical = $rows->first(function ($row) use ($typedIds): bool {
                return in_array((int) $row->id, $typedIds, true)
                    && (string) ($row->status ?? 'active') === 'active';
            }) ?? $rows->first(fn ($row): bool => in_array((int) $row->id, $typedIds, true))
                ?? $rows->first(fn ($row): bool => filled($row->employeeTypeId))
                ?? $rows->first();

            $canonicalId = (int) $canonical->id;
            $duplicateIds = $rows
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->reject(fn (int $id): bool => $id === $canonicalId)
                ->values()
                ->all();

            if ($duplicateIds === []) {
                continue;
            }

            // Only collapse untyped / Regular-Deputation clone orphans into the typed catalog row.
            // Keep rows that already have a different employment-type pivot set (e.g. Contract PPS).
            $safeToMerge = [];
            foreach ($duplicateIds as $duplicateId) {
                $dupPivotTypes = $hasPivot
                    ? DB::table('hrms_designation_employee_types')
                        ->where('designationId', $duplicateId)
                        ->pluck('employeeTypeId')
                        ->map(fn ($id): int => (int) $id)
                        ->sort()
                        ->values()
                        ->all()
                    : [];

                if ($dupPivotTypes === []) {
                    $safeToMerge[] = $duplicateId;

                    continue;
                }

                $canonicalPivotTypes = $hasPivot
                    ? DB::table('hrms_designation_employee_types')
                        ->where('designationId', $canonicalId)
                        ->pluck('employeeTypeId')
                        ->map(fn ($id): int => (int) $id)
                        ->sort()
                        ->values()
                        ->all()
                    : [];

                // Same type links (or subset) → duplicate clone; merge.
                if (
                    $canonicalPivotTypes !== []
                    && count(array_diff($dupPivotTypes, $canonicalPivotTypes)) === 0
                ) {
                    $safeToMerge[] = $duplicateId;
                }
            }

            if ($safeToMerge === []) {
                continue;
            }

            self::repointDesignationForeignKeys($safeToMerge, $canonicalId);

            if ($hasPivot) {
                $pivotRows = DB::table('hrms_designation_employee_types')
                    ->whereIn('designationId', $safeToMerge)
                    ->get(['employeeTypeId']);

                foreach ($pivotRows as $pivot) {
                    DB::table('hrms_designation_employee_types')->insertOrIgnore([
                        'designationId' => $canonicalId,
                        'employeeTypeId' => (int) $pivot->employeeTypeId,
                    ]);
                }

                DB::table('hrms_designation_employee_types')
                    ->whereIn('designationId', $safeToMerge)
                    ->delete();
            }

            if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'designationId')) {
                DB::table('hrms_posts')->whereIn('designationId', $safeToMerge)->delete();
            }

            DB::table('hrms_designations')->whereIn('id', $safeToMerge)->delete();
            $removed += count($safeToMerge);
        }

        return $removed;
    }

    /**
     * @param  list<int>  $fromIds
     */
    private static function repointDesignationForeignKeys(array $fromIds, int $toId): void
    {
        $fkMap = [
            'hrms_employees' => ['designationId'],
            'hrms_employee_postings' => ['designationId'],
            'hrms_employee_transfers' => ['fromDesignationId', 'toDesignationId'],
        ];

        foreach ($fkMap as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                DB::table($table)
                    ->whereIn($column, $fromIds)
                    ->update([$column => $toId]);
            }
        }
    }
}
