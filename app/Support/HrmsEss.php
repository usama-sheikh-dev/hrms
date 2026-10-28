<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendance;
use App\Models\HrmsAttendanceType;
use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveBalance;
use App\Models\HrmsLeaveRequest;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Services\Hrms\HrmsLeaveBalanceService;
use App\Models\HrmsEmployeeServiceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Employee self-service (ESS) data — aligned with hrms_wireframe-main /ess routes.
 */
final class HrmsEss
{
    public static function employeeForUser(?User $user): ?HrmsEmployee
    {
        $employeeId = HrmsLeaveAccess::authEmployeeId($user);

        if ($employeeId === null) {
            return null;
        }

        return HrmsEmployee::query()
            ->with('designation')
            ->whereKey($employeeId)
            ->where('isActive', true)
            ->first();
    }

    public static function canAccessEss(?User $user): bool
    {
        return $user !== null && Hrms::isEssOnlyUser($user) && self::employeeForUser($user) !== null;
    }

    /**
     * @return array{serviceRecords: int}
     */
    public static function employeeRecordCounts(int $employeeId): array
    {
        return [
            'serviceRecords' => (int) HrmsEmployeeServiceRecord::query()->where('employeeId', $employeeId)->count(),
        ];
    }

    /**
     * @return list<array{label: string, remaining: int, icon: string}>
     */
    public static function leaveBalanceCards(int $employeeId, ?int $year = null): array
    {
        $year ??= (int) now()->year;
        app(HrmsLeaveBalanceService::class)->ensureBalancesForEmployeeYear($employeeId, $year);

        $iconByType = [
            'casual' => 'ri-sun-line',
            'sick' => 'ri-heart-pulse-line',
            'annual' => 'ri-flight-takeoff-line',
            'emergency' => 'ri-alarm-warning-line',
        ];

        return HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('year', $year)
            ->with('leaveType')
            ->orderBy('leaveTypeId')
            ->get()
            ->map(function (HrmsLeaveBalance $b) use ($iconByType): array {
                $total = (int) $b->totalDays;
                $used = (int) $b->usedDays;
                $remaining = $b->remainingDays !== null ? (int) $b->remainingDays : max(0, $total - $used);
                $typeName = (string) ($b->leaveType?->name ?? '—');
                $key = strtolower($typeName);
                $icon = 'ri-calendar-line';
                foreach ($iconByType as $needle => $cls) {
                    if (str_contains($key, $needle)) {
                        $icon = $cls;
                        break;
                    }
                }

                return [
                    'label' => $typeName,
                    'remaining' => $remaining,
                    'icon' => $icon,
                ];
            })
            ->all();
    }

    /**
     * @return array{daysLast30: int, requestsLast30: int}
     */
    public static function leaveSummaryLast30Days(int $employeeId): array
    {
        $today = now()->startOfDay();
        $from = now()->subDays(29)->startOfDay();

        $approvedInWindow = HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->where('status', 'approved')
            ->whereDate('endDate', '>=', $from->toDateString())
            ->whereDate('startDate', '<=', $today->toDateString())
            ->get();

        $daysLast30 = 0;
        foreach ($approvedInWindow as $request) {
            if ($request->startDate === null || $request->endDate === null) {
                continue;
            }

            $start = $request->startDate->copy()->startOfDay()->max($from);
            $end = $request->endDate->copy()->startOfDay()->min($today);
            if ($end->gte($start)) {
                $daysLast30 += (int) $start->diffInDays($end) + 1;
            }
        }

        return [
            'daysLast30' => $daysLast30,
            'requestsLast30' => $approvedInWindow->count(),
        ];
    }

    /**
     * ESS dashboard widgets for the master date filter (defaults: mix 30 days, trend 14 days).
     *
     * @return array{
     *     mix: array{labels: list<string>, series: list<int>, colors: list<string>, total: int},
     *     trend: array{labels: list<string>, series: list<array{name: string, data: list<int>, color: string}>, binary: bool},
     *     leave: array<string, mixed>,
     *     recentLeave: list<array<string, mixed>>,
     *     mixEmpty: string,
     *     trendEmpty: string,
     *     filtered: bool
     * }
     */
    public static function dashboardFilterPayload(int $employeeId, mixed $from = null, mixed $to = null): array
    {
        $filtered = $from !== null && $to !== null && $from !== '' && $to !== '';
        $leaveYear = $filtered
            ? (int) Carbon::parse((string) $to)->year
            : (int) now()->year;

        return [
            'mix' => self::attendanceMixLast30Days($employeeId, $from, $to),
            'trend' => self::attendanceTrendLast14Days($employeeId, $from, $to),
            'leave' => self::leaveBalanceChartData($employeeId, $leaveYear),
            'recentLeave' => self::recentLeaveRows($employeeId, 6, $from, $to),
            'mixEmpty' => $filtered
                ? __('No attendance records in the selected period.')
                : __('No attendance records in the last 30 days.'),
            'trendEmpty' => $filtered
                ? __('No attendance trend data for the selected period.')
                : __('No attendance trend data available.'),
            'filtered' => $filtered,
        ];
    }

    /**
     * Donut chart: attendance status mix (default last 30 calendar days).
     *
     * @return array{labels: list<string>, series: list<int>, colors: list<string>, total: int}
     */
    public static function attendanceMixLast30Days(int $employeeId, mixed $from = null, mixed $to = null): array
    {
        [$start, $end] = self::periodBounds($from, $to, 29);

        $logs = HrmsAttendance::query()
            ->with('attendanceType')
            ->where('employeeId', $employeeId)
            ->whereBetween('attendanceDate', [$start->toDateString(), $end->toDateString()])
            ->get();

        $buckets = [
            'present' => ['label' => __('Present'), 'count' => 0, 'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::PRESENT)],
            'late' => ['label' => __('Late'), 'count' => 0, 'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::LATE)],
            'absent' => ['label' => __('Absent'), 'count' => 0, 'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::ABSENT)],
            'other' => ['label' => __('Other'), 'count' => 0, 'color' => '#64748b'],
        ];

        foreach ($logs as $row) {
            $code = self::attendanceCode($row);
            if ($code === HrmsAttendanceType::CODE_PRESENT) {
                $buckets['present']['count']++;
            } elseif ($code === HrmsAttendanceType::CODE_LATE) {
                $buckets['late']['count']++;
            } elseif ($code === HrmsAttendanceType::CODE_ABSENT) {
                $buckets['absent']['count']++;
            } else {
                $buckets['other']['count']++;
            }
        }

        $labels = [];
        $series = [];
        $colors = [];
        foreach ($buckets as $bucket) {
            if ($bucket['count'] <= 0) {
                continue;
            }
            $labels[] = $bucket['label'];
            $series[] = $bucket['count'];
            $colors[] = $bucket['color'];
        }

        return [
            'labels' => $labels,
            'series' => $series,
            'colors' => $colors,
            'total' => $logs->count(),
        ];
    }

    /**
     * Stacked attendance trend (default last 14 days). Longer ranges roll up by week/month.
     *
     * @return array{labels: list<string>, series: list<array{name: string, data: list<int>, color: string}>, binary: bool}
     */
    public static function attendanceTrendLast14Days(int $employeeId, mixed $from = null, mixed $to = null): array
    {
        [$start, $end] = self::periodBounds($from, $to, 13);
        $days = (int) $start->diffInDays($end) + 1;

        $logs = HrmsAttendance::query()
            ->with('attendanceType')
            ->where('employeeId', $employeeId)
            ->whereBetween('attendanceDate', [$start->toDateString(), $end->toDateString()])
            ->get();

        if ($days <= 45) {
            $keyed = $logs->keyBy(fn (HrmsAttendance $a): string => $a->attendanceDate?->format('Y-m-d') ?? '');
            $labels = [];
            $present = [];
            $late = [];
            $absent = [];
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('M j');
                $row = $keyed->get($key);
                $code = $row ? self::attendanceCode($row) : '';
                $present[] = $code === HrmsAttendanceType::CODE_PRESENT ? 1 : 0;
                $late[] = $code === HrmsAttendanceType::CODE_LATE ? 1 : 0;
                $absent[] = $code === HrmsAttendanceType::CODE_ABSENT ? 1 : 0;
                $cursor->addDay();
            }

            return self::trendSeries($labels, $present, $late, $absent, true);
        }

        $buckets = [];
        if ($days <= 180) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $bucketEnd = $cursor->copy()->addDays(6)->min($end);
                $buckets[] = [
                    'label' => $cursor->format('M j'),
                    'from' => $cursor->toDateString(),
                    'to' => $bucketEnd->toDateString(),
                ];
                $cursor = $bucketEnd->copy()->addDay();
            }
        } else {
            $cursor = $start->copy()->startOfMonth();
            if ($cursor->lt($start)) {
                $cursor = $start->copy();
            }
            while ($cursor->lte($end)) {
                $bucketEnd = $cursor->copy()->endOfMonth()->min($end);
                $buckets[] = [
                    'label' => $cursor->format('M Y'),
                    'from' => $cursor->toDateString(),
                    'to' => $bucketEnd->toDateString(),
                ];
                $cursor = $bucketEnd->copy()->addDay();
            }
        }

        $labels = [];
        $present = [];
        $late = [];
        $absent = [];
        foreach ($buckets as $bucket) {
            $labels[] = $bucket['label'];
            $presentN = 0;
            $lateN = 0;
            $absentN = 0;
            foreach ($logs as $row) {
                $d = $row->attendanceDate?->format('Y-m-d');
                if ($d === null || $d < $bucket['from'] || $d > $bucket['to']) {
                    continue;
                }
                $code = self::attendanceCode($row);
                if ($code === HrmsAttendanceType::CODE_PRESENT) {
                    $presentN++;
                } elseif ($code === HrmsAttendanceType::CODE_LATE) {
                    $lateN++;
                } elseif ($code === HrmsAttendanceType::CODE_ABSENT) {
                    $absentN++;
                }
            }
            $present[] = $presentN;
            $late[] = $lateN;
            $absent[] = $absentN;
        }

        return self::trendSeries($labels, $present, $late, $absent, false);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<int>  $present
     * @param  list<int>  $late
     * @param  list<int>  $absent
     * @return array{labels: list<string>, series: list<array{name: string, data: list<int>, color: string}>, binary: bool}
     */
    private static function trendSeries(array $labels, array $present, array $late, array $absent, bool $binary): array
    {
        return [
            'labels' => $labels,
            'binary' => $binary,
            'series' => [
                [
                    'name' => __('Present'),
                    'data' => $present,
                    'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::PRESENT),
                ],
                [
                    'name' => __('Late'),
                    'data' => $late,
                    'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::LATE),
                ],
                [
                    'name' => __('Absent'),
                    'data' => $absent,
                    'color' => HrmsAttendanceStatuses::chartColorFor(HrmsAttendanceStatuses::ABSENT),
                ],
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function periodBounds(mixed $from, mixed $to, int $defaultLookbackDays): array
    {
        $end = self::coercePeriodDay($to) ?? now()->startOfDay();
        $start = self::coercePeriodDay($from) ?? $end->copy()->subDays($defaultLookbackDays);
        if ($start->gt($end)) {
            [$start, $end] = [$end->copy(), $start->copy()];
        }

        return [$start->startOfDay(), $end->startOfDay()];
    }

    private static function coercePeriodDay(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Leave remaining vs used for vertical stacked bars + SUMMARY totals
     * (registry Integrated Assessment Overview pattern).
     *
     * @return array{
     *     labels: list<string>,
     *     fullNames: list<string>,
     *     remaining: list<int>,
     *     used: list<int>,
     *     colors: list<string>,
     *     totals: array{remaining: int, used: int}
     * }
     */
    public static function leaveBalanceChartData(int $employeeId, ?int $year = null): array
    {
        $year ??= (int) now()->year;
        app(HrmsLeaveBalanceService::class)->ensureBalancesForEmployeeYear($employeeId, $year);

        $palette = ['#4B62BE', '#22c55e', '#f59e0b', '#ef4444', '#14b8a6', '#8b5cf6'];
        $labels = [];
        $fullNames = [];
        $remaining = [];
        $used = [];
        $colors = [];

        $rows = HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('year', $year)
            ->with('leaveType')
            ->orderBy('leaveTypeId')
            ->get();

        foreach ($rows as $index => $balance) {
            $total = (int) $balance->totalDays;
            $usedDays = (int) $balance->usedDays;
            $remain = $balance->remainingDays !== null
                ? (int) $balance->remainingDays
                : max(0, $total - $usedDays);

            $type = $balance->leaveType;
            $fullName = (string) ($type?->name ?? '—');
            $labels[] = HrmsLeaveNature::chartShortLabel($type);
            $fullNames[] = $fullName !== '' ? $fullName : '—';
            $remaining[] = $remain;
            $used[] = $usedDays;
            $colors[] = $palette[$index % count($palette)];
        }

        return [
            'labels' => $labels,
            'fullNames' => $fullNames,
            'remaining' => $remaining,
            'used' => $used,
            'colors' => $colors,
            'totals' => [
                'remaining' => (int) array_sum($remaining),
                'used' => (int) array_sum($used),
            ],
        ];
    }

    public static function dashboardMetrics(int $employeeId): array
    {
        $today = now()->toDateString();
        $leave = HrmsLeaveRequest::query()->where('employeeId', $employeeId);
        $attendance = HrmsAttendance::query()->where('employeeId', $employeeId);

        $last30Start = now()->subDays(29)->toDateString();
        $logs30 = (clone $attendance)
            ->with('attendanceType')
            ->whereBetween('attendanceDate', [$last30Start, $today])
            ->get();

        return [
            'leaveRecords' => (int) (clone $leave)->where('status', 'approved')->count(),
            'onLeaveToday' => (int) (clone $leave)
                ->where('status', 'approved')
                ->whereDate('startDate', '<=', $today)
                ->whereDate('endDate', '>=', $today)
                ->count(),
            'presentDays' => $logs30->filter(fn (HrmsAttendance $a) => self::isAttendedStatus(self::attendanceCode($a)))->count(),
            'lateDays' => $logs30->filter(fn (HrmsAttendance $a) => self::attendanceCode($a) === HrmsAttendanceType::CODE_LATE)->count(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recentLeaveRows(int $employeeId, int $limit = 4, mixed $from = null, mixed $to = null): array
    {
        $query = HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->with('leaveType');

        $start = self::coercePeriodDay($from);
        $end = self::coercePeriodDay($to);
        if ($start && $end) {
            $query
                ->whereDate('endDate', '>=', $start->toDateString())
                ->whereDate('startDate', '<=', $end->toDateString());
        }

        return $query
            ->orderByDesc('startDate')
            ->limit($limit)
            ->get()
            ->map(fn (HrmsLeaveRequest $r): array => self::mapLeaveRow($r))
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function leaveRows(int $employeeId, int $limit = 50): array
    {
        return HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->with('leaveType')
            ->orderByDesc('createdAt')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (HrmsLeaveRequest $r): array => self::mapLeaveRow($r))
            ->all();
    }

    /**
     * @return array{today: string, todaySub: string, rate7: int, rate7Sub: string, rate30: int, rate30Sub: string}
     */
    public static function attendanceSummary(int $employeeId): array
    {
        $today = now()->toDateString();
        $all = HrmsAttendance::query()
            ->with('attendanceType')
            ->where('employeeId', $employeeId)
            ->orderByDesc('attendanceDate')
            ->get();

        $todayRow = $all->firstWhere(fn (HrmsAttendance $a) => $a->attendanceDate?->format('Y-m-d') === $today);
        $last7 = self::logsInRange($all, now()->subDays(6)->toDateString(), $today);
        $last30 = self::logsInRange($all, now()->subDays(29)->toDateString(), $today);

        $rate7 = self::attendanceRatePercent($last7);
        $rate30 = self::attendanceRatePercent($last30);
        $attended7 = $last7->filter(fn (HrmsAttendance $a) => self::isAttendedStatus(self::attendanceCode($a)))->count();
        $attended30 = $last30->filter(fn (HrmsAttendance $a) => self::isAttendedStatus(self::attendanceCode($a)))->count();

        return [
            'today' => $todayRow ? $todayRow->statusLabel() : __('No punch'),
            'todaySub' => $todayRow
                ? self::formatAttendanceTimes($todayRow)
                : __('No punch recorded'),
            'rate7' => $rate7,
            'rate7Sub' => __(':n of :d days attended', ['n' => $attended7, 'd' => max(1, $last7->count())]),
            'rate30' => $rate30,
            'rate30Sub' => __(':n of :d days attended', ['n' => $attended30, 'd' => max(1, $last30->count())]),
        ];
    }

    /** Attendance statuses shown on the employee self-service portal. */
    public const ESS_ATTENDANCE_STATUSES = ['present', 'absent', 'late'];

    /**
     * @return list<array<string, mixed>>
     */
    public static function attendanceLogRows(
        int $employeeId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $statusFilter = null,
        ?string $search = null,
        ?string $designationFilter = null,
        ?string $wingFilter = null,
    ): array {
        $query = HrmsAttendance::query()
            ->with([
                'attendanceType',
                'employee:id,fullName,designationId,orgWingId',
                'employee.designation:id,name',
                'employee.orgWing:id,departmentId',
                'employee.orgWing.department:id,name',
            ])
            ->where('employeeId', $employeeId)
            ->orderByDesc('attendanceDate');

        if (filled($dateFrom)) {
            $query->where('attendanceDate', '>=', $dateFrom);
        }
        if (filled($dateTo)) {
            $query->where('attendanceDate', '<=', $dateTo);
        }
        if (filled($statusFilter) && ! in_array($statusFilter, ['', 'all'], true)) {
            if (ctype_digit((string) $statusFilter)) {
                $query->where('attendanceTypeId', (int) $statusFilter);
            } else {
                $typeId = HrmsAttendanceStatuses::idForName($statusFilter)
                    ?? HrmsAttendanceStatuses::idForCode(strtolower((string) $statusFilter));
                if ($typeId) {
                    $query->where('attendanceTypeId', $typeId);
                }
            }
        }

        if (filled($designationFilter) && $designationFilter !== '') {
            $designationId = (int) $designationFilter;
            $matchingIds = \App\Models\HrmsDesignation::query()
                ->whereKey($designationId)
                ->get(['id', 'name'])
                ->flatMap(function ($selected) {
                    return \App\Models\HrmsDesignation::query()
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $selected->name))])
                        ->pluck('id');
                })
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($matchingIds === []) {
                $matchingIds = [$designationId];
            }

            $employeeTable = (new HrmsEmployee)->getTable();
            $query->whereIn('employeeId', function ($sub) use ($employeeTable, $matchingIds): void {
                $sub->select('id')
                    ->from($employeeTable)
                    ->whereIn('designationId', $matchingIds);
            });
        }

        if (filled($wingFilter) && $wingFilter !== '') {
            $wingId = (int) $wingFilter;
            $employeeTable = (new HrmsEmployee)->getTable();
            $query->whereIn('employeeId', function ($sub) use ($employeeTable, $wingId): void {
                $sub->select('id')
                    ->from($employeeTable)
                    ->where('orgWingId', $wingId);
            });
        }

        if (filled($search)) {
            $like = '%'.trim((string) $search).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('employeeName', 'LIKE', $like)
                    ->orWhere('employeeTitle', 'LIKE', $like)
                    ->orWhere('wing', 'LIKE', $like)
                    ->orWhereHas('employee', function ($employeeQuery) use ($like): void {
                        $employeeQuery->where('fullName', 'LIKE', $like)
                            ->orWhere('employeeCode', 'LIKE', $like)
                            ->orWhere('email', 'LIKE', $like);
                    });
            });
        }

        $rows = $query->limit(500)->get();

        return $rows->values()->map(fn (HrmsAttendance $a): array => [
            'name' => $a->employeeName ?: ($a->employee?->full_name ?? '—'),
            'designation' => $a->displayDesignation() ?: '—',
            'wing' => $a->displayWing() ?: '—',
            'date' => $a->attendanceDate?->format('d-m-Y') ?? '—',
            'checkIn' => self::formatTimeAmPm($a->checkInTime),
            'checkOut' => self::formatTimeAmPm($a->checkOutTime),
            'hours' => $a->totalHours !== null ? (string) $a->totalHours : '—',
            'status' => strtolower((string) ($a->attendanceType?->code ?? '')),
            'statusLabel' => $a->statusLabel(),
            'source' => filled($a->markedBy) ? __('HR') : __('System'),
            'note' => filled($a->checkInNote) ? (string) $a->checkInNote : '—',
        ])->all();
    }

    /**
     * @return array{workingDays: int, presentDays: int, absentDays: int}
     */
    public static function employeeMonthlyAttendanceSummary(int $employeeId, string $dateFrom, string $dateTo): array
    {
        $service = app(HrmsAttendanceReportService::class);
        $workingDays = $service->countWeekdaysInRange($dateFrom, $dateTo);
        $presentTypeIds = array_values(array_filter([
            HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_PRESENT),
            HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_LATE),
        ]));
        $presentDays = (int) HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->whereDate('attendanceDate', '>=', $dateFrom)
            ->whereDate('attendanceDate', '<=', $dateTo)
            ->when(
                $presentTypeIds !== [],
                fn ($q) => $q->whereIn('attendanceTypeId', $presentTypeIds),
                fn ($q) => $q->whereRaw('0 = 1'),
            )
            ->count();

        return [
            'workingDays' => $workingDays,
            'presentDays' => $presentDays,
            'absentDays' => max(0, $workingDays - $presentDays),
        ];
    }

    public static function attendanceStatusBadgeClass(string $status): string
    {
        return match (strtolower(trim($status))) {
            'present' => 'bg-success/10 text-success',
            'late' => 'bg-warning/10 text-warning',
            'absent' => 'bg-danger/10 text-danger',
            default => 'bg-primary/10 text-primary',
        };
    }

    public static function leaveStatusBadgeClass(string $status): string
    {
        return match ($status) {
            'approved' => 'bg-success/10 text-success',
            'pending' => 'bg-warning/10 text-warning',
            'rejected' => 'bg-danger/10 text-danger',
            'cancelled' => 'bg-secondary/10 text-secondary',
            default => 'bg-primary/10 text-primary',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapLeaveRow(HrmsLeaveRequest $r): array
    {
        return [
            'typeName' => (string) ($r->leaveType?->name ?? '—'),
            'startDate' => $r->startDate?->format('Y-m-d'),
            'endDate' => $r->endDate?->format('Y-m-d'),
            'dateRange' => $r->displayDateRange(),
            'totalDays' => (int) $r->totalDays,
            'reason' => $r->displayReason(),
            'attachmentFileName' => $r->attachmentFileName,
            'recordedAt' => $r->createdAt?->format('Y-m-d'),
            'recordedByName' => $r->displayRecordedByName(),
            'status' => (string) $r->status,
        ];
    }

    /**
     * @param  Collection<int, HrmsAttendance>  $logs
     */
    private static function logsInRange(Collection $logs, string $from, string $to): Collection
    {
        return $logs->filter(function (HrmsAttendance $a) use ($from, $to): bool {
            $d = $a->attendanceDate?->format('Y-m-d');

            return $d !== null && $d >= $from && $d <= $to;
        })->values();
    }

    /**
     * @param  Collection<int, HrmsAttendance>  $logs
     */
    private static function attendanceRatePercent(Collection $logs): int
    {
        if ($logs->isEmpty()) {
            return 0;
        }

        $attended = $logs->filter(fn (HrmsAttendance $a) => self::isAttendedStatus(self::attendanceCode($a)))->count();

        return (int) round(($attended / $logs->count()) * 100);
    }

    private static function attendanceCode(HrmsAttendance $row): string
    {
        return strtolower((string) ($row->attendanceType?->code ?? ''));
    }

    private static function isAttendedStatus(string $status): bool
    {
        return in_array($status, [
            HrmsAttendanceType::CODE_PRESENT,
            HrmsAttendanceType::CODE_LATE,
        ], true);
    }

    private static function formatAttendanceTimes(HrmsAttendance $row): string
    {
        $in = self::formatTime($row->checkInTime);
        $out = self::formatTime($row->checkOutTime);
        $hours = $row->totalHours !== null ? $row->totalHours.'h' : '';

        return trim($in.' – '.$out.($hours !== '' ? ' · '.$hours : ''));
    }

    private static function formatTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if ($value instanceof Carbon) {
            return $value->format('H:i');
        }

        return substr((string) $value, 0, 5);
    }

    /** Same display as admin attendance list (g:i A). */
    private static function formatTimeAmPm(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        try {
            if ($value instanceof Carbon) {
                return $value->format('g:i A');
            }

            return Carbon::parse((string) $value)->format('g:i A');
        } catch (\Throwable) {
            return self::formatTime($value);
        }
    }
}
