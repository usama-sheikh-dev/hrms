<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Collapse duplicate designation catalog rows that share the same name and
 * employment type. Keeps one canonical row (preferring active typed rows)
 * and re-points FKs so the list shows a single row per name+type.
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
                ->get(['id', 'employeeTypeId', 'payScaleId', 'status']);

            if ($rows->count() < 2) {
                continue;
            }

            // Prefer an active row already linked to an employment type.
            $canonical = $rows->first(function ($row): bool {
                return filled($row->employeeTypeId)
                    && (string) ($row->status ?? 'active') === 'active';
            }) ?? $rows->first(fn ($row): bool => filled($row->employeeTypeId))
                ?? $rows->first();

            $canonicalId = (int) $canonical->id;
            $canonicalTypeId = filled($canonical->employeeTypeId)
                ? (int) $canonical->employeeTypeId
                : null;

            $duplicateIds = $rows
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->reject(fn (int $id): bool => $id === $canonicalId)
                ->values()
                ->all();

            if ($duplicateIds === []) {
                continue;
            }

            // Only collapse untyped orphans or same-type clones into the canonical row.
            // Keep rows with a different employment type (e.g. Regular vs Contract).
            $safeToMerge = [];
            foreach ($duplicateIds as $duplicateId) {
                $dup = $rows->first(fn ($row): bool => (int) $row->id === $duplicateId);
                if ($dup === null) {
                    continue;
                }

                $dupTypeId = filled($dup->employeeTypeId) ? (int) $dup->employeeTypeId : null;

                if ($dupTypeId === null) {
                    $safeToMerge[] = $duplicateId;

                    continue;
                }

                if ($canonicalTypeId !== null && $dupTypeId === $canonicalTypeId) {
                    $safeToMerge[] = $duplicateId;
                }
            }

            if ($safeToMerge === []) {
                continue;
            }

            self::repointDesignationForeignKeys($safeToMerge, $canonicalId);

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
