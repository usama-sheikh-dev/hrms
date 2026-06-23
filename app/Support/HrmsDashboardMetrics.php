<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeOnboarding;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsTrainingEnrollment;
use App\Models\HrmsTrainingProgram;
use App\Models\HrmsTrainingSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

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
     *     openPositions: int,
     *     applicationsTotal: int,
     *     applicationsThisMonth: int
     * }
     */
    public static function jobsSummary(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $monthStart = $on->copy()->startOfMonth();
        $monthEnd = $on->copy()->endOfMonth();

        $jobs = HrmsJob::query();
        $applications = HrmsJobApplication::query();

        return [
            'open' => (clone $jobs)->where('status', 'open')->count(),
            'draft' => (clone $jobs)->where('status', 'draft')->count(),
            'closed' => (clone $jobs)->where('status', 'closed')->count(),
            'onHold' => (clone $jobs)->where('status', 'on_hold')->count(),
            'openPositions' => (int) (clone $jobs)->where('status', 'open')->sum('positionsCount'),
            'applicationsTotal' => (clone $applications)->count(),
            'applicationsThisMonth' => (clone $applications)
                ->whereBetween('appliedAt', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
                ->count(),
        ];
    }

    /**
     * @return array{
     *     activePrograms: int,
     *     sessionsToday: int,
     *     sessionsThisMonth: int,
     *     totalEnrollments: int,
     *     assignedEnrollments: int,
     *     inProgressEnrollments: int,
     *     completedEnrollments: int
     * }
     */
    public static function trainingSummary(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $date = $on->format('Y-m-d');
        $monthStart = $on->copy()->startOfMonth();
        $monthEnd = $on->copy()->endOfMonth();

        $enrollments = HrmsTrainingEnrollment::query()->where('status', '!=', 'dropped');

        return [
            'activePrograms' => HrmsTrainingProgram::query()->where('status', 'active')->count(),
            'sessionsToday' => HrmsTrainingSession::query()
                ->whereDate('sessionDate', $date)
                ->where('status', 'scheduled')
                ->count(),
            'sessionsThisMonth' => HrmsTrainingSession::query()
                ->whereBetween('sessionDate', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
                ->whereIn('status', ['scheduled', 'completed'])
                ->count(),
            'totalEnrollments' => (clone $enrollments)->count(),
            'assignedEnrollments' => (clone $enrollments)->where('status', 'assigned')->count(),
            'inProgressEnrollments' => (clone $enrollments)->where('status', 'in_progress')->count(),
            'completedEnrollments' => (clone $enrollments)->where('status', 'completed')->count(),
        ];
    }

    /**
     * Top-row overview cards (employees, jobs, new hires, programs).
     *
     * @return array{
     *     employeesTotal: int,
     *     employeesActive: int,
     *     employeesInactive: int,
     *     jobsTotal: int,
     *     jobsPublished: int,
     *     jobsDraft: int,
     *     newEmployees30: int,
     *     programsTotal: int,
     *     programsActive: int,
     *     programsInactive: int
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

        $programs = HrmsTrainingProgram::query();
        $programsActive = (clone $programs)->where('status', 'active')->count();
        $programsInactive = (clone $programs)->where('status', 'inactive')->count();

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
            'programsTotal' => $programsActive + $programsInactive,
            'programsActive' => $programsActive,
            'programsInactive' => $programsInactive,
        ];
    }

    /**
     * @return array{pendingLeave: int, pendingOnboarding: int, employeesMissingDocuments: int}
     */
    public static function pendingActions(): array
    {
        return [
            'pendingLeave' => HrmsLeaveRequest::query()->where('status', 'pending')->count(),
            'pendingOnboarding' => HrmsEmployeeOnboarding::query()->where('status', 'pending')->count(),
            'employeesMissingDocuments' => HrmsEmployee::query()->active()->whereDoesntHave('documents')->count(),
        ];
    }

    /**
     * Active employee counts grouped by type of appointment (same options as create employee form).
     *
     * @return array{labels: list<string>, fullLabels: list<string>, values: list<int>}
     */
    public static function employeesByAppointmentType(): array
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
     * Present / absent counts per calendar month for the last six months (including current).
     *
     * @return array{labels: list<string>, present: list<int>, absent: list<int>}
     */
    public static function attendanceMonthlyTrends(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $startMonth = $on->copy()->subMonths(5)->startOfMonth();
        $endMonth = $on->copy()->endOfMonth();

        $aggregated = HrmsAttendance::query()
            ->whereDate('attendanceDate', '>=', $startMonth->format('Y-m-d'))
            ->whereDate('attendanceDate', '<=', $endMonth->format('Y-m-d'))
            ->whereIn('status', ['present', 'absent'])
            ->selectRaw('attendanceDate as day, status, COUNT(*) as aggregate')
            ->groupBy('attendanceDate', 'status')
            ->get();

        $byMonth = [];
        foreach ($aggregated as $row) {
            $monthKey = Carbon::parse((string) $row->day)->format('Y-m');
            $status = (string) $row->status;
            $byMonth[$monthKey][$status] = ($byMonth[$monthKey][$status] ?? 0) + (int) $row->aggregate;
        }

        $labels = [];
        $present = [];
        $absent = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $labels[] = $month->format('M Y');
            $present[] = $byMonth[$key]['present'] ?? 0;
            $absent[] = $byMonth[$key]['absent'] ?? 0;
        }

        return [
            'labels' => $labels,
            'present' => $present,
            'absent' => $absent,
        ];
    }

    /**
     * @return array{labels: list<string>, present: list<int>, absent: list<int>, late: list<int>}
     */
    public static function attendanceTrends(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $from = $on->copy()->subDays(29);

        $aggregated = HrmsAttendance::query()
            ->whereDate('attendanceDate', '>=', $from->format('Y-m-d'))
            ->whereDate('attendanceDate', '<=', $on->format('Y-m-d'))
            ->selectRaw('attendanceDate as day, status, COUNT(*) as aggregate')
            ->groupBy('attendanceDate', 'status')
            ->get();

        $byDay = [];
        foreach ($aggregated as $row) {
            $day = Carbon::parse((string) $row->day)->format('Y-m-d');
            $byDay[$day][(string) $row->status] = (int) $row->aggregate;
        }

        $labels = [];
        $present = [];
        $absent = [];
        $late = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('M j');
            $present[] = $byDay[$key]['present'] ?? 0;
            $absent[] = $byDay[$key]['absent'] ?? 0;
            $late[] = $byDay[$key]['late'] ?? 0;
        }

        return [
            'labels' => $labels,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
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
