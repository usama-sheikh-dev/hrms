<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsAttendance;
use App\Models\HrmsAttendanceType;
use App\Models\HrmsEmployee;
use App\Support\HrmsAttendanceStatuses;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only attendance analytics.
 */
final class HrmsAttendanceReportService
{
    /** @var list<string> */
    private const STATUS_KEYS = ['present', 'absent', 'late'];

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
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int, attendancePercent: float}
     */
    public function summarizeEmployee(int $totalDays, int $presentDays, int $absentDays, int $onLeaveDays = 0): array
    {
        return [
            'workingDays' => $totalDays,
            'presentDays' => $presentDays,
            'onLeaveDays' => $onLeaveDays,
            'absentDays' => $absentDays,
            'attendancePercent' => $totalDays > 0
                ? round(($presentDays / $totalDays) * 100, 1)
                : 0.0,
        ];
    }

    /**
     * Active employees with attendance counts taken only from hrms_attendance rows in range.
     *
     * @return Builder<HrmsEmployee>
     */
    public function employeeSummaryQuery(string $dateFrom, string $dateTo): Builder
    {
        $presentIds = array_values(array_filter([
            HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_PRESENT),
            HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_LATE),
        ]));
        $absentId = HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_ABSENT);

        return HrmsEmployee::query()
            ->where('isActive', true)
            ->whereHas('attendances', function (Builder $query) use ($dateFrom, $dateTo): void {
                $query->whereDate('attendanceDate', '>=', $dateFrom)
                    ->whereDate('attendanceDate', '<=', $dateTo);
            })
            ->withCount([
                'attendances as totalDaysCount' => function (Builder $query) use ($dateFrom, $dateTo): void {
                    $query->whereDate('attendanceDate', '>=', $dateFrom)
                        ->whereDate('attendanceDate', '<=', $dateTo);
                },
                'attendances as presentDaysCount' => function (Builder $query) use ($dateFrom, $dateTo, $presentIds): void {
                    $query->whereDate('attendanceDate', '>=', $dateFrom)
                        ->whereDate('attendanceDate', '<=', $dateTo)
                        ->when(
                            $presentIds !== [],
                            fn ($q) => $q->whereIn('attendanceTypeId', $presentIds),
                            fn ($q) => $q->whereRaw('0 = 1'),
                        );
                },
                'attendances as absentDaysCount' => function (Builder $query) use ($dateFrom, $dateTo, $absentId): void {
                    $query->whereDate('attendanceDate', '>=', $dateFrom)
                        ->whereDate('attendanceDate', '<=', $dateTo)
                        ->when(
                            $absentId !== null,
                            fn ($q) => $q->where('attendanceTypeId', $absentId),
                            fn ($q) => $q->whereRaw('0 = 1'),
                        );
                },
            ]);
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function dayRecordsForEmployee(int $employeeId, string $dateFrom, string $dateTo): Collection
    {
        return HrmsAttendance::query()
            ->with('attendanceType')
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
            $typeId = HrmsAttendanceStatuses::idForCode($status);
            $counts[$status] = $typeId
                ? (clone $base)->where('attendanceTypeId', $typeId)->count()
                : 0;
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
            $typeId = HrmsAttendanceStatuses::idForCode($status);
            $counts[$status] = $typeId
                ? (clone $base)->where('attendanceTypeId', $typeId)->count()
                : 0;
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
        $lateId = HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_LATE);

        return HrmsAttendance::query()
            ->with(['employee', 'attendanceType'])
            ->when($lateId, fn ($q) => $q->where('attendanceTypeId', $lateId), fn ($q) => $q->whereRaw('0 = 1'))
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
        $absentId = HrmsAttendanceStatuses::idForCode(HrmsAttendanceType::CODE_ABSENT);

        return HrmsAttendance::query()
            ->with(['employee', 'attendanceType'])
            ->when($absentId, fn ($q) => $q->where('attendanceTypeId', $absentId), fn ($q) => $q->whereRaw('0 = 1'))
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
            ->with(['employee', 'attendanceType'])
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
        $counts = [];
        foreach (self::STATUS_KEYS as $status) {
            $counts[$status] = 0;
        }

        return $counts;
    }
}
