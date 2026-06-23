<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsAttendanceStatuses
{
    /** Status values used in the official attendance export sheet. */
    public const SHEET_STATUSES = [
        'Absent',
        'Late',
        'On-Duty',
        'Too Late',
        'Official Duty',
        'Earned Leave',
        'Other',
        'Official Tour',
    ];

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function filterOptions(bool $includeAll = true): array
    {
        $options = $includeAll
            ? [['id' => '', 'name' => __('All statuses')]]
            : [];

        foreach (self::SHEET_STATUSES as $status) {
            $options[] = ['id' => $status, 'name' => $status];
        }

        return $options;
    }

    public static function normalize(?string $raw): string
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return 'Absent';
        }

        foreach (self::SHEET_STATUSES as $status) {
            if (strcasecmp($value, $status) === 0) {
                return $status;
            }
        }

        return $value;
    }

    public static function isKnown(?string $status): bool
    {
        if ($status === null || $status === '') {
            return false;
        }

        foreach (self::SHEET_STATUSES as $known) {
            if (strcasecmp($status, $known) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Distinct colors for dashboard / report charts (one per sheet status).
     *
     * @return array<string, string>
     */
    public static function chartColors(): array
    {
        return [
            'Absent' => '#f87171',
            'Late' => '#fbbf24',
            'On-Duty' => '#14b8a6',
            'Too Late' => '#fb923c',
            'Official Duty' => '#6366f1',
            'Earned Leave' => '#a78bfa',
            'Other' => '#94a3b8',
            'Official Tour' => '#38bdf8',
        ];
    }

    public static function chartColorFor(string $status): string
    {
        return self::chartColors()[$status] ?? '#64748b';
    }

    public static function chartColumnAlias(string $status): string
    {
        return 'status_'.preg_replace('/[^a-z0-9]+/i', '_', strtolower($status));
    }

    /**
     * SQL fragment: count rows matching a sheet status (case-insensitive).
     */
    public static function sqlCountCaseForStatus(string $status, string $column = 'status'): string
    {
        $escaped = str_replace("'", "''", $status);
        $alias = self::chartColumnAlias($status);

        return "SUM(CASE WHEN LOWER(TRIM({$column})) = LOWER('{$escaped}') THEN 1 ELSE 0 END) as `{$alias}`";
    }

    /** Whether a stored status counts toward the dashboard "Absent" series. */
    public static function isDashboardAbsent(?string $status): bool
    {
        $value = strtolower(trim((string) $status));

        return $value === 'absent';
    }

    /** Whether a stored status counts toward the dashboard "Present" series. */
    public static function isDashboardPresent(?string $status): bool
    {
        $value = trim((string) $status);

        return $value !== '' && ! self::isDashboardAbsent($value);
    }

    /**
     * SQL expression counting rows that belong on the dashboard "Absent" bar.
     */
    public static function dashboardAbsentSqlCase(string $column = 'status'): string
    {
        return "CASE WHEN LOWER({$column}) = 'absent' THEN 1 ELSE 0 END";
    }

    /**
     * SQL expression counting rows that belong on the dashboard "Present" bar.
     */
    public static function dashboardPresentSqlCase(string $column = 'status'): string
    {
        return "CASE WHEN TRIM({$column}) <> '' AND LOWER({$column}) <> 'absent' THEN 1 ELSE 0 END";
    }
}
