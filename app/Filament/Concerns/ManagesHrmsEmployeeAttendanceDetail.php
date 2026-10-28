<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsAttendanceStatuses;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Shared employee attendance detail behaviour for Attendance resource + Attendance Reports.
 */
trait ManagesHrmsEmployeeAttendanceDetail
{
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

    protected function bootEmployeeAttendanceDetail(int|string $employee): void
    {
        $this->employeeId = (int) $employee;
        $this->attendanceEmployee = HrmsEmployee::query()
            ->with([
                'designation:id,name',
                'orgWing:id,departmentId',
                'orgWing.department:id,name',
            ])
            ->findOrFail($this->employeeId);

        // No default period — show all stored attendance rows until filters are set.
        $this->attendanceViewTab = self::ATTENDANCE_TAB_MONTHLY;
        $this->employeeFilter = (string) $this->employeeId;
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->statusFilter = '';
        $this->tableSearch = '';
    }

    public function getAttendanceEmployee(): HrmsEmployee
    {
        if ($this->attendanceEmployee instanceof HrmsEmployee) {
            return $this->attendanceEmployee;
        }

        $this->attendanceEmployee = HrmsEmployee::query()
            ->with([
                'designation:id,name',
                'orgWing:id,departmentId',
                'orgWing.department:id,name',
            ])
            ->findOrFail($this->employeeId);

        return $this->attendanceEmployee;
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Attendance').' — '.$this->getAttendanceEmployee()->full_name;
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
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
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
            'employee.orgWing:id,departmentId',
            'employee.orgWing.department:id,name',
            'employee.orgSection:id,departmentId',
            'employee.orgSection.department:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,departmentId',
            'employee.orgHead.department:id,name',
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

    abstract public function employeeWiseIndexUrl(): string;

    abstract protected function employeeAttendanceBreadcrumbLabel(): string;

    /**
     * @return array<string, mixed>
     */
    protected function employeeAttendanceViewData(): array
    {
        $employee = $this->getAttendanceEmployee();

        return [
            'breadcrumbLabel' => $this->employeeAttendanceBreadcrumbLabel(),
            'statusOptions' => HrmsAttendanceStatuses::filterOptions(includeAll: true),
            'showFiltersReset' => $this->hasMonthlyFiltersActive(),
            'canEditList' => Hrms::can(Auth::user(), 'HRMS_ATTENDANCE', 'update'),
            'showActionsColumn' => Hrms::can(Auth::user(), 'HRMS_ATTENDANCE', 'update'),
            'attendanceEmployee' => $employee,
            'listBoxTitle' => __('Attendance').' — '.($employee->full_name ?: __('Employee')),
        ];
    }
}
