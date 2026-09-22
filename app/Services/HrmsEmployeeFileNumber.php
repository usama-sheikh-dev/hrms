<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Employee file number (empNumber) — format: F.NO 1-353/2026-Admin
 * Series start and year/office suffix are hard-coded for now.
 */
final class HrmsEmployeeFileNumber
{
    public const PREFIX = 'F.NO 1-';

    public const SUFFIX = '/2026-Admin';

    /** Hard-coded starting serial for now. */
    public const START_NUMBER = 353;

    public static function format(int $serial): string
    {
        return self::PREFIX.$serial.self::SUFFIX;
    }

    public static function isStandardFormat(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return preg_match('/^F\.NO 1-\d+\/2026-Admin$/', $value) === 1;
    }

    /**
     * Keep an existing standard file number; otherwise allocate the next in series.
     */
    public static function ensureStandard(?string $current): string
    {
        if (self::isStandardFormat($current)) {
            return (string) $current;
        }

        return self::next();
    }

    /**
     * Next unique file number in the hard-coded Admin series.
     */
    public static function next(): string
    {
        return DB::transaction(function (): string {
            $pattern = self::PREFIX.'%'.self::SUFFIX;

            $numbers = DB::table('hrms_employees')
                ->whereNotNull('empNumber')
                ->where('empNumber', 'like', $pattern)
                ->pluck('empNumber');

            $max = self::START_NUMBER - 1;

            foreach ($numbers as $value) {
                if (preg_match('/^F\.NO 1-(\d+)\/2026-Admin$/', (string) $value, $matches) === 1) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            return self::format($max + 1);
        });
    }
}
