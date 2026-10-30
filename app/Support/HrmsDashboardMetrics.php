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
use App\Models\HrmsLeaveType;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsEmployeeTypeCatalog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only executive dashboard KPIs — reads stored rows only, no business logic.
 *
 * Optional `$employeeIds`:
 * - null = unrestricted (Admin / Director / AD-II), unless {@see usingPortalEmployeeScope()} is active
 * - list = scope employee-derived counts to those ids
 * - [] = zero-safe empty payloads
 *
 * Prefer {@see usingPortalEmployeeScope()} for AD-I so queries use employment-type
 * constraints instead of materializing large ID arrays.
 */
final class HrmsDashboardMetrics
{
    private static bool $portalEmployeeScope = false;

    /**
     * Run dashboard KPI callbacks with AD portal employee constraints (no ID pluck).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function usingPortalEmployeeScope(callable $callback): mixed
    {
        $previous = self::$portalEmployeeScope;
        self::$portalEmployeeScope = true;

        try {
            return $callback();
        } finally {
            self::$portalEmployeeScope = $previous;
        }
    }

    /**
     * Short-lived cache for expensive dashboard aggregates.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private static function rememberAggregate(string $bucket, array $parts, callable $callback, int $seconds = 90): mixed
    {
        $key = 'hrms.dash.'.$bucket.'.'.md5((string) json_encode([
            'portal' => self::$portalEmployeeScope,
            'types' => HrmsAdPortalAccess::managedEmploymentTypeCodes(),
            'parts' => $parts,
        ]));

        return Cache::remember($key, $seconds, $callback);
    }

    /**
     * @param  list<int>|null  $employeeIds
     * @return list<int>|string|null|array{}
     */
    private static function employeeIdsCachePart(?array $employeeIds): array|string|null
    {
        if ($employeeIds === null) {
            return null;
        }

        if ($employeeIds === []) {
            return [];
        }

        $sorted = $employeeIds;
        sort($sorted);

        return count($sorted) > 40 ? 'n:'.count($sorted).':'.md5(implode(',', $sorted)) : $sorted;
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function constrainEmployeesQuery(Builder $query, ?array $employeeIds): Builder
    {
        if (self::$portalEmployeeScope) {
            return HrmsAdPortalAccess::constrainEmployeesQuery($query);
        }

        if ($employeeIds === null) {
            return $query;
        }

        if ($employeeIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->getTable().'.id', $employeeIds);
    }

    /**
     * Scope leave/attendance rows by employeeId without materializing ID lists for AD portal.
     *
     * @param  list<int>|null  $employeeIds
     */
    private static function constrainEmployeeIdColumn(Builder $query, string $column, ?array $employeeIds): Builder
    {
        if (self::$portalEmployeeScope) {
            $sub = HrmsEmployee::query()->select('hrms_employees.id');
            HrmsAdPortalAccess::constrainEmployeesQuery($sub);

            return $query->whereIn($column, $sub);
        }

        if ($employeeIds === null) {
            return $query;
        }

        if ($employeeIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $employeeIds);
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function emptyEmployeeIds(?array $employeeIds): bool
    {
        if (self::$portalEmployeeScope) {
            return false;
        }

        return is_array($employeeIds) && $employeeIds === [];
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function usesEmployeeScope(?array $employeeIds): bool
    {
        return self::$portalEmployeeScope || $employeeIds !== null;
    }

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
                ->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_PRESENT))
                ->count(),
            'absentToday' => (clone $attendanceToday)
                ->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_ABSENT))
                ->count(),
            'lateToday' => (clone $attendanceToday)
                ->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_LATE))
                ->count(),
            'halfDayToday' => 0,
            'onLeaveToday' => self::onLeaveTodayCount($on),
            'pendingLeaveApprovals' => HrmsLeaveRequest::query()->where('status', 'pending')->count(),
            'openJobPositions' => HrmsJob::query()->where('status', 'open')->count(),
            'missingCheckOutToday' => (clone $attendanceToday)
                ->whereNotNull('checkInTime')
                ->whereNull('checkOutTime')
                ->count(),
        ];
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function onLeaveTodayCount(Carbon $today, ?array $employeeIds = null): int
    {
        $query = HrmsLeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('startDate', '<=', $today)
            ->whereDate('endDate', '>=', $today);

        if (self::usesEmployeeScope($employeeIds)) {
            if (self::emptyEmployeeIds($employeeIds)) {
                return 0;
            }
            self::constrainEmployeeIdColumn($query, 'employeeId', $employeeIds);
        }

        return $query->count();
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
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     active: int,
     *     inactive: int,
     *     suspended: int,
     *     resigned: int,
     *     joinedThisMonth: int
     * }
     */
    public static function employeeSummary(?Carbon $on = null, ?array $employeeIds = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $monthStart = $on->copy()->startOfMonth();
        $monthEnd = $on->copy()->endOfMonth();

        $all = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);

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
     *     openPositions: int
     * }
     */
    public static function jobsSummary(?Carbon $on = null): array
    {
        $jobs = HrmsJob::query();

        return [
            'open' => (clone $jobs)->where('status', 'open')->count(),
            'draft' => (clone $jobs)->where('status', 'draft')->count(),
            'openPositions' => (int) (clone $jobs)->where('status', 'open')->sum('positionsCount'),
        ];
    }

    /**
     * When a master date range is active, keep employees who were on strength
     * during that period: joined on/before the end date, and not retired before the start.
     *
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     * @return Builder<\App\Models\HrmsEmployee>
     */
    private static function applyEmployedDuringDateRange(Builder $query, ?Carbon $from, ?Carbon $to): Builder
    {
        if ($from === null || $to === null) {
            return $query;
        }

        $fromDate = $from->copy()->startOfDay()->format('Y-m-d');
        $toDate = $to->copy()->startOfDay()->format('Y-m-d');

        $query
            ->whereNotNull('joiningDate')
            ->whereDate('joiningDate', '<=', $toDate);

        return HrmsEmployeeTypeDetail::constrainEmploymentEndOnOrAfter($query, $fromDate);
    }

    /**
     * Top-row overview cards (employees, jobs, new hires).
     *
     * When $from/$to are set, employee posting split uses staff employed during
     * that period (joiningDate / retirement). Jobs stay as org snapshots.
     * newEmployees30 always uses joiningDate in the range (or last 30 days).
     *
     * Employees card: Admin Pool (no current posting) vs Posted Employee
     * (has current open posting) — same criteria as {@see HrmsEmployeePoolCriteria}.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     employeesTotal: int,
     *     employeesAdminPool: int,
     *     employeesPosted: int,
     *     employeesActive: int,
     *     employeesInactive: int,
     *     jobsTotal: int,
     *     jobsPublished: int,
     *     jobsDraft: int,
     *     newEmployees30: int,
     * }
     */
    public static function overviewSummary(
        ?Carbon $on = null,
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $rangeStart = $from?->copy()->startOfDay() ?? $on->copy()->subDays(30);
        $rangeEnd = $to?->copy()->startOfDay() ?? $on;
        $asOfDate = $on->format('Y-m-d');

        $employees = self::applyEmployedDuringDateRange(
            self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds),
            $from,
            $to
        );
        $employeesTotal = (clone $employees)->count();
        // Admin Pool = awaiting (re)posting — matches HrmsEmployeePoolCriteria / withoutActivePosting.
        $employeesAdminPool = (clone $employees)->withoutActivePosting($asOfDate)->count();
        // Posted = everyone else in the same set (partition: total = pool + posted).
        $employeesPosted = max(0, $employeesTotal - $employeesAdminPool);

        // Legacy active/inactive kept for v1 overview cards.
        $employeesActive = (clone $employees)->active()->count();
        $employeesInactive = (clone $employees)->where(function (Builder $query): void {
            $query->where('isActive', false)
                ->orWhere('status', '!=', 'active');
        })->count();

        $jobs = HrmsJob::query();
        if ($from !== null && $to !== null) {
            $jobs
                ->whereDate('createdAt', '>=', $from->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $to->format('Y-m-d'));
        }
        $jobsPublished = (clone $jobs)->where('status', 'open')->count();
        $jobsDraft = (clone $jobs)->where('status', 'draft')->count();

        $newHireBase = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);

        return [
            'employeesTotal' => $employeesTotal,
            'employeesAdminPool' => $employeesAdminPool,
            'employeesPosted' => $employeesPosted,
            'employeesActive' => $employeesActive,
            'employeesInactive' => $employeesInactive,
            'jobsTotal' => $jobsPublished + $jobsDraft,
            'jobsPublished' => $jobsPublished,
            'jobsDraft' => $jobsDraft,
            'newEmployees30' => (clone $newHireBase)
                ->whereDate('joiningDate', '>=', $rangeStart->format('Y-m-d'))
                ->whereDate('joiningDate', '<=', $rangeEnd->format('Y-m-d'))
                ->count(),
        ];
    }

    /**
     * Employee gender distribution (male / female / others).
     *
     * @param  list<int>|null  $employeeIds
     * @return array{male: int, female: int, others: int, total: int}
     */
    public static function employeesByGender(
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        if (self::emptyEmployeeIds($employeeIds)) {
            return ['male' => 0, 'female' => 0, 'others' => 0, 'total' => 0];
        }

        $base = self::applyEmployedDuringDateRange(
            self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds),
            $from,
            $to
        );

        $row = (clone $base)
            ->selectRaw('
                SUM(CASE WHEN LOWER(TRIM(COALESCE(gender, ""))) = \'male\' THEN 1 ELSE 0 END) as male_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(gender, ""))) = \'female\' THEN 1 ELSE 0 END) as female_count,
                COUNT(*) as total_count
            ')
            ->first();

        $male = (int) ($row->male_count ?? 0);
        $female = (int) ($row->female_count ?? 0);
        $total = (int) ($row->total_count ?? 0);
        $others = max(0, $total - $male - $female);

        return [
            'male' => $male,
            'female' => $female,
            'others' => $others,
            'total' => $total,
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
     * Extra KPI carousel counts not covered by overview / widget cards.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{onDeputation: int, openPositions: int, onLeaveToday: int, pendingLeave: int}
     */
    public static function carouselExtraKpis(
        ?array $employeeIds = null,
        ?Carbon $asOf = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array
    {
        $employees = self::applyEmployedDuringDateRange(
            self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds),
            $from,
            $to
        );
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();

        $pendingLeave = self::pendingLeaveCount($employeeIds);
        if ($from !== null && $to !== null && Schema::hasTable('hrms_leave_requests')) {
            $pendingQuery = HrmsLeaveRequest::query()
                ->where('status', 'pending')
                ->whereDate('createdAt', '>=', $from->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $to->format('Y-m-d'));
            if (self::emptyEmployeeIds($employeeIds)) {
                $pendingLeave = 0;
            } else {
                $pendingLeave = self::constrainEmployeeIdColumn($pendingQuery, 'employeeId', $employeeIds)->count();
            }
        }

        $jobsQuery = HrmsJob::query()->where('status', 'open');
        if ($from !== null && $to !== null) {
            $jobsQuery
                ->whereDate('createdAt', '>=', $from->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $to->format('Y-m-d'));
        }

        $onLeave = self::onLeaveTodayCount($today, $employeeIds);
        if ($from !== null && $to !== null && Schema::hasTable('hrms_leave_requests')) {
            $leaveOverlap = HrmsLeaveRequest::query()
                ->where('status', 'approved')
                ->whereDate('startDate', '<=', $to->format('Y-m-d'))
                ->whereDate('endDate', '>=', $from->format('Y-m-d'));
            if (self::emptyEmployeeIds($employeeIds)) {
                $onLeave = 0;
            } else {
                $onLeave = self::constrainEmployeeIdColumn($leaveOverlap, 'employeeId', $employeeIds)->count();
            }
        }

        return [
            'onDeputation' => (clone $employees)
                ->active()
                ->whereHas('employeeType', static fn (Builder $query): Builder => $query->where('code', 'deputation'))
                ->count(),
            'openPositions' => (int) $jobsQuery->sum('positionsCount'),
            'onLeaveToday' => $onLeave,
            'pendingLeave' => $pendingLeave,
        ];
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function pendingLeaveCount(?array $employeeIds = null): int
    {
        $query = HrmsLeaveRequest::query()->where('status', 'pending');

        if (self::emptyEmployeeIds($employeeIds)) {
            return 0;
        }

        return self::constrainEmployeeIdColumn($query, 'employeeId', $employeeIds)->count();
    }

    /**
     * Calendar-year attendance trends (monthly Present / Absent / Late as %).
     *
     * Each month’s values are shares of that month’s attendance records.
     * Summary cards use the same share math over the full selected window.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     attendanceTrends: bool,
     *     valueUnit: string,
     *     labels: list<string>,
     *     data: list<float>,
     *     renewalData: list<float>,
     *     submittedData: list<float>,
     *     totalData: list<float>,
     *     summary: array{
     *         presentCount: int,
     *         absentCount: int,
     *         lateCount: int,
     *         totalCount: int,
     *         presentPercent: float,
     *         absentPercent: float,
     *         latePercent: float,
     *         attendanceRatePercent: float
     *     }
     * }
     */
    public static function attendanceTrendsCalendarYear(
        ?Carbon $on = null,
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $on = ($on ?? Carbon::today())->copy();

        return self::rememberAggregate('attendance_trends', [
            'on' => $on->toDateString(),
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'employees' => self::employeeIdsCachePart($employeeIds),
        ], static function () use ($on, $employeeIds, $from, $to): array {
            $filtered = $from !== null && $to !== null;

            if ($filtered) {
                // Monthly buckets across the master-filter window.
                $start = $from->copy()->startOfDay();
                $end = $to->copy()->endOfDay();
            } else {
                $year = (int) $on->year;
                $start = Carbon::create($year, 1, 1)->startOfDay();
                $end = Carbon::create($year, 12, 31)->endOfDay();
            }

            $labels = [];
            $bucketKeys = [];
            for ($cursor = $start->copy()->startOfMonth(); $cursor->lte($end); $cursor->addMonth()) {
                $bucketKeys[] = $cursor->format('Y-m');
                $labels[] = $cursor->format('M Y');
            }
            if ($bucketKeys === []) {
                $bucketKeys[] = $on->format('Y-m');
                $labels[] = $on->format('M Y');
            }

            $present = array_fill(0, count($bucketKeys), 0);
            $absent = array_fill(0, count($bucketKeys), 0);
            $late = array_fill(0, count($bucketKeys), 0);

            if (Schema::hasTable('hrms_attendance') && ! self::emptyEmployeeIds($employeeIds)) {
                $query = HrmsAttendance::query()
                    ->whereDate('attendanceDate', '>=', $start->format('Y-m-d'))
                    ->whereDate('attendanceDate', '<=', $end->format('Y-m-d'));

                self::constrainEmployeeIdColumn($query, 'employeeId', $employeeIds);

                $rows = $query
                    ->selectRaw("DATE_FORMAT(attendanceDate, '%Y-%m') as bucket_key")
                    ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardPresentSqlCase().') as present_count')
                    ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardAbsentSqlCase().') as absent_count')
                    ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardLateSqlCase().') as late_count')
                    ->groupBy('bucket_key')
                    ->get()
                    ->keyBy('bucket_key');

                foreach ($bucketKeys as $i => $key) {
                    $row = $rows->get($key);
                    $present[$i] = (int) ($row->present_count ?? 0);
                    $absent[$i] = (int) ($row->absent_count ?? 0);
                    $late[$i] = (int) ($row->late_count ?? 0);
                }
            }

            $presentPct = [];
            $absentPct = [];
            $latePct = [];
            $attendanceRatePct = [];

            foreach ($bucketKeys as $i => $_key) {
                $monthTotal = $present[$i] + $absent[$i] + $late[$i];
                $presentPct[] = self::percentageShare($present[$i], $monthTotal);
                $absentPct[] = self::percentageShare($absent[$i], $monthTotal);
                $latePct[] = self::percentageShare($late[$i], $monthTotal);
                $attendanceRatePct[] = self::percentageShare($present[$i] + $late[$i], $monthTotal);
            }

            $presentTotal = array_sum($present);
            $absentTotal = array_sum($absent);
            $lateTotal = array_sum($late);
            $grandTotal = $presentTotal + $absentTotal + $lateTotal;

            return [
                'attendanceTrends' => true,
                'qabTrends' => false,
                'valueUnit' => 'percent',
                'granularity' => 'monthly',
                'labels' => $labels,
                // Reuse registration trend keys so existing chart plumbing can load the payload.
                'data' => $presentPct,
                'renewalData' => $absentPct,
                'submittedData' => $latePct,
                'totalData' => $attendanceRatePct,
                'summary' => [
                    'presentCount' => $presentTotal,
                    'absentCount' => $absentTotal,
                    'lateCount' => $lateTotal,
                    'totalCount' => $grandTotal,
                    'presentPercent' => self::percentageShare($presentTotal, $grandTotal),
                    'absentPercent' => self::percentageShare($absentTotal, $grandTotal),
                    'latePercent' => self::percentageShare($lateTotal, $grandTotal),
                    'attendanceRatePercent' => self::percentageShare($presentTotal + $lateTotal, $grandTotal),
                    'newPercent' => self::percentageShare($presentTotal, $grandTotal),
                    'renewalPercent' => self::percentageShare($absentTotal, $grandTotal),
                    'submittedPercent' => self::percentageShare($lateTotal, $grandTotal),
                    'totalApplications' => $grandTotal,
                ],
            ];
        });
    }

    /**
     * Round a part/whole ratio to one decimal place for dashboard % displays.
     */
    private static function percentageShare(int|float $part, int|float $whole): float
    {
        if ($whole <= 0) {
            return 0.0;
        }

        return round(((float) $part / (float) $whole) * 100, 1);
    }

    /**
     * Leave Trends for the shared HRMS dashboard (Admin, Director, AD-I, AD-II).
     * One implementation serves every role; ADs receive hierarchy/type-scoped $employeeIds.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     leaveTrends: bool,
     *     labels: list<string>,
     *     series: list<array{name: string, data: list<int>}>,
     *     typeNames: list<string>
     * }
     */
    public static function leaveTrendsCalendarYear(
        ?Carbon $on = null,
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $on = ($on ?? Carbon::today())->copy();

        return self::rememberAggregate('leave_trends', [
            'on' => $on->toDateString(),
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'employees' => self::employeeIdsCachePart($employeeIds),
        ], static function () use ($on, $employeeIds, $from, $to): array {
            $filtered = $from !== null && $to !== null;

            if ($filtered) {
                $start = $from->copy()->startOfDay();
                $end = $to->copy()->endOfDay();
            } else {
                $year = (int) $on->year;
                $start = Carbon::create($year, 1, 1)->startOfDay();
                $end = Carbon::create($year, 12, 31)->endOfDay();
            }

            $useDaily = $filtered && $start->diffInDays($end) <= 45;

            $labels = [];
            $bucketKeys = [];
            if ($useDaily) {
                for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
                    $bucketKeys[] = $cursor->format('Y-m-d');
                    $labels[] = $cursor->format('d M');
                }
            } else {
                for ($cursor = $start->copy()->startOfMonth(); $cursor->lte($end); $cursor->addMonth()) {
                    $bucketKeys[] = $cursor->format('Y-m');
                    $labels[] = $cursor->format('M Y');
                }
            }
            if ($bucketKeys === []) {
                $bucketKeys[] = $useDaily ? $on->format('Y-m-d') : $on->format('Y-m');
                $labels[] = $useDaily ? $on->format('d M') : $on->format('M Y');
            }
            $bucketCount = count($bucketKeys);

            $types = collect();
            if (Schema::hasTable('hrms_leave_types')) {
                $types = HrmsLeaveType::query()
                    ->active()
                    ->orderBy('sortOrder')
                    ->orderBy('name')
                    ->get(['id', 'name', 'code']);
            }

            $countsByType = [];
            foreach ($types as $type) {
                $typeId = (int) $type->id;
                $countsByType[$typeId] = array_fill(0, $bucketCount, 0);
            }

            if ($types->isNotEmpty() && Schema::hasTable('hrms_leave_requests') && ! self::emptyEmployeeIds($employeeIds)) {
                $query = HrmsLeaveRequest::query()
                    ->whereDate('startDate', '>=', $start->format('Y-m-d'))
                    ->whereDate('startDate', '<=', $end->format('Y-m-d'))
                    ->whereIn('leaveTypeId', $types->pluck('id'));

                self::constrainEmployeeIdColumn($query, 'employeeId', $employeeIds);

                $groupExpr = $useDaily
                    ? "DATE_FORMAT(startDate, '%Y-%m-%d')"
                    : "DATE_FORMAT(startDate, '%Y-%m')";

                $rows = $query
                    ->selectRaw("{$groupExpr} as bucket_key")
                    ->selectRaw('leaveTypeId')
                    ->selectRaw('COUNT(*) as aggregate')
                    ->groupBy('bucket_key', 'leaveTypeId')
                    ->get();

                $bucketIndex = array_flip($bucketKeys);
                foreach ($rows as $row) {
                    $typeId = (int) $row->leaveTypeId;
                    $key = (string) $row->bucket_key;
                    if (! isset($countsByType[$typeId], $bucketIndex[$key])) {
                        continue;
                    }
                    $countsByType[$typeId][$bucketIndex[$key]] = (int) $row->aggregate;
                }
            }

            $series = [];
            foreach ($types as $type) {
                $typeId = (int) $type->id;
                $data = array_values($countsByType[$typeId] ?? array_fill(0, $bucketCount, 0));
                // Include every active leave type so the chart legend matches the catalog
                // (zeros still plot; types with no requests in the window show as empty).
                $series[] = [
                    'name' => self::leaveTypeChartLabel((string) $type->name, (string) ($type->code ?? '')),
                    'data' => $data,
                ];
            }

            return [
                'leaveTrends' => true,
                'labels' => $labels,
                'series' => $series,
                'typeNames' => array_values(array_map(
                    static fn (array $row): string => (string) $row['name'],
                    $series
                )),
            ];
        });
    }

    private static function leaveTypeChartLabel(string $name, string $code = ''): string
    {
        if ($code !== '') {
            $codeMap = [
                'casual' => 'Casual',
                'sick' => 'Sick',
                'annual' => 'Annual',
                'emergency' => 'Emergency',
                'lfp' => 'Full Pay',
                'lhp' => 'Half Pay',
                'eol' => 'EOL',
                'rr' => 'R&R',
                'rr_leave' => 'R&R',
                'not_due' => 'Not Due',
                'leave_not_due' => 'Not Due',
                'maternity' => 'Maternity',
                'paternity' => 'Paternity',
                'ex_pakistan' => 'Ex-Pakistan',
                'disability' => 'Disability',
            ];
            $key = strtolower($code);
            if (isset($codeMap[$key])) {
                return $codeMap[$key];
            }
        }

        if (preg_match('/\(([^)]+)\)\s*$/u', $name, $matches)) {
            return trim($matches[1]);
        }

        return $name;
    }

    /**
     * Active employee counts grouped by type of appointment (same options as create employee form).
     *
     * @param  list<int>|null  $employeeIds
     * @return array{labels: list<string>, fullLabels: list<string>, values: list<int>}
     */
    public static function employeesByEmployeeType(
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $typeQuery = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name');

        // Restrict type legend only when the dashboard is employment-type scoped (AD-I).
        // Unrestricted viewers (Admin, Director, AD-II) see every listed employment type.
        if (self::usesEmployeeScope($employeeIds)) {
            $allowedTypeCodes = HrmsAdPortalAccess::managedEmploymentTypeCodes();
            if ($allowedTypeCodes !== null) {
                $typeQuery->whereIn('code', $allowedTypeCodes);
            }
        }

        $types = $typeQuery->get();

        if ($types->isEmpty()) {
            return ['labels' => [], 'fullLabels' => [], 'values' => []];
        }

        if (self::emptyEmployeeIds($employeeIds)) {
            return [
                'labels' => $types->map(fn ($t) => $t->chartLabel)->all(),
                'fullLabels' => $types->map(fn ($t) => $t->formLabel)->all(),
                'values' => array_fill(0, $types->count(), 0),
            ];
        }

        $countsQuery = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);
        if ($from !== null && $to !== null) {
            $countsQuery = self::applyEmployedDuringDateRange($countsQuery, $from, $to);
        }

        $counts = (clone $countsQuery)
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
     * Employment-type → employee count map for the Visit Status–style donut widget.
     *
     * @param  list<int>|null  $employeeIds
     * @return array<string, int>
     */
    public static function employeesByEmployeeTypeMap(
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $data = self::employeesByEmployeeType($employeeIds, $from, $to);
        $map = [];

        foreach ($data['labels'] as $i => $label) {
            $map[(string) $label] = (int) ($data['values'][$i] ?? 0);
        }

        return $map;
    }

    /**
     * Organization structure by organogram level �— office scope.
     *
     * Head = single bar (1). DGs = Wings. Directors / DD / AD = section / ss1 / ss2 units.
     * Office breakdown uses each unit's officeScope from the database.
     *
     * @return array{
     *     organizationChart: bool,
     *     labels: list<string>,
     *     series: array{
     *         head: list<int|null>,
     *         head_office: list<int|null>,
     *         regional_office: list<int|null>,
     *         sub_office: list<int|null>
     *     }
     * }
     */
    public static function organizationByOfficeAndRole(): array
    {
        $labels = [
            'Head',
            'DGs',
            'Directors',
            'DD',
            'AD',
        ];

        $offices = [
            HrmsOfficeScope::HEAD_OFFICE,
            HrmsOfficeScope::REGIONAL_OFFICE,
            HrmsOfficeScope::SUB_OFFICE,
        ];

        // DGs (= Wings), Directors, DD, AD — counts from organogram units by officeScope.
        $levelByLabel = [
            'DGs' => HrmsOrganogram::LEVEL_WING,
            'Directors' => HrmsOrganogram::LEVEL_SECTION,
            'DD' => HrmsOrganogram::LEVEL_SUB_SECTION_1,
            'AD' => HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ];

        $matrix = [];
        foreach ($labels as $label) {
            $matrix[$label] = array_fill_keys($offices, 0);
        }

        if (HrmsOrganogram::usesTierTables()) {
            foreach ($levelByLabel as $label => $level) {
                $query = HrmsOrganogram::queryForLevel($level);
                if (! $query) {
                    continue;
                }

                $query = $query->where('status', 'active');

                if ($level === HrmsOrganogram::LEVEL_WING) {
                    // Tier wings have no name column; HQ DG wings hang under headId.
                    $query->whereNotNull('headId');
                }

                $table = $query->getModel()->getTable();
                $columns = [$table.'.id'];
                $hasOfficeId = Schema::hasColumn($table, 'officeId');
                if ($hasOfficeId) {
                    $columns[] = $table.'.officeId';
                    // Eager-load office.type — officeScope accessor otherwise N+1 queries hrms_offices.
                    $query->with(['office' => static fn ($q) => $q->select('id', 'type')]);
                }

                foreach ($query->get($columns) as $row) {
                    $scope = '';
                    if ($hasOfficeId && $row->relationLoaded('office') && $row->office) {
                        $scope = trim((string) ($row->office->type ?? ''));
                    } else {
                        $scope = trim((string) ($row->officeScope ?? ''));
                    }
                    if ($scope === '' || ! isset($matrix[$label][$scope])) {
                        $scope = HrmsOfficeScope::HEAD_OFFICE;
                    }
                    $matrix[$label][$scope]++;
                }
            }
        }

        $series = [
            'head' => [],
        ];
        foreach ($offices as $office) {
            $series[$office] = [];
        }

        foreach ($labels as $label) {
            if ($label === 'Head') {
                $series['head'][] = 1;
                foreach ($offices as $office) {
                    $series[$office][] = null;
                }
                continue;
            }

            $series['head'][] = null;
            foreach ($offices as $office) {
                $series[$office][] = (int) ($matrix[$label][$office] ?? 0);
            }
        }

        return [
            'organizationChart' => true,
            'labels' => $labels,
            'series' => $series,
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
            HrmsAttendanceStatuses::names(),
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

        foreach (HrmsAttendanceStatuses::names() as $status) {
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

            $monthCounts = [];
            foreach (HrmsAttendanceStatuses::names() as $index => $status) {
                $alias = HrmsAttendanceStatuses::chartColumnAlias($status);
                $monthCounts[$index] = (int) ($row?->{$alias} ?? 0);
            }
            $monthTotal = array_sum($monthCounts);

            foreach (HrmsAttendanceStatuses::names() as $index => $status) {
                $series[$index]['data'][] = self::percentageShare($monthCounts[$index], $monthTotal);
            }
        }

        return [
            'labels' => $labels,
            'series' => $series,
            'valueUnit' => 'percent',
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
        $lateCase = HrmsAttendanceStatuses::dashboardLateSqlCase();

        $aggregated = HrmsAttendance::query()
            ->whereDate('attendanceDate', '>=', $from->format('Y-m-d'))
            ->whereDate('attendanceDate', '<=', $on->format('Y-m-d'))
            ->selectRaw('attendanceDate as day')
            ->selectRaw("SUM({$absentCase}) as absent_count")
            ->selectRaw("SUM({$presentCase}) as present_count")
            ->selectRaw("SUM({$lateCase}) as late_count")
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
     *     houseHasBudgetRecord: bool,
     *     medicalHasBudgetRecord: bool,
     * }
     */
    public static function houseMedicalTotals(?Carbon $from = null, ?Carbon $to = null): array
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
            'houseHasBudgetRecord' => false,
            'medicalHasBudgetRecord' => false,
        ];

        if (! Schema::hasTable('hrms_employee_house_requisitions')
            || ! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            return $empty;
        }

        $houseQuery = HrmsEmployeeHouseRequisition::query();
        $medicalQuery = HrmsEmployeeMedicalReimbursement::query();

        if ($from !== null && $to !== null) {
            $houseQuery
                ->whereDate('createdAt', '>=', $from->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $to->format('Y-m-d'));
            $medicalQuery
                ->whereRaw('DATE(COALESCE(dateOfLatter, createdAt)) >= ?', [$from->format('Y-m-d')])
                ->whereRaw('DATE(COALESCE(dateOfLatter, createdAt)) <= ?', [$to->format('Y-m-d')]);
        }

        $house = $houseQuery
            ->selectRaw('COUNT(*) as aggregate_count')
            ->first();

        $medical = $medicalQuery
            ->selectRaw('COUNT(*) as aggregate_count')
            ->first();

        // Read-only: do not sync active budget flags on dashboard KPI loads.
        $medicalBudget = HrmsBudgetService::medicalSnapshot($to ?? $from, false);
        $houseBudget = HrmsBudgetService::houseSnapshot($to ?? $from, false);

        return [
            'houseTotal' => $houseBudget['expenditureRaw'],
            'houseBudget' => $houseBudget['budgetAllocatedRaw'] + $houseBudget['reappropriationRaw'],
            'houseBalance' => $houseBudget['balanceRaw'],
            'houseCount' => $houseBudget['claimCount'] > 0 ? $houseBudget['claimCount'] : (int) ($house->aggregate_count ?? 0),
            'medicalTotal' => $medicalBudget['expenditureRaw'],
            'medicalBudget' => $medicalBudget['budgetAllocatedRaw'] + $medicalBudget['reappropriationRaw'],
            'medicalBalance' => $medicalBudget['balanceRaw'],
            'medicalCount' => $medicalBudget['claimCount'] > 0 ? $medicalBudget['claimCount'] : (int) ($medical->aggregate_count ?? 0),
            'houseHasBudgetRecord' => (bool) ($houseBudget['hasBudgetRecord'] ?? false),
            'medicalHasBudgetRecord' => (bool) ($medicalBudget['hasBudgetRecord'] ?? false),
        ];
    }

    /**
     * Monthly claim-spend sparklines for Medical / House (last 9 months).
     * Series = monthly expenditure so the area chart shows peaks like the KPI template.
     *
     * @return array{
     *     medical: array{labels: list<string>, series: array{balance: list<float>}, changePercent: float},
     *     house: array{labels: list<string>, series: array{balance: list<float>}, changePercent: float}
     * }
     */
    public static function houseMedicalBalanceTrends(
        ?Carbon $on = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array
    {
        if ($from !== null && $to !== null) {
            $start = $from->copy()->startOfMonth();
            $on = $to->copy()->endOfMonth();
        } else {
            $on = ($on ?? Carbon::today())->copy()->endOfMonth();
            $start = $on->copy()->subMonths(8)->startOfMonth();
        }

        $labels = [];
        $monthKeys = [];
        for ($cursor = $start->copy(); $cursor->lte($on); $cursor->addMonth()) {
            $key = $cursor->format('Y-m');
            $monthKeys[] = $key;
            $labels[] = $cursor->format('M Y');
        }

        $medicalSeries = array_fill(0, count($monthKeys), 0.0);
        $houseSeries = array_fill(0, count($monthKeys), 0.0);

        if (Schema::hasTable('hrms_employee_medical_reimbursements')) {
            $medicalRows = HrmsEmployeeMedicalReimbursement::query()
                ->selectRaw("DATE_FORMAT(COALESCE(dateOfLatter, createdAt), '%Y-%m') as month_key")
                ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
                ->whereRaw('COALESCE(dateOfLatter, createdAt) >= ?', [$start->format('Y-m-d')])
                ->whereRaw('COALESCE(dateOfLatter, createdAt) <= ?', [$on->format('Y-m-d')])
                ->groupBy('month_key')
                ->pluck('total_amount', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $medicalSeries[$i] = round((float) ($medicalRows[$key] ?? 0), 2);
            }
        }

        if (Schema::hasTable('hrms_employee_house_requisitions')) {
            $houseRows = HrmsEmployeeHouseRequisition::query()
                ->selectRaw("DATE_FORMAT(createdAt, '%Y-%m') as month_key")
                ->selectRaw('COALESCE(SUM(COALESCE(amountPaidForThePeriod, standardRentRatePerMonth, 0)), 0) as total_paid')
                ->whereDate('createdAt', '>=', $start->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $on->format('Y-m-d'))
                ->groupBy('month_key')
                ->pluck('total_paid', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $houseSeries[$i] = round((float) ($houseRows[$key] ?? 0), 2);
            }
        }

        return [
            'medical' => [
                'labels' => $labels,
                'series' => ['balance' => $medicalSeries],
                'changePercent' => self::sparklineMonthOverMonthChange($medicalSeries),
            ],
            'house' => [
                'labels' => $labels,
                'series' => ['balance' => $houseSeries],
                'changePercent' => self::sparklineMonthOverMonthChange($houseSeries),
            ],
        ];
    }

    /**
     * @param  list<float>  $series
     */
    private static function sparklineMonthOverMonthChange(array $series): float
    {
        $n = count($series);
        if ($n < 2) {
            return 0.0;
        }

        $last = (float) $series[$n - 1];
        $prev = (float) $series[$n - 2];
        if ($prev == 0.0) {
            return $last > 0 ? 100.0 : 0.0;
        }

        return round((($last - $prev) / $prev) * 100, 2);
    }

    /**
     * AD-I substitute for the House/Medical stacked column (same card shell).
     *
     * Upper: missing documents (scoped) — unique vs Employees By Type / carousel.
     * Lower: deputation ending within 90 days (scoped) + monthly completion trend.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     missingDocumentsTotal: int,
     *     missingDocumentsTrend: array{labels: list<string>, series: array{balance: list<float>}},
     *     deputationEndingSoonTotal: int,
     *     deputationEndingSoonTrend: array{labels: list<string>, series: array{balance: list<float>}}
     * }
     */
    public static function adSubstituteBudgetColumn(
        ?array $employeeIds = null,
        ?Carbon $on = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        if ($from !== null && $to !== null) {
            $start = $from->copy()->startOfMonth();
            $monthEnd = $to->copy()->endOfMonth();
        } else {
            $monthEnd = $on->copy()->endOfMonth();
            $start = $monthEnd->copy()->subMonths(8)->startOfMonth();
        }
        $endingHorizon = $on->copy()->addDays(90);

        $labels = [];
        $monthKeys = [];
        for ($cursor = $start->copy(); $cursor->lte($monthEnd); $cursor->addMonth()) {
            $key = $cursor->format('Y-m');
            $monthKeys[] = $key;
            $labels[] = $cursor->format('M Y');
        }

        $missingDocsSeries = array_fill(0, count($monthKeys), 0.0);
        $endingSoonSeries = array_fill(0, count($monthKeys), 0.0);

        $base = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds)->active();

        $missingDocumentsTotal = 0;
        $deputationEndingSoonTotal = 0;

        if (! self::emptyEmployeeIds($employeeIds)) {
            $missingDocumentsTotal = (clone $base)->whereDoesntHave('documents')->count();

            // Trend proxy: scoped joins per month (workforce intake activity).
            $joinsRows = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds)
                ->whereDate('joiningDate', '>=', $start->format('Y-m-d'))
                ->whereDate('joiningDate', '<=', $monthEnd->format('Y-m-d'))
                ->selectRaw("DATE_FORMAT(joiningDate, '%Y-%m') as month_key")
                ->selectRaw('COUNT(*) as aggregate')
                ->groupBy('month_key')
                ->pluck('aggregate', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $missingDocsSeries[$i] = (float) ($joinsRows[$key] ?? 0);
            }

            $deputationBase = (clone $base)->whereHas(
                'employeeType',
                static fn (Builder $type): Builder => $type->where('code', HrmsEmployeeTypeCatalog::CODE_DEPUTATION)
            );

            $deputationEndingSoonTotal = HrmsEmployeeTypeDetail::constrainDeputationCompletionBetween(
                clone $deputationBase,
                $on->format('Y-m-d'),
                $endingHorizon->format('Y-m-d'),
            )->count();

            $endingRows = (clone $deputationBase)
                ->whereHas('deputationIn', fn (Builder $detail) => $detail
                    ->whereNotNull('deputationCompletionDate')
                    ->whereDate('deputationCompletionDate', '>=', $start->format('Y-m-d'))
                    ->whereDate('deputationCompletionDate', '<=', $monthEnd->copy()->addDays(90)->format('Y-m-d')))
                ->join('hrms_employee_deputation_in', 'hrms_employee_deputation_in.employeeId', '=', 'hrms_employees.id')
                ->selectRaw("DATE_FORMAT(hrms_employee_deputation_in.deputationCompletionDate, '%Y-%m') as month_key")
                ->selectRaw('COUNT(*) as aggregate')
                ->groupBy('month_key')
                ->pluck('aggregate', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $endingSoonSeries[$i] = (float) ($endingRows[$key] ?? 0);
            }
        }

        return [
            'missingDocumentsTotal' => $missingDocumentsTotal,
            'missingDocumentsTrend' => [
                'labels' => $labels,
                'series' => ['balance' => $missingDocsSeries],
            ],
            'deputationEndingSoonTotal' => $deputationEndingSoonTotal,
            'deputationEndingSoonTrend' => [
                'labels' => $labels,
                'series' => ['balance' => $endingSoonSeries],
            ],
        ];
    }

    /**
     * Sanctioned strength for dashboard panels / tables.
     * Per-post Regular & Deputation are live employee counts; Filled = Regular + Deputation;
     * Vacant = Sanctioned − Filled (same as the Sanctioned Strength page).
     *
     * @return array<string, mixed>
     */
    public static function sanctionedStrengthDataCheck(): array
    {
        return \App\Services\Hrms\HrmsSanctionedStrengthService::dataset();
    }

    /**
     * Grand-total slice for the sanctioned-strength overview donut.
     * Reuses the request-scoped service dataset (no second full rebuild).
     *
     * @return array{total: int, regular: int, deputation: int, filled: int, vacant: int}
     */
    public static function sanctionedStrengthOverviewTotals(): array
    {
        $strength = self::sanctionedStrengthDataCheck();
        $dataRows = collect($strength['rows'] ?? [])->filter(
            static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'data'
        );
        $grand = collect($strength['rows'] ?? [])->first(
            static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'grand_total'
        );

        $regular = (int) (is_array($grand) ? ($grand['regular'] ?? $dataRows->sum('regular')) : $dataRows->sum('regular'));
        $deputation = (int) (is_array($grand) ? ($grand['deputation'] ?? $dataRows->sum('deputation')) : $dataRows->sum('deputation'));
        $filled = (int) (is_array($grand) ? ($grand['filled'] ?? ($regular + $deputation)) : ($regular + $deputation));
        $vacant = (int) (is_array($grand) ? ($grand['vacant'] ?? $dataRows->sum('vacant')) : $dataRows->sum('vacant'));
        $sanctioned = (int) (is_array($grand) ? ($grand['sanctioned'] ?? ($filled + $vacant)) : ($filled + $vacant));

        return [
            'total' => $sanctioned,
            'regular' => $regular,
            'deputation' => $deputation,
            'filled' => $filled,
            'vacant' => $vacant,
        ];
    }

    /**
     * Shared palette for settings-catalog employment-type overview charts.
     *
     * @return array<string, string> canonical code => hex color
     */
    private static function employmentTypeOverviewColors(): array
    {
        return [
            HrmsEmployeeTypeCatalog::CODE_REGULAR => '#185fa5',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS => '#8b5cf6',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP => '#06b6d4',
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => '#f59e0b',
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => '#10b981',
        ];
    }

    /**
     * Whether a settings-catalog employment type is visible for the current portal role.
     */
    private static function employmentTypeOverviewIsAllowed(
        string $canonical,
        ?array $allowedCodes,
    ): bool {
        if ($allowedCodes === null) {
            return true;
        }

        return in_array($canonical, $allowedCodes, true)
            || ($canonical === HrmsEmployeeTypeCatalog::CODE_REGULAR
                && in_array(HrmsEmployeeTypeCatalog::CODE_DEPUTATION, $allowedCodes, true));
    }

    /**
     * Sanctioned Statistics by settings-catalog employment type
     * (Regular/Deputation, Contract SPPS/PSDP, Resource Person, Short Term).
     *
     * Each row: Total = sanctioned posts, Filled / Vacant from the live occupancy rules
     * used on the Sanctioned Strength page for that type.
     *
     * @return array{
     *     types: list<array{
     *         key: string,
     *         label: string,
     *         employeeTypeId: int,
     *         color: string,
     *         total: int,
     *         filled: int,
     *         vacant: int,
     *         regular: int,
     *         deputation: int,
     *         fillRate: int
     *     }>,
     *     totals: array{total: int, filled: int, vacant: int, fillRate: int}
     * }
     */
    public static function sanctionedStrengthByEmploymentType(): array
    {
        return self::rememberAggregate('sanctioned_by_type', [], static function (): array {
            $colors = self::employmentTypeOverviewColors();
            $allowedCodes = HrmsAdPortalAccess::managedEmploymentTypeCodes();
            $types = [];

            foreach (HrmsEmployeeTypeCatalog::settingsCatalogTypeOptions() as $typeId => $label) {
                $typeId = (int) $typeId;
                $code = HrmsEmployeeTypeCatalog::codeForTypeId($typeId)
                    ?? HrmsEmployeeTypeCatalog::CODE_REGULAR;
                $canonical = HrmsEmployeeTypeCatalog::canonicalizeCode($code) ?? $code;

                if (! self::employmentTypeOverviewIsAllowed($canonical, $allowedCodes)) {
                    continue;
                }

                $dataset = \App\Services\Hrms\HrmsSanctionedStrengthService::dataset($typeId);
                $dataRows = collect($dataset['rows'] ?? [])->filter(
                    static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'data'
                );
                $grand = collect($dataset['rows'] ?? [])->first(
                    static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'grand_total'
                );

                $regular = (int) (is_array($grand) ? ($grand['regular'] ?? $dataRows->sum('regular')) : $dataRows->sum('regular'));
                $deputation = (int) (is_array($grand) ? ($grand['deputation'] ?? $dataRows->sum('deputation')) : $dataRows->sum('deputation'));
                $filled = (int) (is_array($grand) ? ($grand['filled'] ?? ($regular + $deputation)) : ($regular + $deputation));
                $vacant = (int) (is_array($grand) ? ($grand['vacant'] ?? $dataRows->sum('vacant')) : $dataRows->sum('vacant'));
                $total = (int) (is_array($grand) ? ($grand['sanctioned'] ?? ($filled + $vacant)) : ($filled + $vacant));
                if ($total <= 0) {
                    $total = $filled + $vacant;
                }
                $vacant = max(0, $total > 0 ? $total - $filled : $vacant);
                $fillRate = $total > 0 ? (int) round(($filled / $total) * 100) : 0;

                $key = $canonical === HrmsEmployeeTypeCatalog::CODE_REGULAR
                    ? 'regular_deputation'
                    : $canonical;

                $types[] = [
                    'key' => $key,
                    'label' => (string) $label,
                    'employeeTypeId' => $typeId,
                    'color' => $colors[$canonical] ?? '#4b62be',
                    'total' => $total,
                    'filled' => $filled,
                    'vacant' => $vacant,
                    'regular' => $regular,
                    'deputation' => $deputation,
                    'fillRate' => $fillRate,
                ];
            }

            $sumTotal = (int) collect($types)->sum('total');
            $sumFilled = (int) collect($types)->sum('filled');
            $sumVacant = (int) collect($types)->sum('vacant');

            return [
                'types' => $types,
                'totals' => [
                    'total' => $sumTotal,
                    'filled' => $sumFilled,
                    'vacant' => $sumVacant,
                    'fillRate' => $sumTotal > 0 ? (int) round(($sumFilled / $sumTotal) * 100) : 0,
                ],
            ];
        });
    }

    /**
     * Employee headcount by settings-catalog employment type
     * (same groups/colors as {@see sanctionedStrengthByEmploymentType()}).
     *
     * Regular/Deputation is one slice; optional regular/deputation sub-counts are included.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     types: list<array{
     *         key: string,
     *         label: string,
     *         employeeTypeId: int,
     *         color: string,
     *         count: int,
     *         regular: int,
     *         deputation: int
     *     }>,
     *     totals: array{total: int}
     * }
     */
    public static function employeesByEmploymentTypeOverview(
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $colors = self::employmentTypeOverviewColors();
        $allowedCodes = HrmsAdPortalAccess::managedEmploymentTypeCodes();
        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        $types = [];

        $zeroSafe = self::emptyEmployeeIds($employeeIds);
        $baseQuery = null;
        if (! $zeroSafe) {
            $baseQuery = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);
            if ($from !== null && $to !== null) {
                $baseQuery = self::applyEmployedDuringDateRange($baseQuery, $from, $to);
            }
        }

        foreach (HrmsEmployeeTypeCatalog::settingsCatalogTypeOptions() as $typeId => $label) {
            $typeId = (int) $typeId;
            $code = HrmsEmployeeTypeCatalog::codeForTypeId($typeId)
                ?? HrmsEmployeeTypeCatalog::CODE_REGULAR;
            $canonical = HrmsEmployeeTypeCatalog::canonicalizeCode($code) ?? $code;

            if (! self::employmentTypeOverviewIsAllowed($canonical, $allowedCodes)) {
                continue;
            }

            $regular = 0;
            $deputation = 0;
            $count = 0;

            if ($baseQuery !== null) {
                if ($canonical === HrmsEmployeeTypeCatalog::CODE_REGULAR) {
                    $regular = (int) (clone $baseQuery)->where('employeeTypeId', $typeId)->count();
                    $deputation = $deputationTypeId
                        ? (int) (clone $baseQuery)->where('employeeTypeId', $deputationTypeId)->count()
                        : 0;
                    $count = $regular + $deputation;
                } else {
                    $count = (int) (clone $baseQuery)->where('employeeTypeId', $typeId)->count();
                }
            }

            $key = $canonical === HrmsEmployeeTypeCatalog::CODE_REGULAR
                ? 'regular_deputation'
                : $canonical;

            $types[] = [
                'key' => $key,
                'label' => (string) $label,
                'employeeTypeId' => $typeId,
                'color' => $colors[$canonical] ?? '#4b62be',
                'count' => $count,
                'regular' => $regular,
                'deputation' => $deputation,
            ];
        }

        return [
            'types' => $types,
            'totals' => [
                'total' => (int) collect($types)->sum('count'),
            ],
        ];
    }

    /**
     * @return array{types: list<array<string, mixed>>, totals: array{total: int}}
     */
    public static function emptyEmployeesByEmploymentTypeOverview(): array
    {
        return [
            'types' => [],
            'totals' => ['total' => 0],
        ];
    }

    /**
     * Live employee headcount by office placement
     * (same rules as {@see HrmsEmployeeRecordsTable::employeeOfficeLabel()}):
     * Sub Office if orgSubOfficeId set, else Regional if orgRegionalOfficeId set, else Head Office.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     types: list<array{key: string, label: string, color: string, count: int}>,
     *     totals: array{total: int}
     * }
     */
    public static function employeesByOfficeOverview(
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        return self::rememberAggregate('employees_by_office', [
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'employees' => self::employeeIdsCachePart($employeeIds),
        ], static function () use ($employeeIds, $from, $to): array {
            $definitions = [
                [
                    'key' => HrmsOfficeScope::HEAD_OFFICE,
                    'label' => HrmsOfficeScope::label(HrmsOfficeScope::HEAD_OFFICE),
                    'color' => '#185fa5',
                ],
                [
                    'key' => HrmsOfficeScope::REGIONAL_OFFICE,
                    'label' => HrmsOfficeScope::label(HrmsOfficeScope::REGIONAL_OFFICE),
                    'color' => '#06b6d4',
                ],
                [
                    'key' => HrmsOfficeScope::SUB_OFFICE,
                    'label' => HrmsOfficeScope::label(HrmsOfficeScope::SUB_OFFICE),
                    'color' => '#f59e0b',
                ],
            ];

            $counts = [
                HrmsOfficeScope::HEAD_OFFICE => 0,
                HrmsOfficeScope::REGIONAL_OFFICE => 0,
                HrmsOfficeScope::SUB_OFFICE => 0,
            ];

            if (! self::emptyEmployeeIds($employeeIds)
                && Schema::hasTable('hrms_employees')
                && Schema::hasColumn('hrms_employees', 'orgRegionalOfficeId')
                && Schema::hasColumn('hrms_employees', 'orgSubOfficeId')
            ) {
                $baseQuery = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);
                if ($from !== null && $to !== null) {
                    $baseQuery = self::applyEmployedDuringDateRange($baseQuery, $from, $to);
                }

                $row = (clone $baseQuery)
                    ->selectRaw('
                        SUM(CASE WHEN orgSubOfficeId IS NOT NULL THEN 1 ELSE 0 END) as sub_office_count,
                        SUM(CASE WHEN orgSubOfficeId IS NULL AND orgRegionalOfficeId IS NOT NULL THEN 1 ELSE 0 END) as regional_office_count,
                        SUM(CASE WHEN orgSubOfficeId IS NULL AND orgRegionalOfficeId IS NULL THEN 1 ELSE 0 END) as head_office_count
                    ')
                    ->first();

                $counts[HrmsOfficeScope::SUB_OFFICE] = (int) ($row->sub_office_count ?? 0);
                $counts[HrmsOfficeScope::REGIONAL_OFFICE] = (int) ($row->regional_office_count ?? 0);
                $counts[HrmsOfficeScope::HEAD_OFFICE] = (int) ($row->head_office_count ?? 0);
            }

            $types = array_map(
                static fn (array $definition): array => [
                    'key' => $definition['key'],
                    'label' => $definition['label'],
                    'color' => $definition['color'],
                    'count' => (int) ($counts[$definition['key']] ?? 0),
                ],
                $definitions,
            );

            return [
                'types' => $types,
                'totals' => [
                    'total' => (int) array_sum($counts),
                ],
            ];
        });
    }

    /**
     * @return array{types: list<array<string, mixed>>, totals: array{total: int}}
     */
    public static function emptyEmployeesByOfficeOverview(): array
    {
        return [
            'types' => [],
            'totals' => ['total' => 0],
        ];
    }

    /**
     * Empty by-type sanctioned-strength overview (first paint / no catalog).
     *
     * @return array{
     *     types: list<array<string, mixed>>,
     *     totals: array{total: int, filled: int, vacant: int, fillRate: int}
     * }
     */
    public static function emptySanctionedStrengthByEmploymentType(): array
    {
        return [
            'types' => [],
            'totals' => [
                'total' => 0,
                'filled' => 0,
                'vacant' => 0,
                'fillRate' => 0,
            ],
        ];
    }

    /**
     * Empty sanctioned-strength payload for first paint (before deferred Livewire load).
     *
     * @return array<string, mixed>
     */
    public static function emptySanctionedStrengthDataset(): array
    {
        return [
            'title' => 'Approved posts & vacancy summary',
            'source' => 'deferred',
            'asOf' => null,
            'employeeTypeId' => null,
            'employeeTypeCode' => null,
            'rows' => [],
            'footnotes' => [],
            'naibQasidByOffice' => [],
        ];
    }
}
