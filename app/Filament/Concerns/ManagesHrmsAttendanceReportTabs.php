<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\HrmsAttendance;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

trait ManagesHrmsAttendanceReportTabs
{
    public const ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m). */
    public string $calendarMonth = '';

    /** Synced to ?tab= for deep links (registration_sys applications pattern). */
    #[Url(as: 'tab', history: true, except: HrmsAttendanceTabs::DAILY)]
    public string $attendanceViewTab = HrmsAttendanceTabs::DAILY;

    public ?int $detailEmployeeId = null;

    /**
     * @return list<string>
     */
    protected function attendanceReportTabIds(): array
    {
        return [
            self::ATTENDANCE_TAB_DAILY,
            self::ATTENDANCE_TAB_MONTHLY,
        ];
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, $this->attendanceReportTabIds(), true)) {
            return;
        }

        $this->attendanceViewTab = $tab;
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
    }

    /**
     * @return array{from: string, to: string, effectiveFrom: string, effectiveTo: string, workingDays: int}
     */
    public function resolvedMonthlyReportPeriod(): array
    {
        $service = app(HrmsAttendanceReportService::class);
        $today = now()->format('Y-m-d');

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        $hasMonth = is_string($this->calendarMonth) && preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth) === 1;

        if ($hasMonth && ($from === null || $to === null)) {
            $month = \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth);
            $from ??= $month->copy()->startOfMonth()->format('Y-m-d');
            $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
            $to ??= ($monthEnd > $today ? $today : $monthEnd);
        }

        // Partial range: fill the missing bound without inventing a full current-month default.
        if ($from !== null && $to === null) {
            $to = $today;
        }
        if ($to !== null && $from === null) {
            $from = $to;
        }

        if ($from === null || $to === null) {
            $from = $today;
            $to = $today;
        }

        if ($from > $today) {
            $from = $today;
        }
        if ($to > $today) {
            $to = $today;
        }
        if ($from > $to) {
            $from = $to;
        }

        $bounds = $this->effectivePeriodBounds($from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'effectiveFrom' => $bounds['from'],
            'effectiveTo' => $bounds['to'],
            'workingDays' => $service->countWeekdaysInRange($bounds['from'], $bounds['to']),
        ];
    }

    protected function hasMonthlyPeriodSelected(): bool
    {
        return $this->resolveAttendanceFilterDateYmd($this->dateFrom) !== null
            || $this->resolveAttendanceFilterDateYmd($this->dateTo) !== null
            || (is_string($this->calendarMonth) && preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth) === 1);
    }

    /**
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int}
     */
    public function summarizeEmployeeAttendance(HrmsEmployee $employee, int $workingDays): array
    {
        return app(HrmsAttendanceReportService::class)->summarizeEmployee(
            $workingDays,
            (int) ($employee->presentDaysCount ?? 0),
            (int) ($employee->onLeaveDaysCount ?? 0),
        );
    }

    /**
     * @return array{from: string, to: string}
     */
    protected function effectivePeriodBounds(string $from, string $to): array
    {
        $today = now()->format('Y-m-d');
        $effectiveTo = $to > $today ? $today : $to;
        $effectiveFrom = $from > $effectiveTo ? $effectiveTo : $from;

        return [
            'from' => $effectiveFrom,
            'to' => $effectiveTo,
        ];
    }

    public function monthlyReportPeriodLabel(): string
    {
        $period = $this->resolvedMonthlyReportPeriod();

        try {
            $from = \Carbon\Carbon::parse($period['effectiveFrom'])->format('M j, Y');
            $to = \Carbon\Carbon::parse($period['effectiveTo'])->format('M j, Y');

            return $from === $to ? $from : "{$from} — {$to}";
        } catch (\Throwable) {
            return $period['effectiveFrom'].' — '.$period['effectiveTo'];
        }
    }

    /**
     * @return LengthAwarePaginator<int, HrmsAttendance>
     */
    public function getDailyRecords(): LengthAwarePaginator
    {
        $query = $this->applyDailyTabFilters(HrmsAttendance::query()->with([
            'attendanceType',
            'employee.designation:id,name',
            'employee.orgWing:id,name',
            'employee.orgSection:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,name',
        ]));

        $this->applySheetAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    /**
     * @return LengthAwarePaginator<int, HrmsAttendance>
     */
    public function getMonthlyRecords(): LengthAwarePaginator
    {
        $query = $this->applyMonthlyTabFilters(HrmsAttendance::query()->with([
            'attendanceType',
            'employee.designation:id,name',
            'employee.orgWing:id,name',
            'employee.orgSection:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,name',
        ]));

        $this->applySheetAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function openEmployeeDetail(int $employeeId): void
    {
        $this->detailEmployeeId = $employeeId;
    }

    public function closeEmployeeDetail(): void
    {
        $this->detailEmployeeId = null;
    }

    public function getDetailEmployee(): ?HrmsEmployee
    {
        if ($this->detailEmployeeId === null) {
            return null;
        }

        return HrmsEmployee::query()->find($this->detailEmployeeId);
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function getEmployeeDetailRecords(): Collection
    {
        if ($this->detailEmployeeId === null) {
            return collect();
        }

        $period = $this->resolvedMonthlyReportPeriod();

        return app(HrmsAttendanceReportService::class)->dayRecordsForEmployee(
            $this->detailEmployeeId,
            $period['effectiveFrom'],
            $period['effectiveTo'],
        );
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return match ($this->attendanceViewTab) {
            self::ATTENDANCE_TAB_MONTHLY => $this->exportMonthlyCsv(),
            default => $this->exportDailyCsv(),
        };
    }

    private function exportDailyCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        $suffix = $day ?? 'all';

        return $this->exportSheetCsv(
            $this->applyDailyTabFilters(HrmsAttendance::query()->with([
                'attendanceType',
                'employee.designation:id,name',
                'employee.orgWing:id,name',
                'employee.orgSection:id,name',
                'employee.orgRegionalOffice:id,name',
                'employee.orgSubOffice:id,name',
                'employee.orgHead:id,name',
            ])),
            'attendance-records-'.$suffix.'.csv',
        );
    }

    private function exportMonthlyCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $suffix = 'all';
        if ($this->hasMonthlyPeriodSelected()) {
            $period = $this->resolvedMonthlyReportPeriod();
            $suffix = $period['effectiveFrom'].'-'.$period['effectiveTo'];
        }

        return $this->exportSheetCsv(
            $this->applyMonthlyTabFilters(HrmsAttendance::query()->with([
                'attendanceType',
                'employee.designation:id,name',
                'employee.orgWing:id,name',
                'employee.orgSection:id,name',
                'employee.orgRegionalOffice:id,name',
                'employee.orgSubOffice:id,name',
                'employee.orgHead:id,name',
            ])),
            'attendance-records-'.$suffix.'.csv',
        );
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    private function exportSheetCsv(Builder $query, string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $query
            ->orderByDesc('attendanceDate')
            ->orderBy('employeeName')
            ->get();

        $data = $rows->map(fn (HrmsAttendance $row): array => $this->mapAttendanceRowForExport($row))->all();

        return $this->streamAttendanceCsv(
            $filename,
            ['Name', 'Designation', 'Wing', 'Date', 'Status', 'In', 'Out'],
            $data,
        );
    }

    /**
     * @return list<string|int|null>
     */
    private function mapAttendanceRowForExport(HrmsAttendance $row): array
    {
        return [
            $row->employeeName ?? $row->employee?->full_name ?? '',
            $row->displayDesignation(),
            $row->displayWing(),
            $row->attendanceDate?->format('d/m/Y') ?? (string) $row->attendanceDate,
            $row->statusLabel(),
            $row->checkInTime ? $this->formatTimeForExport((string) $row->checkInTime) : '',
            $row->checkOutTime ? $this->formatTimeForExport((string) $row->checkOutTime) : '',
        ];
    }

    private function formatTimeForExport(string $time): string
    {
        try {
            return \Carbon\Carbon::parse($time)->format('g:i:s A');
        } catch (\Throwable) {
            return $time;
        }
    }

    public function updatedReportDay(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null && $day > $todayYmd) {
            $this->reportDay = now()->format('d-m-Y');
        }

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedCalendarMonth(): void
    {
        $current = now()->format('Y-m');
        $today = now()->copy();

        // Allow empty month (no auto-select). Only sync From/To when a valid month is chosen.
        if ($this->calendarMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            $this->calendarMonth = '';
            $this->page = 1;
            $this->closeEmployeeDetail();

            return;
        }

        if ($this->calendarMonth > $current) {
            $this->calendarMonth = $current;
        }

        $month = \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth);
        $this->dateFrom = $month->copy()->startOfMonth()->format('d-m-Y');
        $monthEnd = $month->copy()->endOfMonth();
        $this->dateTo = $monthEnd->gt($today) ? $today->format('d-m-Y') : $monthEnd->format('d-m-Y');

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    protected function syncCalendarMonthFromDateFrom(): void
    {
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $this->calendarMonth = substr($from, 0, 7);
        }
    }

    public function updatedAttendanceDateFrom(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $from > $todayYmd) {
            $this->dateFrom = now()->format('d-m-Y');
            $from = $todayYmd;
        }

        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateTo = $this->dateFrom;
        }

        $this->syncCalendarMonthFromDateFrom();

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedAttendanceDateTo(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($to !== null && $to > $todayYmd) {
            $this->dateTo = now()->format('d-m-Y');
            $to = $todayYmd;
        }

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateFrom = $this->dateTo;
        }

        $this->syncCalendarMonthFromDateFrom();

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function dailyAttendanceStatusFilterOptionsForList(): array
    {
        return HrmsAttendanceStatuses::filterOptions(includeAll: true);
    }

    protected function hasAttendanceReportFiltersActive(): bool
    {
        return match ($this->attendanceViewTab) {
            self::ATTENDANCE_TAB_DAILY => $this->hasDailyFiltersActive(),
            self::ATTENDANCE_TAB_MONTHLY => $this->hasMonthlyFiltersActive(),
            default => false,
        };
    }

    protected function hasDailyFiltersActive(): bool
    {
        return filled($this->reportDay)
            || filled($this->statusFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function hasMonthlyFiltersActive(): bool
    {
        return filled($this->calendarMonth)
            || filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->statusFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function resetAttendanceReportTabFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeFilter = '';
        $this->reportDay = '';
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;

        $this->applyAttendanceReportTabDefaults();
    }

    protected function applyAttendanceReportTabDefaults(): void
    {
        if ($this->attendanceViewTab === self::ATTENDANCE_TAB_DAILY) {
            // Daily date filter starts empty — no default day selected.
            $this->reportDay = '';
        } elseif ($this->attendanceViewTab === self::ATTENDANCE_TAB_MONTHLY) {
            // Monthly From / To / Month start empty — no auto-selected dates.
            $this->calendarMonth = '';
            $this->dateFrom = '';
            $this->dateTo = '';
        }
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyDailyTabFilters(Builder $query): Builder
    {
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null) {
            if ($day > $today) {
                $day = $today;
            }
            $query->whereDate('attendanceDate', $day);
        }

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);

        return $query;
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyMonthlyTabFilters(Builder $query): Builder
    {
        if ($this->hasMonthlyPeriodSelected()) {
            $period = $this->resolvedMonthlyReportPeriod();

            $query->whereDate('attendanceDate', '>=', $period['effectiveFrom'])
                ->whereDate('attendanceDate', '<=', $period['effectiveTo']);
        }

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);

        return $query;
    }

    /**
     * Attendance Daily / Monthly (and exports): same visibility as Admin.
     * AD-II owns this module for the whole workforce — do not filter by
     * employment-type ownership or manager hierarchy.
     *
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyAttendanceHierarchyScope(Builder $query): void
    {
        // Unrestricted on purpose (Admin-equivalent for Attendance).
    }

    protected function applyAttendanceEmployeeSearchFilter(Builder $query): void
    {
        if ($this->tableSearch === '') {
            return;
        }

        $search = '%'.$this->tableSearch.'%';
        $query->where(function (Builder $q) use ($search): void {
            $q->where('employeeName', 'LIKE', $search)
                ->orWhere('employeeTitle', 'LIKE', $search)
                ->orWhere('wing', 'LIKE', $search)
                ->orWhereHas('employee', function (Builder $employeeQuery) use ($search): void {
                    $employeeQuery->where('fullName', 'LIKE', $search)
                        ->orWhere('employeeCode', 'LIKE', $search)
                        ->orWhere('email', 'LIKE', $search);
                });
        });
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applySheetAttendanceSort(Builder $query): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $column = $this->sortColumn;

        if ($column === 'employee') {
            $query->orderBy('employeeName', $dir);
        } elseif ($column === 'title') {
            $query->orderBy('employeeTitle', $dir);
        } elseif ($column === 'wing') {
            $query->orderBy('wing', $dir);
        } elseif ($column === 'status') {
            $query->orderBy('attendanceTypeId', $dir);
        } elseif ($column && in_array($column, ['attendanceDate', 'checkInTime', 'checkOutTime'], true)) {
            $query->orderBy($column, $dir);
        } else {
            $query->orderByDesc('attendanceDate')->orderBy('employeeName');
        }
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmployeeSummaryFilters(Builder $query, string $dateFrom, string $dateTo): Builder
    {
        // Attendance summaries are not limited by AD employment-type ownership.

        if ($this->employeeFilter !== '') {
            $query->where('id', (int) $this->employeeFilter);
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('fullName', 'LIKE', $search)
                    ->orWhere('employeeCode', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search);
            });
        }

        return $query;
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmployeeSummarySort(Builder $query, int $workingDays): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->orderBy($table.'.fullName', $dir);
        } elseif ($this->sortColumn === 'presentDays') {
            $query->orderBy('presentDaysCount', $dir);
        } elseif ($this->sortColumn === 'absentDays') {
            $query->orderByRaw(
                '('.$workingDays.' - COALESCE(presentDaysCount, 0) - COALESCE(onLeaveDaysCount, 0)) '.$dir
            );
        } else {
            $query->orderBy($table.'.fullName');
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    protected function streamAttendanceCsv(string $filename, array $headers, array $rows): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
