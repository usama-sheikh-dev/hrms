<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\HrmsAttendance;
use App\Support\HrmsAttendanceTabs;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

trait ManagesHrmsAttendanceReportTabs
{
    public const ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m). */
    public string $calendarMonth = '';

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

        if ($from === null || $to === null) {
            $monthYm = preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)
                ? $this->calendarMonth
                : now()->format('Y-m');
            $month = \Carbon\Carbon::createFromFormat('Y-m', $monthYm);
            $from ??= $month->copy()->startOfMonth()->format('Y-m-d');
            $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
            $to ??= ($monthEnd > $today ? $today : $monthEnd);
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
        $query = $this->applyDailyTabFilters(HrmsAttendance::query())
            ->with(['employee.designation']);

        $this->applyDailyAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    /**
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getAttendanceSummaryRecords(): LengthAwarePaginator
    {
        $period = $this->resolvedMonthlyReportPeriod();
        $query = $this->applyEmployeeSummaryFilters(
            app(HrmsAttendanceReportService::class)->employeeSummaryQuery(
                $period['effectiveFrom'],
                $period['effectiveTo'],
            ),
            $period['effectiveFrom'],
            $period['effectiveTo'],
        );

        $this->applyEmployeeSummarySort($query, $period['workingDays']);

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
            self::ATTENDANCE_TAB_MONTHLY => $this->exportMonthlySummaryCsv(),
            default => $this->exportDailyCsv(),
        };
    }

    private function exportDailyCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->applyDailyTabFilters(HrmsAttendance::query())
            ->with(['employee'])
            ->orderByDesc('attendanceDate')
            ->orderBy('employeeId')
            ->get();

        $data = $rows->map(fn (HrmsAttendance $row): array => [
            $row->attendanceDate?->format('Y-m-d') ?? (string) $row->attendanceDate,
            $row->employee?->employeeCode ?? '',
            trim(($row->employee?->firstName ?? '').' '.($row->employee?->lastName ?? '')),
            $row->status ?? '',
            $row->checkInTime ?? '',
            $row->checkOutTime ?? '',
        ])->all();

        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay) ?? now()->format('Y-m-d');

        return $this->streamAttendanceCsv(
            'attendance-records-'.$day.'.csv',
            ['Date', 'Employee Code', 'Employee', 'Status', 'Check In', 'Check Out'],
            $data,
        );
    }

    private function exportMonthlySummaryCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $period = $this->resolvedMonthlyReportPeriod();
        $query = $this->applyEmployeeSummaryFilters(
            app(HrmsAttendanceReportService::class)->employeeSummaryQuery(
                $period['effectiveFrom'],
                $period['effectiveTo'],
            ),
            $period['effectiveFrom'],
            $period['effectiveTo'],
        );
        $this->applyEmployeeSummarySort($query, $period['workingDays']);

        $rows = $query->get()->map(function (HrmsEmployee $employee) use ($period): array {
            $stats = $this->summarizeEmployeeAttendance($employee, $period['workingDays']);

            return [
                trim($employee->firstName.' '.$employee->lastName),
                $employee->employeeCode,
                $stats['workingDays'],
                $stats['presentDays'],
                $stats['absentDays'],
            ];
        })->all();

        return $this->streamAttendanceCsv(
            'attendance-summary-'.$period['effectiveFrom'].'-'.$period['effectiveTo'].'.csv',
            [
                __('Employee Name'),
                __('Employee Code'),
                __('Total Working Days'),
                __('Present Days'),
                __('Absent Days'),
            ],
            $rows,
        );
    }

    public function updatedReportDay(): void
    {
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null && $day > $today) {
            $this->reportDay = $today;
        }

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedCalendarMonth(): void
    {
        $current = now()->format('Y-m');
        $today = now()->format('Y-m-d');

        if ($this->calendarMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            $this->calendarMonth = $current;
        } elseif ($this->calendarMonth > $current) {
            $this->calendarMonth = $current;
        }

        $month = \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth);
        $this->dateFrom = $month->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
        $this->dateTo = $monthEnd > $today ? $today : $monthEnd;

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
        $today = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $from > $today) {
            $this->dateFrom = $today;
            $from = $today;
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
        $today = now()->format('Y-m-d');
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($to !== null && $to > $today) {
            $this->dateTo = $today;
            $to = $today;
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
        return [
            ['id' => 'present', 'name' => __('Present')],
            ['id' => 'absent', 'name' => __('Absent')],
        ];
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
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay) ?? $today;

        return $day !== $today
            || filled($this->statusFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function hasMonthlyFiltersActive(): bool
    {
        $today = now()->format('Y-m-d');
        $defaultFrom = now()->startOfMonth()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom) ?? $defaultFrom;
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo) ?? $today;

        return $this->calendarMonth !== now()->format('Y-m')
            || $from !== $defaultFrom
            || $to !== $today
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
        $today = now()->format('Y-m-d');

        if ($this->attendanceViewTab === self::ATTENDANCE_TAB_DAILY) {
            $this->reportDay = $today;
        } elseif ($this->attendanceViewTab === self::ATTENDANCE_TAB_MONTHLY) {
            $this->calendarMonth = now()->format('Y-m');
            $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
            $this->dateTo = $today;
        }
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyDailyTabFilters(Builder $query): Builder
    {
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay) ?? $today;
        if ($day > $today) {
            $day = $today;
        }
        $query->whereDate('attendanceDate', $day);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if (in_array($this->statusFilter, ['present', 'absent'], true)) {
            $query->where('status', $this->statusFilter);
        } else {
            $query->whereIn('status', ['present', 'absent']);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);

        return $query;
    }

    protected function applyAttendanceEmployeeSearchFilter(Builder $query): void
    {
        if ($this->tableSearch === '') {
            return;
        }

        $search = '%'.$this->tableSearch.'%';
        $query->whereHas('employee', function (Builder $q) use ($search): void {
            $q->where('firstName', 'LIKE', $search)
                ->orWhere('lastName', 'LIKE', $search)
                ->orWhere('employeeCode', 'LIKE', $search)
                ->orWhere('email', 'LIKE', $search);
        });
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyDailyAttendanceSort(Builder $query): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $column = $this->sortColumn;

        if ($column === 'employee') {
            $query->join('hrms_employees as emp', 'hrms_attendance.employeeId', '=', 'emp.id')
                ->orderBy('emp.firstName', $dir)
                ->orderBy('emp.lastName', $dir)
                ->select('hrms_attendance.*');
        } elseif ($column && in_array($column, ['attendanceDate', 'status', 'checkInTime', 'checkOutTime'], true)) {
            $query->orderBy($column, $dir);
        } else {
            $query->orderByDesc('attendanceDate')->orderBy('employeeId');
        }
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmployeeSummaryFilters(Builder $query, string $dateFrom, string $dateTo): Builder
    {
        if ($this->employeeFilter !== '') {
            $query->where('id', (int) $this->employeeFilter);
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('firstName', 'LIKE', $search)
                    ->orWhere('lastName', 'LIKE', $search)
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
            $query->orderBy($table.'.lastName', $dir)->orderBy($table.'.firstName', $dir);
        } elseif ($this->sortColumn === 'presentDays') {
            $query->orderBy('presentDaysCount', $dir);
        } elseif ($this->sortColumn === 'absentDays') {
            $query->orderByRaw(
                '('.$workingDays.' - COALESCE(presentDaysCount, 0) - COALESCE(onLeaveDaysCount, 0)) '.$dir
            );
        } else {
            $query->orderBy($table.'.lastName')->orderBy($table.'.firstName');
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
