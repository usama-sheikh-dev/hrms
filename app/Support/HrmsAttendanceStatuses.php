<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendanceType;
use Illuminate\Support\Facades\Schema;

final class HrmsAttendanceStatuses
{
    public const PRESENT = 'Present';

    public const ABSENT = 'Absent';

    public const LATE = 'Late';

    public const ON_DUTY = 'On-Duty';

    public const TOO_LATE = 'Too Late';

    public const OFFICIAL_DUTY = 'Official Duty';

    public const EARNED_LEAVE = 'Earned Leave';

    public const OFFICIAL_TOUR = 'Official Tour';

    /** @var list<string> */
    public const FALLBACK_STATUSES = [
        self::PRESENT,
        self::ABSENT,
        self::LATE,
        self::ON_DUTY,
        self::TOO_LATE,
        self::OFFICIAL_DUTY,
        self::EARNED_LEAVE,
        self::OFFICIAL_TOUR,
    ];

    /**
     * @deprecated Prefer names() so dropdowns read from hrms_attendance_types.
     *
     * @var list<string>
     */
    public const SHEET_STATUSES = self::FALLBACK_STATUSES;

    /** @var list<string>|null */
    private static ?array $nameCache = null;

    /** @var array<string, int|null> */
    private static array $idByNameCache = [];

    /**
     * Active attendance type names (from DB, with fallback catalog).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        if (self::$nameCache !== null) {
            return self::$nameCache;
        }

        if (Schema::hasTable('hrms_attendance_types')) {
            $names = HrmsAttendanceType::activeNames();
            if ($names !== []) {
                return self::$nameCache = $names;
            }
        }

        return self::$nameCache = self::FALLBACK_STATUSES;
    }

    /**
     * Dropdown options keyed by attendance type id (for forms / filters).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function typeOptions(bool $includeAll = false): array
    {
        $options = $includeAll
            ? [['id' => '', 'name' => __('All statuses')]]
            : [];

        if (Schema::hasTable('hrms_attendance_types')) {
            $rows = HrmsAttendanceType::query()
                ->active()
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get(['id', 'name']);

            if ($rows->isNotEmpty()) {
                foreach ($rows as $row) {
                    $options[] = [
                        'id' => (string) $row->id,
                        'name' => (string) $row->name,
                    ];
                }

                return $options;
            }
        }

        foreach (self::FALLBACK_STATUSES as $name) {
            $options[] = ['id' => $name, 'name' => $name];
        }

        return $options;
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function filterOptions(bool $includeAll = true): array
    {
        return self::typeOptions(includeAll: $includeAll);
    }

    public static function idForName(?string $name): ?int
    {
        $normalized = self::normalize($name);
        $cacheKey = mb_strtolower($normalized);
        if (array_key_exists($cacheKey, self::$idByNameCache)) {
            return self::$idByNameCache[$cacheKey];
        }

        if (! Schema::hasTable('hrms_attendance_types')) {
            return self::$idByNameCache[$cacheKey] = null;
        }

        $id = HrmsAttendanceType::query()
            ->active()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalized)])
            ->value('id');

        return self::$idByNameCache[$cacheKey] = $id !== null ? (int) $id : null;
    }

    public static function idForCode(string $code): ?int
    {
        if (! Schema::hasTable('hrms_attendance_types')) {
            return null;
        }

        $id = HrmsAttendanceType::query()
            ->active()
            ->where('code', $code)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function nameForId(mixed $id): ?string
    {
        if (! filled($id) || ! Schema::hasTable('hrms_attendance_types')) {
            return null;
        }

        $name = HrmsAttendanceType::query()->whereKey((int) $id)->value('name');

        return filled($name) ? (string) $name : null;
    }

    /**
     * Resolve attendance type id (and display name) from form/import input.
     *
     * @return array{attendanceTypeId: int|null, name: string}
     */
    public static function resolveTypeFields(mixed $typeIdOrName = null, ?string $statusName = null): array
    {
        if (filled($typeIdOrName) && is_numeric($typeIdOrName)) {
            $name = self::nameForId($typeIdOrName);
            if ($name !== null) {
                return [
                    'attendanceTypeId' => (int) $typeIdOrName,
                    'name' => $name,
                ];
            }
        }

        $name = self::normalize(
            filled($typeIdOrName) && ! is_numeric($typeIdOrName)
                ? (string) $typeIdOrName
                : $statusName
        );

        return [
            'attendanceTypeId' => self::idForName($name),
            'name' => $name,
        ];
    }

    public static function requireTypeIdForName(?string $name): int
    {
        $id = self::idForName(self::normalize($name));
        if ($id === null) {
            throw new \RuntimeException('Attendance type "'.self::normalize($name).'" is not configured.');
        }

        return $id;
    }

    public static function requireTypeIdForCode(string $code): int
    {
        $id = self::idForCode($code);
        if ($id === null) {
            throw new \RuntimeException('Attendance type code "'.$code.'" is not configured.');
        }

        return $id;
    }

    public static function normalize(?string $raw): string
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return self::ABSENT;
        }

        foreach (self::names() as $status) {
            if (strcasecmp($value, $status) === 0) {
                return $status;
            }
        }

        $lower = strtolower(str_replace(['_', '-'], ' ', $value));
        $lower = preg_replace('/\s+/', ' ', $lower) ?? $lower;

        $aliases = [
            'present' => self::PRESENT,
            'absent' => self::ABSENT,
            'late' => self::LATE,
            'too late' => self::TOO_LATE,
            'on duty' => self::ON_DUTY,
            'onduty' => self::ON_DUTY,
            'official duty' => self::OFFICIAL_DUTY,
            'official tour' => self::OFFICIAL_TOUR,
            'earned leave' => self::EARNED_LEAVE,
            'on leave' => self::ABSENT,
            'half day' => self::PRESENT,
            'other' => self::PRESENT,
        ];

        if (isset($aliases[$lower])) {
            return $aliases[$lower];
        }

        return self::ABSENT;
    }

    public static function isKnown(?string $status): bool
    {
        if ($status === null || $status === '') {
            return false;
        }

        foreach (self::names() as $known) {
            if (strcasecmp($status, $known) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public static function chartColors(): array
    {
        return [
            self::PRESENT => '#22c55e',
            self::ABSENT => '#f87171',
            self::LATE => '#fbbf24',
            self::ON_DUTY => '#3b82f6',
            self::TOO_LATE => '#f97316',
            self::OFFICIAL_DUTY => '#6366f1',
            self::EARNED_LEAVE => '#14b8a6',
            self::OFFICIAL_TOUR => '#8b5cf6',
        ];
    }

    public static function chartColorFor(string $status): string
    {
        foreach (self::chartColors() as $name => $color) {
            if (strcasecmp($name, $status) === 0) {
                return $color;
            }
        }

        return '#64748b';
    }

    public static function chartColumnAlias(string $status): string
    {
        return 'status_'.preg_replace('/[^a-z0-9]+/i', '_', strtolower($status));
    }

    /**
     * SQL fragment counting rows by attendance type id.
     */
    public static function sqlCountCaseForTypeId(int $typeId, string $alias): string
    {
        $safeAlias = preg_replace('/[^a-z0-9_]+/i', '_', $alias) ?: 'type_count';

        return "SUM(CASE WHEN attendanceTypeId = {$typeId} THEN 1 ELSE 0 END) as `{$safeAlias}`";
    }

    public static function sqlCountCaseForStatus(string $status, string $column = 'status'): string
    {
        $typeId = self::idForName($status);
        if ($typeId === null) {
            $alias = self::chartColumnAlias($status);

            return "SUM(0) as `{$alias}`";
        }

        return self::sqlCountCaseForTypeId($typeId, self::chartColumnAlias($status));
    }

    public static function isDashboardAbsent(?string $status): bool
    {
        return strtolower(trim((string) $status)) === 'absent';
    }

    public static function isDashboardPresent(?string $status): bool
    {
        return strtolower(trim((string) $status)) === 'present';
    }

    public static function isDashboardLate(?string $status): bool
    {
        return strtolower(trim((string) $status)) === 'late';
    }

    public static function dashboardAbsentSqlCase(string $column = 'attendanceTypeId'): string
    {
        $id = self::idForCode(HrmsAttendanceType::CODE_ABSENT) ?? 0;

        return "CASE WHEN {$column} = {$id} THEN 1 ELSE 0 END";
    }

    public static function dashboardPresentSqlCase(string $column = 'attendanceTypeId'): string
    {
        $id = self::idForCode(HrmsAttendanceType::CODE_PRESENT) ?? 0;

        return "CASE WHEN {$column} = {$id} THEN 1 ELSE 0 END";
    }

    public static function dashboardLateSqlCase(string $column = 'attendanceTypeId'): string
    {
        $id = self::idForCode(HrmsAttendanceType::CODE_LATE) ?? 0;

        return "CASE WHEN {$column} = {$id} THEN 1 ELSE 0 END";
    }
}
