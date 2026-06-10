<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\Hrms;
use App\Support\HrmsOrganogram;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class HrmsReportAttendance extends Page
{
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    public const TAB_DAILY = 'daily';

    public const TAB_MONTHLY = 'monthly';

    protected static ?string $title = 'Attendance Reports';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.attendance-report';

    public string $activeTab = self::TAB_DAILY;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: Y-m. */
    public string $calendarMonth = '';

    public ?int $detailEmployeeId = null;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_ATTENDANCE;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, [self::TAB_DAILY, self::TAB_MONTHLY], true)) {
            $this->setActiveTab($tab);
        } else {
            $this->applyTabFilterDefaults();
        }
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, [self::TAB_DAILY, self::TAB_MONTHLY], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->closeEmployeeDetail();
        $this->resetAttendanceListFilters();
    }

    public function getListBoxTitle(): string
    {
        return HrmsOrganogram::listBoxTitle(__('Attendance'));
    }

    /**
     * @return array{from: string, to: string, effectiveFrom: string, effectiveTo: string, workingDays: int}
     */
    public function resolvedMonthlyReportPeriod(): array
    {
        $service = app(HrmsAttendanceReportService::class);

        $currentMonth = now()->format('Y-m');
        $ym = preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)
            ? $this->calendarMonth
            : $currentMonth;
        if ($ym > $currentMonth) {
            $ym = $currentMonth;
        }
        [$year, $month] = array_map('intval', explode('-', $ym));
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));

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
        $effectiveFrom = $from;

        return [
            'from' => $effectiveFrom,
            'to' => $effectiveTo,
        ];
    }

    public function monthlyReportMonthLabel(): string
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            return '—';
        }

        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth)->format('F Y');
        } catch (\Throwable) {
            return $this->calendarMonth;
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

    public function resetFilters(): void
    {
        $this->closeEmployeeDetail();
        $this->resetAttendanceListFilters();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return match ($this->activeTab) {
            self::TAB_MONTHLY => $this->exportMonthlySummaryCsv(),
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

        return $this->downloadCsv(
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

        return $this->downloadCsv(
            'attendance-summary-'.$this->calendarMonth.'.csv',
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

    public function updatedCalendarMonth(): void
    {
        $currentMonth = now()->format('Y-m');
        if (preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth) && $this->calendarMonth > $currentMonth) {
            $this->calendarMonth = $currentMonth;
        }

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'activeTab' => $this->activeTab,
            'listBoxTitle' => $this->getListBoxTitle(),
            'statusOptions' => $this->dailyAttendanceStatusFilterOptionsForList(),
            'showFiltersReset' => $this->hasAttendanceListFiltersActive(),
            'reportPeriod' => $this->activeTab === self::TAB_MONTHLY
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];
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

        $this->applyEmployeeSearchFilter($query);

        return $query;
    }

    protected function applyEmployeeSearchFilter(Builder $query): void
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

    protected function hasAttendanceListFiltersActive(): bool
    {
        return match ($this->activeTab) {
            self::TAB_DAILY => $this->hasDailyFiltersActive(),
            self::TAB_MONTHLY => $this->hasMonthlyFiltersActive(),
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
        return filled($this->tableSearch)
            || (filled($this->calendarMonth) && $this->calendarMonth !== now()->format('Y-m'))
            || filled($this->sortColumn);
    }

    protected function resetAttendanceListFilters(): void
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

        $this->applyTabFilterDefaults();
    }

    protected function applyTabFilterDefaults(): void
    {
        match ($this->activeTab) {
            self::TAB_DAILY => $this->reportDay = now()->format('Y-m-d'),
            self::TAB_MONTHLY => $this->calendarMonth = now()->format('Y-m'),
            default => null,
        };
    }
}
