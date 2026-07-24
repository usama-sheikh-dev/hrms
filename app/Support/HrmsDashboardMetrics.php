<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsJob;
use App\Models\HrmsLeaveRequest;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsBudgetCalculator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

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
            'presentToday' => (clone $attendanceToday)
                ->whereNotIn('status', ['Absent', 'absent'])
                ->where('status', '!=', '')
                ->count(),
            'absentToday' => (clone $attendanceToday)->whereIn('status', ['Absent', 'absent'])->count(),
            'lateToday' => (clone $attendanceToday)->whereIn('status', ['Late', 'late', 'Too Late'])->count(),
            'halfDayToday' => (clone $attendanceToday)->whereIn('status', ['half_day', 'Half Day'])->count(),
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

    /**
     * @return array{
     *     active: int,
     *     inactive: int,
     *     suspended: int,
     *     resigned: int,
     *     joinedThisMonth: int
     * }
     */
    public static function employeeSummary(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $monthStart = $on->copy()->startOfMonth();
        $monthEnd = $on->copy()->endOfMonth();

        $all = HrmsEmployee::query();

        return [
            'active' => (clone $all)->active()->count(),
            'inactive' => (clone $all)->where('status', 'inactive')->count(),
            'suspended' => (clone $all)->where('status', 'suspended')->count(),
            'resigned' => (clone $all)->where('status', 'resigned')->count(),
            'joinedThisMonth' => (clone $all)->active()
                ->whereBetween('joiningDate', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
                ->count(),
        ];
    }

    /**
     * @return array{
     *     open: int,
     *     draft: int,
     *     closed: int,
     *     onHold: int,
     *     openPositions: int
     * }
     */
    public static function jobsSummary(?Carbon $on = null): array
    {
        $jobs = HrmsJob::query();

        return [
            'open' => (clone $jobs)->where('status', 'open')->count(),
            'draft' => (clone $jobs)->where('status', 'draft')->count(),
            'closed' => (clone $jobs)->where('status', 'closed')->count(),
            'onHold' => (clone $jobs)->where('status', 'on_hold')->count(),
            'openPositions' => (int) (clone $jobs)->where('status', 'open')->sum('positionsCount'),
        ];
    }

    /**
     * Top-row overview cards (employees, jobs, new hires).
     *
     * @return array{
     *     employeesTotal: int,
     *     employeesActive: int,
     *     employeesInactive: int,
     *     jobsTotal: int,
     *     jobsPublished: int,
     *     jobsDraft: int,
     *     newEmployees30: int,
     * }
     */
    public static function overviewSummary(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $thirtyDaysAgo = $on->copy()->subDays(30);

        $employees = HrmsEmployee::query();
        $employeesActive = (clone $employees)->active()->count();
        $employeesInactive = (clone $employees)->where(function (Builder $query): void {
            $query->where('isActive', false)
                ->orWhere('status', '!=', 'active');
        })->count();

        $jobs = HrmsJob::query();
        $jobsPublished = (clone $jobs)->where('status', 'open')->count();
        $jobsDraft = (clone $jobs)->where('status', 'draft')->count();

        return [
            'employeesTotal' => $employeesActive + $employeesInactive,
            'employeesActive' => $employeesActive,
            'employeesInactive' => $employeesInactive,
            'jobsTotal' => $jobsPublished + $jobsDraft,
            'jobsPublished' => $jobsPublished,
            'jobsDraft' => $jobsDraft,
            'newEmployees30' => (clone $employees)
                ->whereDate('joiningDate', '>=', $thirtyDaysAgo->format('Y-m-d'))
                ->whereDate('joiningDate', '<=', $on->format('Y-m-d'))
                ->count(),
        ];
    }

    /**
     * @return array{pendingLeave: int, employeesMissingDocuments: int}
     */
    public static function pendingActions(): array
    {
        return [
            'pendingLeave' => HrmsLeaveRequest::query()->where('status', 'pending')->count(),
            'employeesMissingDocuments' => HrmsEmployee::query()->active()->whereDoesntHave('documents')->count(),
        ];
    }

    /**
     * Active employee counts grouped by type of appointment (same options as create employee form).
     *
     * @return array{labels: list<string>, fullLabels: list<string>, values: list<int>}
     */
    public static function employeesByEmployeeType(): array
    {
        $types = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        if ($types->isEmpty()) {
            return ['labels' => [], 'fullLabels' => [], 'values' => []];
        }

        $counts = HrmsEmployee::query()
            ->selectRaw('employeeTypeId, COUNT(*) as aggregate')
            ->whereIn('employeeTypeId', $types->pluck('id'))
            ->groupBy('employeeTypeId')
            ->pluck('aggregate', 'employeeTypeId');

        $labels = [];
        $fullLabels = [];
        $values = [];

        foreach ($types as $type) {
            $labels[] = $type->chartLabel;
            $fullLabels[] = $type->formLabel;
            $values[] = (int) ($counts[$type->id] ?? 0);
        }

        return [
            'labels' => $labels,
            'fullLabels' => $fullLabels,
            'values' => $values,
        ];
    }

    /**
     * Sheet status counts per calendar month for the last six months (including current).
     *
     * @return array{
     *     labels: list<string>,
     *     series: list<array{name: string, data: list<int>, color: string}>
     * }
     */
    public static function attendanceMonthlyTrends(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $startMonth = $on->copy()->subMonths(5)->startOfMonth();
        $endMonth = $on->copy()->endOfMonth();

        $statusSelects = array_map(
            static fn (string $status): string => HrmsAttendanceStatuses::sqlCountCaseForStatus($status),
            HrmsAttendanceStatuses::SHEET_STATUSES,
        );

        $aggregated = HrmsAttendance::query()
            ->whereDate('attendanceDate', '>=', $startMonth->format('Y-m-d'))
            ->whereDate('attendanceDate', '<=', $endMonth->format('Y-m-d'))
            ->selectRaw("DATE_FORMAT(attendanceDate, '%Y-%m') as month_key")
            ->selectRaw(implode(', ', $statusSelects))
            ->groupBy('month_key')
            ->get()
            ->keyBy('month_key');

        $labels = [];
        $series = [];

        foreach (HrmsAttendanceStatuses::SHEET_STATUSES as $status) {
            $series[] = [
                'name' => $status,
                'data' => [],
                'color' => HrmsAttendanceStatuses::chartColorFor($status),
            ];
        }

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $row = $aggregated->get($key);

            $labels[] = $month->format('M Y');

            foreach (HrmsAttendanceStatuses::SHEET_STATUSES as $index => $status) {
                $alias = HrmsAttendanceStatuses::chartColumnAlias($status);
                $series[$index]['data'][] = (int) ($row?->{$alias} ?? 0);
            }
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    /**
     * @return array{labels: list<string>, present: list<int>, absent: list<int>, late: list<int>}
     */
    public static function attendanceTrends(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $from = $on->copy()->subDays(29);

        $absentCase = HrmsAttendanceStatuses::dashboardAbsentSqlCase();
        $presentCase = HrmsAttendanceStatuses::dashboardPresentSqlCase();

        $aggregated = HrmsAttendance::query()
            ->whereDate('attendanceDate', '>=', $from->format('Y-m-d'))
            ->whereDate('attendanceDate', '<=', $on->format('Y-m-d'))
            ->selectRaw('attendanceDate as day')
            ->selectRaw("SUM({$absentCase}) as absent_count")
            ->selectRaw("SUM({$presentCase}) as present_count")
            ->selectRaw("SUM(CASE WHEN LOWER(status) IN ('late', 'too late') OR status IN ('Late', 'Too Late') THEN 1 ELSE 0 END) as late_count")
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row): string => Carbon::parse((string) $row->day)->format('Y-m-d'));

        $labels = [];
        $present = [];
        $absent = [];
        $late = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $row = $aggregated->get($key);

            $labels[] = $day->format('M j');
            $present[] = (int) ($row->present_count ?? 0);
            $absent[] = (int) ($row->absent_count ?? 0);
            $late[] = (int) ($row->late_count ?? 0);
        }

        return [
            'labels' => $labels,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
        ];
    }

    /**
     * Dashboard totals for House Requisition and Medical Reimbursement calculators.
     *
     * @return array{
     *     houseTotal: float,
     *     houseBudget: float,
     *     houseBalance: float,
     *     houseCount: int,
     *     medicalTotal: float,
     *     medicalBudget: float,
     *     medicalBalance: float,
     *     medicalCount: int,
     * }
     */
    public static function houseMedicalTotals(): array
    {
        $empty = [
            'houseTotal' => 0.0,
            'houseBudget' => 0.0,
            'houseBalance' => 0.0,
            'houseCount' => 0,
            'medicalTotal' => 0.0,
            'medicalBudget' => 0.0,
            'medicalBalance' => 0.0,
            'medicalCount' => 0,
        ];

        if (! Schema::hasTable('hrms_employee_house_requisitions')
            || ! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            return $empty;
        }

        $house = HrmsEmployeeHouseRequisition::query()
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(expenditure), 0) as total_expenditure')
            ->selectRaw('COALESCE(SUM(amountPaidForThePeriod), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(budgetAllocatedForTheFy), 0) as total_budget')
            ->selectRaw('COALESCE(SUM(balance), 0) as total_balance')
            ->first();

        $medical = HrmsEmployeeMedicalReimbursement::query()
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(budgetAllocatedForTheFy), 0) as total_budget')
            ->selectRaw('COALESCE(SUM(balance), 0) as total_balance')
            ->first();

        $houseExpenditure = (float) ($house->total_expenditure ?? 0);
        $housePaid = (float) ($house->total_paid ?? 0);

        return [
            // Prefer recorded expenditure; fall back to amount paid for hired cases.
            'houseTotal' => $houseExpenditure > 0 ? $houseExpenditure : $housePaid,
            'houseBudget' => (float) ($house->total_budget ?? 0),
            'houseBalance' => (float) ($house->total_balance ?? 0),
            'houseCount' => (int) ($house->aggregate_count ?? 0),
            'medicalTotal' => (float) ($medical->total_amount ?? 0),
            'medicalBudget' => (float) ($medical->total_budget ?? 0),
            'medicalBalance' => (float) ($medical->total_balance ?? 0),
            'medicalCount' => (int) ($medical->aggregate_count ?? 0),
        ];
    }

    /**
     * Sanctioned strength from hrms_posts (falls back to Master Data snapshot).
     *
     * @return array<string, mixed>
     */
    public static function sanctionedStrengthDataCheck(): array
    {
        return \App\Services\Hrms\HrmsSanctionedStrengthService::dataset();
    }
}
