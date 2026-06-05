<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Models\HrmsJob;
use App\Models\HrmsLeaveRequest;
use Carbon\Carbon;

/**
 * Read-only executive dashboard KPIs — reads stored rows only, no business logic.
 */
final class HrmsDashboardMetrics
{
    /**
     * @return array{
     *     asOf: string,
     *     totalActiveEmployees: int,
     *     presentToday: int,
     *     absentToday: int,
     *     lateToday: int,
     *     halfDayToday: int,
     *     onLeaveToday: int,
     *     pendingLeaveApprovals: int,
     *     openJobPositions: int,
     *     missingCheckOutToday: int
     * }
     */
    public static function snapshot(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $date = $on->format('Y-m-d');

        $attendanceToday = HrmsAttendance::query()->whereDate('attendanceDate', $date);

        return [
            'asOf' => $date,
            'totalActiveEmployees' => HrmsEmployee::query()->active()->count(),
            'presentToday' => (clone $attendanceToday)->where('status', 'present')->count(),
            'absentToday' => (clone $attendanceToday)->where('status', 'absent')->count(),
            'lateToday' => (clone $attendanceToday)->where('status', 'late')->count(),
            'halfDayToday' => (clone $attendanceToday)->where('status', 'half_day')->count(),
            'onLeaveToday' => self::onLeaveTodayCount($on),
            'pendingLeaveApprovals' => HrmsLeaveRequest::query()->where('status', 'pending')->count(),
            'openJobPositions' => HrmsJob::query()->where('status', 'open')->count(),
            'missingCheckOutToday' => (clone $attendanceToday)
                ->whereNotNull('checkInTime')
                ->whereNull('checkOutTime')
                ->count(),
        ];
    }

    private static function onLeaveTodayCount(Carbon $today): int
    {
        return HrmsLeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('startDate', '<=', $today)
            ->whereDate('endDate', '>=', $today)
            ->count();
    }

    /**
     * @return array{recorded30: int, manual30: int, approved30: int, onLeaveToday: int, headcount: int}
     */
    public static function leaveSummary(): array
    {
        $headcount = HrmsEmployee::query()->active()->count();

        return HrmsLeaveStats::summarize(HrmsLeaveRequest::query(), $headcount);
    }
}
