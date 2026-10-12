<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsNavttcRoleLevels;
use Illuminate\Database\Eloquent\Builder;

trait InteractsWithHrmsAttendanceListFilters
{
    /** '' = all employees. */
    public string $employeeFilter = '';

    /** '' = all designations. */
    public string $designationFilter = '';

    /** '' = all wings. */
    public string $wingFilter = '';

    /** @var array<int, array{id: string, name: string}>|null */
    protected ?array $attendanceDesignationOptionsCache = null;

    /** @var array<int, array{id: string, name: string}>|null */
    protected ?array $attendanceWingOptionsCache = null;

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function employeeFilterOptionsForList(): array
    {
        return cache()->remember('hrms.attendance-report.employee-filter-options.v1', 300, function (): array {
            $options = [['id' => '', 'name' => __('All Employees')]];

            $query = HrmsEmployee::query()
                ->where('isActive', true)
                ->orderBy('fullName')
                ->limit(2000);

            HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query);

            foreach ($query->get(['id', 'fullName', 'employeeCode']) as $employee) {
                $options[] = [
                    'id' => (string) $employee->id,
                    'name' => $employee->employeeCode.' — '.$employee->full_name,
                ];
            }

            return $options;
        });
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function designationFilterOptionsForList(): array
    {
        if ($this->attendanceDesignationOptionsCache !== null) {
            return $this->attendanceDesignationOptionsCache;
        }

        return $this->attendanceDesignationOptionsCache = cache()->remember(
            'hrms.attendance-report.designation-filter-options.v1',
            300,
            function (): array {
                $options = [['id' => '', 'name' => __('All Designations')]];

                foreach (HrmsEmployeeReportFilterCatalog::designationOptions() as $option) {
                    $name = trim((string) ($option['name'] ?? ''));
                    if ($name === '' || HrmsNavttcRoleLevels::excludeFromDesignationFilter($name)) {
                        continue;
                    }
                    $options[] = [
                        'id' => (string) ($option['id'] ?? ''),
                        'name' => $name,
                    ];
                }

                return $options;
            },
        );
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function wingFilterOptionsForList(): array
    {
        if ($this->attendanceWingOptionsCache !== null) {
            return $this->attendanceWingOptionsCache;
        }

        return $this->attendanceWingOptionsCache = cache()->remember(
            'hrms.attendance-report.wing-filter-options.v1',
            300,
            function (): array {
                $options = [['id' => '', 'name' => __('All Wings')]];

                foreach (HrmsEmployeeReportFilterCatalog::orgWingOptions() as $option) {
                    $options[] = [
                        'id' => (string) ($option['id'] ?? ''),
                        'name' => (string) ($option['name'] ?? ''),
                    ];
                }

                return $options;
            },
        );
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function attendanceStatusFilterOptionsForList(): array
    {
        return [
            ['id' => '', 'name' => __('All statuses')],
            ['id' => 'present', 'name' => __('Present')],
            ['id' => 'late', 'name' => __('Late')],
            ['id' => 'absent', 'name' => __('Absent')],
            ['id' => 'half_day', 'name' => __('Half day')],
            ['id' => 'on_leave', 'name' => __('On leave')],
            ['id' => 'missing_check_out', 'name' => __('Missing check-out')],
        ];
    }

    /** Month (Y-m) derived from date filters for the monthly report tab. */
    protected function resolvedReportMonthYm(): string
    {
        if (property_exists($this, 'calendarMonth') && preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            return $this->calendarMonth;
        }

        $from = property_exists($this, 'dateFrom')
            ? $this->resolveAttendanceFilterDateYmd($this->dateFrom)
            : null;
        if ($from !== null) {
            return substr($from, 0, 7);
        }

        $to = property_exists($this, 'dateTo')
            ? $this->resolveAttendanceFilterDateYmd($this->dateTo)
            : null;
        if ($to !== null) {
            return substr($to, 0, 7);
        }

        return now()->format('Y-m');
    }

    protected function applyAttendanceDateRangeFilter(Builder $query): void
    {
        if (! property_exists($this, 'dateFrom') || ! property_exists($this, 'dateTo')) {
            return;
        }

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);

        if ($from !== null) {
            $query->where('attendanceDate', '>=', $from);
        }
        if ($to !== null) {
            $query->where('attendanceDate', '<=', $to);
        }
    }

    /**
     * Designation / Wing on attendance sheets (via employee).
     *
     * @param  Builder<\App\Models\HrmsAttendance>  $query
     */
    protected function applyAttendanceDesignationWingFilters(Builder $query): void
    {
        if ($this->designationFilter !== '') {
            $designationIds = $this->matchingDesignationIdsForFilter($this->designationFilter);
            if ($designationIds !== []) {
                $employeeTable = (new HrmsEmployee)->getTable();
                $query->whereIn('employeeId', function ($sub) use ($employeeTable, $designationIds): void {
                    $sub->select('id')
                        ->from($employeeTable)
                        ->whereIn('designationId', $designationIds);
                });
            }
        }

        if ($this->wingFilter !== '') {
            $wingId = (int) $this->wingFilter;
            $employeeTable = (new HrmsEmployee)->getTable();
            $query->whereIn('employeeId', function ($sub) use ($employeeTable, $wingId): void {
                $sub->select('id')
                    ->from($employeeTable)
                    ->where('orgWingId', $wingId);
            });
        }
    }

    /**
     * Designation / Wing on employee-wise summaries.
     *
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    protected function applyEmployeeDesignationWingFilters(Builder $query): void
    {
        if ($this->designationFilter !== '') {
            $designationIds = $this->matchingDesignationIdsForFilter($this->designationFilter);
            if ($designationIds !== []) {
                $query->whereIn('designationId', $designationIds);
            }
        }

        if ($this->wingFilter !== '') {
            $query->where('orgWingId', (int) $this->wingFilter);
        }
    }

    /**
     * @return list<int>
     */
    protected function matchingDesignationIdsForFilter(string $filter): array
    {
        $filterId = (int) $filter;

        return cache()->remember(
            'hrms.attendance-report.designation-match.'.$filterId,
            300,
            function () use ($filterId): array {
                $selected = HrmsDesignation::query()->find($filterId);
                if (! $selected) {
                    return [$filterId];
                }

                $matchingIds = HrmsDesignation::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $selected->name))])
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                return $matchingIds !== [] ? $matchingIds : [(int) $selected->id];
            },
        );
    }

    protected function resolveAttendanceFilterDateYmd(string $date): ?string
    {
        if (method_exists($this, 'formatDateForQuery')) {
            return $this->formatDateForQuery($date);
        }

        if ($date === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            $parts = explode('-', $date);

            return $parts[2].'-'.$parts[1].'-'.$parts[0];
        }

        return $date;
    }

    protected function hasAttendanceListFiltersActive(): bool
    {
        $hasDateRange = property_exists($this, 'dateFrom')
            && (filled($this->dateFrom) || filled($this->dateTo));

        return filled($this->tableSearch)
            || filled($this->statusFilter)
            || filled($this->employeeFilter)
            || filled($this->designationFilter)
            || filled($this->wingFilter)
            || $hasDateRange
            || filled($this->sortColumn);
    }

    protected function resetAttendanceListFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeFilter = '';
        $this->designationFilter = '';
        $this->wingFilter = '';
        if (property_exists($this, 'dateFrom')) {
            $this->dateFrom = '';
        }
        if (property_exists($this, 'dateTo')) {
            $this->dateTo = '';
        }
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
    }

    public function updatedEmployeeFilter(): void
    {
        $this->page = 1;
        if (method_exists($this, 'closeEmployeeDetail')) {
            $this->closeEmployeeDetail();
        }
    }

    public function updatedDesignationFilter(): void
    {
        $this->page = 1;
        if (method_exists($this, 'closeEmployeeDetail')) {
            $this->closeEmployeeDetail();
        }
    }

    public function updatedWingFilter(): void
    {
        $this->page = 1;
        if (method_exists($this, 'closeEmployeeDetail')) {
            $this->closeEmployeeDetail();
        }
    }
}
