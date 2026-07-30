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
use App\Models\HrmsOrgUnit;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsEmployeeTypeCatalog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only executive dashboard KPIs — reads stored rows only, no business logic.
 *
 * Optional `$employeeIds`:
 * - null = unrestricted (Admin / Director)
 * - list = scope employee-derived counts to those ids (AD-I / AD-II)
 * - [] = zero-safe empty payloads
 */
final class HrmsDashboardMetrics
{
    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function constrainEmployeesQuery(Builder $query, ?array $employeeIds): Builder
    {
        if ($employeeIds === null) {
            return $query;
        }

        if ($employeeIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->getModel()->getTable().'.id', $employeeIds);
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function emptyEmployeeIds(?array $employeeIds): bool
    {
        return is_array($employeeIds) && $employeeIds === [];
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

        if ($employeeIds !== null) {
            if ($employeeIds === []) {
                return 0;
            }
            $query->whereIn('employeeId', $employeeIds);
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
     * @param  list<int>|null  $employeeIds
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

        $employees = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);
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
    public static function employeesByGender(?array $employeeIds = null): array
    {
        if (self::emptyEmployeeIds($employeeIds)) {
            return ['male' => 0, 'female' => 0, 'others' => 0, 'total' => 0];
        }

        $base = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);

        $male = (clone $base)
            ->whereRaw('LOWER(TRIM(COALESCE(gender, ""))) = ?', ['male'])
            ->count();
        $female = (clone $base)
            ->whereRaw('LOWER(TRIM(COALESCE(gender, ""))) = ?', ['female'])
            ->count();
        $total = (clone $base)->count();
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
        $employees = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds);
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();

        $pendingLeave = self::pendingLeaveCount($employeeIds);
        if ($from !== null && $to !== null && Schema::hasTable('hrms_leave_requests')) {
            $pendingQuery = HrmsLeaveRequest::query()
                ->where('status', 'pending')
                ->whereDate('createdAt', '>=', $from->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $to->format('Y-m-d'));
            if ($employeeIds !== null) {
                if ($employeeIds === []) {
                    $pendingLeave = 0;
                } else {
                    $pendingLeave = $pendingQuery->whereIn('employeeId', $employeeIds)->count();
                }
            } else {
                $pendingLeave = $pendingQuery->count();
            }
        }

        return [
            'onDeputation' => (clone $employees)
                ->active()
                ->whereHas('employeeType', static fn (Builder $query): Builder => $query->where('code', 'deputation'))
                ->count(),
            'openPositions' => (int) HrmsJob::query()->where('status', 'open')->sum('positionsCount'),
            'onLeaveToday' => self::onLeaveTodayCount($today, $employeeIds),
            'pendingLeave' => $pendingLeave,
        ];
    }

    /**
     * @param  list<int>|null  $employeeIds
     */
    private static function pendingLeaveCount(?array $employeeIds = null): int
    {
        $query = HrmsLeaveRequest::query()->where('status', 'pending');

        if ($employeeIds !== null) {
            if ($employeeIds === []) {
                return 0;
            }
            $query->whereIn('employeeId', $employeeIds);
        }

        return $query->count();
    }

    /**
     * Calendar-year attendance trends (Jan–Dec): Present, Absent, Late.
     *
     * @param  list<int>|null  $employeeIds
     * @return array{
     *     attendanceTrends: bool,
     *     labels: list<string>,
     *     data: list<int>,
     *     renewalData: list<int>,
     *     submittedData: list<int>,
     *     totalData: list<int>,
     *     summary: array{
     *         presentCount: int,
     *         absentCount: int,
     *         lateCount: int,
     *         totalCount: int
     *     }
     * }
     */
    public static function attendanceTrendsCalendarYear(
        ?Carbon $on = null,
        ?array $employeeIds = null,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array
    {
        $on = ($on ?? Carbon::today())->copy();
        if ($from !== null && $to !== null) {
            $start = $from->copy()->startOfMonth()->startOfDay();
            $end = $to->copy()->endOfMonth()->endOfDay();
        } else {
            $year = (int) $on->year;
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();
        }

        $labels = [];
        $monthKeys = [];
        for ($cursor = $start->copy()->startOfMonth(); $cursor->lte($end); $cursor->addMonth()) {
            $monthKeys[] = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
        }
        if ($monthKeys === []) {
            $monthKeys[] = $on->format('Y-m');
            $labels[] = $on->format('M Y');
        }

        $present = array_fill(0, count($monthKeys), 0);
        $absent = array_fill(0, count($monthKeys), 0);
        $late = array_fill(0, count($monthKeys), 0);

        if (Schema::hasTable('hrms_attendance') && ! self::emptyEmployeeIds($employeeIds)) {
            $query = HrmsAttendance::query()
                ->whereDate('attendanceDate', '>=', $start->format('Y-m-d'))
                ->whereDate('attendanceDate', '<=', $end->format('Y-m-d'));

            if ($employeeIds !== null) {
                $query->whereIn('employeeId', $employeeIds);
            }

            $rows = $query
                ->selectRaw("DATE_FORMAT(attendanceDate, '%Y-%m') as month_key")
                ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardPresentSqlCase().') as present_count')
                ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardAbsentSqlCase().') as absent_count')
                ->selectRaw('SUM('.HrmsAttendanceStatuses::dashboardLateSqlCase().') as late_count')
                ->groupBy('month_key')
                ->get()
                ->keyBy('month_key');

            foreach ($monthKeys as $i => $key) {
                $row = $rows->get($key);
                $present[$i] = (int) ($row->present_count ?? 0);
                $absent[$i] = (int) ($row->absent_count ?? 0);
                $late[$i] = (int) ($row->late_count ?? 0);
            }
        }

        $presentTotal = array_sum($present);
        $absentTotal = array_sum($absent);
        $lateTotal = array_sum($late);

        return [
            'attendanceTrends' => true,
            'qabTrends' => false,
            'labels' => $labels,
            // Reuse registration trend keys so existing chart plumbing can load the payload.
            'data' => $present,
            'renewalData' => $absent,
            'submittedData' => $late,
            'totalData' => array_map(
                static fn (int $p, int $a, int $l): int => $p + $a + $l,
                $present,
                $absent,
                $late
            ),
            'summary' => [
                'presentCount' => $presentTotal,
                'absentCount' => $absentTotal,
                'lateCount' => $lateTotal,
                'totalCount' => $presentTotal + $absentTotal + $lateTotal,
                'newPercent' => 0,
                'renewalPercent' => 0,
                'submittedPercent' => 0,
                'totalApplications' => $presentTotal + $absentTotal + $lateTotal,
            ],
        ];
    }

    /**
     * Calendar-year leave requests by month × leave type (QAB Statistics card).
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
    ): array
    {
        $on = ($on ?? Carbon::today())->copy();
        if ($from !== null && $to !== null) {
            $start = $from->copy()->startOfMonth()->startOfDay();
            $end = $to->copy()->endOfMonth()->endOfDay();
        } else {
            $year = (int) $on->year;
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();
        }

        $labels = [];
        $monthKeys = [];
        for ($cursor = $start->copy()->startOfMonth(); $cursor->lte($end); $cursor->addMonth()) {
            $monthKeys[] = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
        }
        if ($monthKeys === []) {
            $monthKeys[] = $on->format('Y-m');
            $labels[] = $on->format('M Y');
        }
        $monthCount = count($monthKeys);

        $types = collect();
        if (Schema::hasTable('hrms_leave_types')) {
            $types = HrmsLeaveType::query()
                ->active()
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
        }

        $countsByType = [];
        $typeNames = [];
        foreach ($types as $type) {
            $typeId = (int) $type->id;
            $typeNames[] = (string) $type->name;
            $countsByType[$typeId] = array_fill(0, $monthCount, 0);
        }

        if ($types->isNotEmpty() && Schema::hasTable('hrms_leave_requests') && ! self::emptyEmployeeIds($employeeIds)) {
            $query = HrmsLeaveRequest::query()
                ->whereDate('startDate', '>=', $start->format('Y-m-d'))
                ->whereDate('startDate', '<=', $end->format('Y-m-d'))
                ->whereIn('leaveTypeId', $types->pluck('id'));

            if ($employeeIds !== null) {
                $query->whereIn('employeeId', $employeeIds);
            }

            $rows = $query
                ->selectRaw("DATE_FORMAT(startDate, '%Y-%m') as month_key")
                ->selectRaw('leaveTypeId')
                ->selectRaw('COUNT(*) as aggregate')
                ->groupBy('month_key', 'leaveTypeId')
                ->get();

            $monthIndex = array_flip($monthKeys);
            foreach ($rows as $row) {
                $typeId = (int) $row->leaveTypeId;
                $key = (string) $row->month_key;
                if (! isset($countsByType[$typeId], $monthIndex[$key])) {
                    continue;
                }
                $countsByType[$typeId][$monthIndex[$key]] = (int) $row->aggregate;
            }
        }

        $series = [];
        foreach ($types as $type) {
            $typeId = (int) $type->id;
            $series[] = [
                'name' => self::leaveTypeChartLabel((string) $type->name, (string) ($type->code ?? '')),
                'data' => array_values($countsByType[$typeId] ?? array_fill(0, $monthCount, 0)),
            ];
        }

        return [
            'leaveTrends' => true,
            'labels' => $labels,
            'series' => $series,
            'typeNames' => $typeNames,
        ];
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
    public static function employeesByEmployeeType(?array $employeeIds = null): array
    {
        $typeQuery = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name');

        $allowedTypeCodes = HrmsAdPortalAccess::managedEmploymentTypeCodes();
        if ($allowedTypeCodes !== null) {
            $typeQuery->whereIn('code', $allowedTypeCodes);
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

        $countsQuery = self::constrainEmployeesQuery(HrmsEmployee::query(), $employeeIds)
            ->selectRaw('employeeTypeId, COUNT(*) as aggregate')
            ->whereIn('employeeTypeId', $types->pluck('id'))
            ->groupBy('employeeTypeId');

        $counts = $countsQuery->pluck('aggregate', 'employeeTypeId');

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
    public static function employeesByEmployeeTypeMap(?array $employeeIds = null): array
    {
        $data = self::employeesByEmployeeType($employeeIds);
        $map = [];

        foreach ($data['labels'] as $i => $label) {
            $map[(string) $label] = (int) ($data['values'][$i] ?? 0);
        }

        return $map;
    }

    /**
     * Organization structure by organogram level × office scope.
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
     *         sub_office: list<int|null>,
     *         admin_pool: list<int|null>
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
            HrmsOfficeScope::ADMIN_POOL,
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

        if (Schema::hasTable('hrms_org_units')) {
            foreach ($levelByLabel as $label => $level) {
                $query = HrmsOrgUnit::query()
                    ->active()
                    ->where('level', $level);

                if ($level === HrmsOrganogram::LEVEL_WING) {
                    HrmsOrganogram::applyDirectorGeneralWingScope($query);
                }

                foreach ($query->select(['officeScope'])->get() as $row) {
                    $scope = trim((string) ($row->officeScope ?? ''));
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

            foreach (HrmsAttendanceStatuses::names() as $index => $status) {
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
                ->whereRaw('DATE(COALESCE(dateOfSanction, createdAt)) >= ?', [$from->format('Y-m-d')])
                ->whereRaw('DATE(COALESCE(dateOfSanction, createdAt)) <= ?', [$to->format('Y-m-d')]);
        }

        $house = $houseQuery
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(amountPaidForThePeriod), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(standardRentRatePerMonth), 0) as total_rent')
            ->first();

        $medical = $medicalQuery
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
            ->first();

        $housePaid = (float) ($house->total_paid ?? 0);
        $houseRent = (float) ($house->total_rent ?? 0);

        return [
            'houseTotal' => $housePaid > 0 ? $housePaid : $houseRent,
            'houseBudget' => 0.0,
            'houseBalance' => 0.0,
            'houseCount' => (int) ($house->aggregate_count ?? 0),
            'medicalTotal' => (float) ($medical->total_amount ?? 0),
            'medicalBudget' => 0.0,
            'medicalBalance' => 0.0,
            'medicalCount' => (int) ($medical->aggregate_count ?? 0),
        ];
    }

    /**
     * Monthly balance totals for Medical / House sparkline trends (last 9 months).
     *
     * @return array{
     *     medical: array{labels: list<string>, series: array{balance: list<float>}},
     *     house: array{labels: list<string>, series: array{balance: list<float>}}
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
                ->selectRaw("DATE_FORMAT(COALESCE(dateOfSanction, createdAt), '%Y-%m') as month_key")
                ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
                ->whereRaw('COALESCE(dateOfSanction, createdAt) >= ?', [$start->format('Y-m-d')])
                ->whereRaw('COALESCE(dateOfSanction, createdAt) <= ?', [$on->format('Y-m-d')])
                ->groupBy('month_key')
                ->pluck('total_amount', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $medicalSeries[$i] = (float) ($medicalRows[$key] ?? 0);
            }
        }

        if (Schema::hasTable('hrms_employee_house_requisitions')) {
            $houseRows = HrmsEmployeeHouseRequisition::query()
                ->selectRaw("DATE_FORMAT(createdAt, '%Y-%m') as month_key")
                ->selectRaw('COALESCE(SUM(amountPaidForThePeriod), 0) as total_paid')
                ->whereDate('createdAt', '>=', $start->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $on->format('Y-m-d'))
                ->groupBy('month_key')
                ->pluck('total_paid', 'month_key');

            foreach ($monthKeys as $i => $key) {
                $houseSeries[$i] = (float) ($houseRows[$key] ?? 0);
            }
        }

        return [
            'medical' => [
                'labels' => $labels,
                'series' => ['balance' => $medicalSeries],
            ],
            'house' => [
                'labels' => $labels,
                'series' => ['balance' => $houseSeries],
            ],
        ];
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

            if (Schema::hasColumn('hrms_employees', 'deputationCompletionDate')) {
                $deputationBase = (clone $base)->whereHas(
                    'employeeType',
                    static fn (Builder $type): Builder => $type->where('code', HrmsEmployeeTypeCatalog::CODE_DEPUTATION)
                );

                $deputationEndingSoonTotal = (clone $deputationBase)
                    ->whereNotNull('deputationCompletionDate')
                    ->whereDate('deputationCompletionDate', '>=', $on->format('Y-m-d'))
                    ->whereDate('deputationCompletionDate', '<=', $endingHorizon->format('Y-m-d'))
                    ->count();

                $endingRows = (clone $deputationBase)
                    ->whereNotNull('deputationCompletionDate')
                    ->whereDate('deputationCompletionDate', '>=', $start->format('Y-m-d'))
                    ->whereDate('deputationCompletionDate', '<=', $monthEnd->copy()->addDays(90)->format('Y-m-d'))
                    ->selectRaw("DATE_FORMAT(deputationCompletionDate, '%Y-%m') as month_key")
                    ->selectRaw('COUNT(*) as aggregate')
                    ->groupBy('month_key')
                    ->pluck('aggregate', 'month_key');

                foreach ($monthKeys as $i => $key) {
                    $endingSoonSeries[$i] = (float) ($endingRows[$key] ?? 0);
                }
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
     * Sanctioned strength from hrms_posts (falls back to Master Data snapshot).
     *
     * @return array<string, mixed>
     */
    public static function sanctionedStrengthDataCheck(): array
    {
        return \App\Services\Hrms\HrmsSanctionedStrengthService::dataset();
    }
}
