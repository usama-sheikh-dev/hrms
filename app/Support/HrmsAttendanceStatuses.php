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
}
