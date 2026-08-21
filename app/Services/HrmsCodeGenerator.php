<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared HRMS display-code generator: PREFIX-0001, PREFIX-0002, …
 *
 * The $width argument is the *minimum* zero-padded length (default 4).
 * When the sequence exceeds 9999, codes grow naturally (PREFIX-10000, …)
 * — str_pad does not truncate — so uniqueness is preserved (no duplicates).
 */
final class HrmsCodeGenerator
{
    public static function next(
        string $prefix,
        string $table,
        string $column,
        int $width = 4,
    ): string {
        $prefix = strtoupper(trim($prefix));
        if ($prefix === '' || ! Schema::hasTable($table)) {
            throw new \InvalidArgumentException("Cannot generate code for {$table}.{$column}.");
        }

        return DB::transaction(function () use ($prefix, $table, $column, $width): string {
            $like = $prefix.'-%';
            // 1-based MySQL SUBSTRING start after "PREFIX-"
            $start = strlen($prefix) + 2;

            $max = (int) DB::table($table)
                ->where($column, 'like', $like)
                ->selectRaw("MAX(CAST(SUBSTRING(`{$column}`, {$start}) AS UNSIGNED)) as max_num")
                ->value('max_num');

            $seq = max(1, $max + 1);

            do {
                $code = self::format($prefix, $seq, $width);
                $seq++;
            } while (DB::table($table)->where($column, $code)->exists());

            return $code;
        });
    }

    /**
     * Keep a previewed code when it is still free; otherwise allocate the next one.
     */
    public static function nextOrKeep(
        string $candidate,
        string $prefix,
        string $table,
        string $column,
        int $width = 4,
    ): string {
        $candidate = trim($candidate);
        if (
            $candidate !== ''
            && Schema::hasTable($table)
            && ! DB::table($table)->where($column, $candidate)->exists()
        ) {
            return $candidate;
        }

        return self::next($prefix, $table, $column, $width);
    }

    /**
     * Format PREFIX + zero-padded sequence. Width is a floor, never a cap.
     */
    public static function format(string $prefix, int $seq, int $width = 4): string
    {
        $digits = (string) max(0, $seq);
        $padTo = max($width, strlen($digits));

        return strtoupper(trim($prefix)).'-'.str_pad($digits, $padTo, '0', STR_PAD_LEFT);
    }

    /**
     * Rewrite every row's code column to PREFIX-0001… in id order (two-pass for unique indexes).
     *
     * @param  string|callable(object): string  $prefix
     * @param  list<string>  $extraColumns  Extra columns loaded onto each row (for prefix resolvers)
     */
    public static function regenerateTable(
        string $table,
        string $column,
        string|callable $prefix,
        string $idColumn = 'id',
        int $width = 4,
        array $extraColumns = [],
    ): int {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return 0;
        }

        $select = array_values(array_unique(array_merge([$idColumn, $column], $extraColumns)));
        $rows = DB::table($table)->orderBy($idColumn)->get($select);
        if ($rows->isEmpty()) {
            return 0;
        }

        return (int) DB::transaction(function () use ($rows, $table, $column, $prefix, $idColumn, $width): int {
            foreach ($rows as $index => $row) {
                // Keep temp values short for narrow columns (e.g. employeeCode varchar(20)).
                $temp = 'T'.$row->{$idColumn}.'x'.$index;
                if (strlen($temp) > 20) {
                    $temp = 'T'.substr(md5((string) $row->{$idColumn}.':'.$index), 0, 12);
                }
                DB::table($table)->where($idColumn, $row->{$idColumn})->update([$column => $temp]);
            }

            $counters = [];
            foreach ($rows as $row) {
                $rowPrefix = is_callable($prefix)
                    ? strtoupper(trim((string) $prefix($row)))
                    : strtoupper(trim($prefix));

                if ($rowPrefix === '') {
                    $rowPrefix = 'ORG';
                }

                $counters[$rowPrefix] = ($counters[$rowPrefix] ?? 0) + 1;
                $code = self::format($rowPrefix, $counters[$rowPrefix], $width);
                DB::table($table)->where($idColumn, $row->{$idColumn})->update([$column => $code]);
            }

            return $rows->count();
        });
    }

    public static function prefixForOrgLevel(string $level): string
    {
        return match ($level) {
            'head' => 'HEAD',
            'regional_office' => 'RO',
            'sub_office' => 'SO',
            'wing' => 'WING',
            'section' => 'DIR',
            'sub_section_1' => 'DD',
            'sub_section_2' => 'AD',
            default => 'ORG',
        };
    }
}
