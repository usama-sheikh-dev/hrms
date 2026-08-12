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
    public static function recentLeaveRows(int $employeeId, int $limit = 4): array
    {
        return HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->with('leaveType')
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
    ): array {
        $query = HrmsAttendance::query()
            ->with('attendanceType')
            ->where('employeeId', $employeeId)
            ->orderByDesc('attendanceDate');

        if (filled($dateFrom)) {
            $query->whereDate('attendanceDate', '>=', $dateFrom);
        }
        if (filled($dateTo)) {
            $query->whereDate('attendanceDate', '<=', $dateTo);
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

        $rows = $query->limit(500)->get();

        if (filled($search)) {
            $q = strtolower(trim($search));
            $rows = $rows->filter(function (HrmsAttendance $a) use ($q): bool {
                return str_contains(strtolower($a->attendanceDate?->format('Y-m-d') ?? ''), $q)
                    || str_contains(strtolower($a->statusLabel()), $q)
                    || str_contains(strtolower((string) ($a->checkInNote ?? '')), $q);
            });
        }

        return $rows->values()->map(fn (HrmsAttendance $a): array => [
            'date' => $a->attendanceDate?->format('Y-m-d') ?? '—',
            'checkIn' => self::formatTime($a->checkInTime),
            'checkOut' => self::formatTime($a->checkOutTime),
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
}
