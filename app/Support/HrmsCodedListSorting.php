<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Consistent list ordering for PREFIX-#### codes: newest first by default;
 * numeric code suffix when sorting by code.
 */
final class HrmsCodedListSorting
{
    /**
     * @param  Builder<*>|QueryBuilder  $query
     */
    public static function newestFirst(Builder|QueryBuilder $query, ?string $table = null): void
    {
        $id = self::qualify($table, 'id');
        $createdAt = self::qualify($table, 'createdAt');

        $query->orderByDesc($createdAt)->orderByDesc($id);
    }

    /**
     * Sort PREFIX-#### (and similar) by numeric suffix, then full string, then id.
     *
     * @param  Builder<*>|QueryBuilder  $query
     */
    public static function byPrefixedCode(
        Builder|QueryBuilder $query,
        string $column,
        string $direction = 'asc',
        ?string $table = null,
    ): void {
        $dir = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $qualified = self::qualify($table, $column);
        $id = self::qualify($table, 'id');

        // Safe: $qualified is built from known table/column identifiers only.
        $query->orderByRaw(
            'CAST(SUBSTRING_INDEX('.$qualified.', \'-\', -1) AS UNSIGNED) '.$dir
        )->orderBy($qualified, strtolower($dir))
            ->orderBy($id, strtolower($dir));
    }

    /**
     * Apply list sort: code columns use numeric suffix; otherwise column ASC/DESC;
     * default = newest first.
     *
     * @param  Builder<*>|QueryBuilder  $query
     * @param  list<string>  $codeColumns
     * @param  list<string>  $sortableColumns
     */
    public static function apply(
        Builder|QueryBuilder $query,
        ?string $sortColumn,
        string $sortDirection,
        array $sortableColumns,
        array $codeColumns = ['code'],
        ?string $table = null,
    ): void {
        $dir = strtolower($sortDirection) === 'desc' ? 'desc' : 'asc';

        if (filled($sortColumn) && in_array($sortColumn, $codeColumns, true)) {
            self::byPrefixedCode($query, $sortColumn, $dir, $table);

            return;
        }

        if (filled($sortColumn) && in_array($sortColumn, $sortableColumns, true)) {
            $query->orderBy(self::qualify($table, $sortColumn), $dir)
                ->orderBy(self::qualify($table, 'id'), $dir);

            return;
        }

        self::newestFirst($query, $table);
    }

    private static function qualify(?string $table, string $column): string
    {
        if ($table === null || $table === '') {
            return $column;
        }

        return $table.'.'.$column;
    }
}
