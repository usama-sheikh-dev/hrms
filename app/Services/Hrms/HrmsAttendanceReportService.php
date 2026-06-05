<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only attendance analytics — queries stored attendance rows only.
 */
final class HrmsAttendanceReportService
{
    /** @var list<string> */
    private const STATUS_KEYS = ['present', 'absent', 'late', 'half_day', 'on_leave'];

    public function countWeekdaysInRange(string $dateFrom, string $dateTo): int
    {
        $start = Carbon::parse($dateFrom)->startOfDay();
        $end = Carbon::parse($dateTo)->startOfDay();

        if ($end->lt($start)) {
            return 0;
        }

        $count = 0;
        foreach (CarbonPeriod::create($start, $end) as $day) {
            if (! $day->isWeekend()) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int}
     */
    public function summarizeEmployee(int $workingDays, int $presentDays, int $onLeaveDays): array
    {
        return [
            'workingDays' => $workingDays,
            'presentDays' => $presentDays,
            'onLeaveDays' => $onLeaveDays,
            'absentDays' => max(0, $workingDays - $presentDays - $onLeaveDays),
        ];
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    public function employeeSummaryQuery(string $dateFrom, string $dateTo): Builder
    {
        return HrmsEmployee::query()
            ->where('isActive', true)
            ->withCount([
                'attendances as presentDaysCount' => function (Builder $query) use ($dateFrom, $dateTo): void {
                    $query->whereDate('attendanceDate', '>=', $dateFrom)
                        ->whereDate('attendanceDate', '<=', $dateTo)
                        ->whereIn('status', ['present', 'late', 'half_day']);
                },
                'attendances as onLeaveDaysCount' => function (Builder $query) use ($dateFrom, $dateTo): void {
                    $query->whereDate('attendanceDate', '>=', $dateFrom)
                        ->whereDate('attendanceDate', '<=', $dateTo)
                        ->where('status', 'on_leave');
                },
            ]);
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function dayRecordsForEmployee(int $employeeId, string $dateFrom, string $dateTo): Collection
    {
        return HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->whereDate('attendanceDate', '>=', $dateFrom)
            ->whereDate('attendanceDate', '<=', $dateTo)
            ->orderBy('attendanceDate')
            ->get();
    }

    /**
     * @return array{date: string, counts: array<string, int>, totalRecords: int, missingCheckOut: int}
     */
    public function dailySummary(string $dateYmd): array
    {
        $base = HrmsAttendance::query()->whereDate('attendanceDate', $dateYmd);

        $counts = $this->emptyStatusCounts();
        foreach (self::STATUS_KEYS as $status) {
            $counts[$status] = (clone $base)->where('status', $status)->count();
        }

        return [
            'date' => $dateYmd,
            'counts' => $counts,
            'totalRecords' => (clone $base)->count(),
            'missingCheckOut' => (clone $base)
                ->whereNotNull('checkInTime')
                ->whereNull('checkOutTime')
                ->count(),
        ];
    }

    /**
     * @return array{employeeId: int, year: int, month: int, counts: array<string, int>}
     */
    public function monthlySummaryForEmployee(int $employeeId, int $year, int $month): array
    {
        $base = HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->whereYear('attendanceDate', $year)
            ->whereMonth('attendanceDate', $month);

        $counts = $this->emptyStatusCounts();
        foreach (self::STATUS_KEYS as $status) {
            $counts[$status] = (clone $base)->where('status', $status)->count();
        }

        return [
            'employeeId' => $employeeId,
            'year' => $year,
            'month' => $month,
            'counts' => $counts,
        ];
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function lateArrivals(string $dateFrom, string $dateTo): Collection
    {
        return HrmsAttendance::query()
            ->with(['employee'])
            ->where('status', 'late')
            ->whereDate('attendanceDate', '>=', $dateFrom)
            ->whereDate('attendanceDate', '<=', $dateTo)
            ->orderByDesc('attendanceDate')
            ->orderBy('employeeId')
            ->get();
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function absenteeReport(string $dateFrom, string $dateTo): Collection
    {
        return HrmsAttendance::query()
            ->with(['employee'])
            ->where('status', 'absent')
            ->whereDate('attendanceDate', '>=', $dateFrom)
            ->whereDate('attendanceDate', '<=', $dateTo)
            ->orderByDesc('attendanceDate')
            ->orderBy('employeeId')
            ->get();
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function missingCheckOut(?string $dateYmd, ?string $dateFrom, ?string $dateTo): Collection
    {
        $query = HrmsAttendance::query()
            ->with(['employee'])
            ->whereNotNull('checkInTime')
            ->whereNull('checkOutTime');

        if ($dateYmd !== null) {
            $query->whereDate('attendanceDate', $dateYmd);
        } elseif ($dateFrom !== null && $dateTo !== null) {
            $query->whereDate('attendanceDate', '>=', $dateFrom)
                ->whereDate('attendanceDate', '<=', $dateTo);
        } else {
            $query->whereDate('attendanceDate', Carbon::today());
        }

        return $query->orderByDesc('attendanceDate')->orderBy('employeeId')->get();
    }

    /**
     * @return array<string, int>
     */
    private function emptyStatusCounts(): array
    {
        return array_fill_keys(self::STATUS_KEYS, 0);
    }
}
