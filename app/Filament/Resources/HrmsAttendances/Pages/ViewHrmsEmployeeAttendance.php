<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\Hrms;
use App\Support\HrmsAttendanceStatuses;
use Filament\Resources\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class ViewHrmsEmployeeAttendance extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsAttendanceReportTabs;

    protected static string $resource = HrmsAttendanceResource::class;

    protected string $view = 'filament.resources.hrms.attendances.view-hrms-employee-attendance';

    /** Route param id — must not share the name of a typed Eloquent property. */
    public int $employeeId = 0;

    public ?HrmsEmployee $attendanceEmployee = null;

    public string $tableSearch = '';

    public int $tableRecordsPerPage = 25;

    public int $page = 1;

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    /** '' = all statuses. */
    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(int|string $employee): void
    {
        abort_unless(HrmsAttendanceResource::canViewAny(), 403);

        $this->employeeId = (int) $employee;
        $this->attendanceEmployee = HrmsEmployee::query()
            ->with([
                'designation:id,name',
                'orgWing:id,name',
            ])
            ->findOrFail($this->employeeId);

        $this->attendanceViewTab = self::ATTENDANCE_TAB_DAILY;
        $this->employeeFilter = (string) $this->employeeId;
        $this->applyCurrentMonthPeriodDefaults();
    }

    public function getAttendanceEmployee(): HrmsEmployee
    {
        if ($this->attendanceEmployee instanceof HrmsEmployee) {
            return $this->attendanceEmployee;
        }

        $this->attendanceEmployee = HrmsEmployee::query()
            ->with([
                'designation:id,name',
                'orgWing:id,name',
            ])
            ->findOrFail($this->employeeId);

        return $this->attendanceEmployee;
    }

    /**
     * @return array<int, string>
     */
    public function getPageClasses(): array
    {
        return ['fi-resource-view-record-page'];
    }

    public function getTitle(): string
    {
        return __('Attendance').' — '.$this->getAttendanceEmployee()->full_name;
    }

    public static function canAccess(array $parameters = []): bool
    {
        return HrmsAttendanceResource::canViewAny();
    }

    public function updatedDateFrom(): void
    {
        $this->updatedAttendanceDateFrom();
    }

    public function updatedDateTo(): void
    {
        $this->updatedAttendanceDateTo();
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['attendanceDate', 'checkInTime', 'checkOutTime'], true) ? 'desc' : 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        if ($this->sortColumn === $column) {
            return $this->sortDirection;
        }

        return null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function resetFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->applyCurrentMonthPeriodDefaults();
        $this->dispatchFiltersReset();
    }

    /**
     * @return LengthAwarePaginator<int, HrmsAttendance>
     */
    public function getEmployeeAttendanceRecords(): LengthAwarePaginator
    {
        $query = HrmsAttendance::query()->with([
            'attendanceType',
            'employee.designation:id,name',
            'employee.orgWing:id,name',
            'employee.orgSection:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,name',
        ])->where('employeeId', $this->employeeId);

        if ($this->hasMonthlyPeriodSelected()) {
            $period = $this->resolvedMonthlyReportPeriod();
            $query->whereDate('attendanceDate', '>=', $period['effectiveFrom'])
                ->whereDate('attendanceDate', '<=', $period['effectiveTo']);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);
        $this->applySheetAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    /**
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int, attendancePercent: float}
     */
    public function getEmployeePeriodSummary(): array
    {
        $period = $this->resolvedMonthlyReportPeriod();
        $service = app(HrmsAttendanceReportService::class);

        $row = $service->employeeSummaryQuery($period['effectiveFrom'], $period['effectiveTo'])
            ->whereKey($this->employeeId)
            ->first();

        if ($row === null) {
            return $service->summarizeEmployee($period['workingDays'], 0, 0);
        }

        return $this->summarizeEmployeeAttendance($row, $period['workingDays']);
    }

    public function employeeWiseIndexUrl(): string
    {
        return HrmsAttendanceResource::getUrl('index').'?tab='.urlencode(self::ATTENDANCE_TAB_EMPLOYEE_WISE);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'breadcrumbLabel' => HrmsAttendanceResource::getNavigationLabel() ?? 'Attendance',
            'statusOptions' => HrmsAttendanceStatuses::filterOptions(includeAll: true),
            'showFiltersReset' => $this->hasMonthlyFiltersActive(),
            'canEditList' => Hrms::can(Auth::user(), 'HRMS_ATTENDANCE', 'update'),
            'summary' => $this->getEmployeePeriodSummary(),
            'periodLabel' => $this->monthlyReportPeriodLabel(),
            'attendanceEmployee' => $this->getAttendanceEmployee(),
        ];
    }
}
