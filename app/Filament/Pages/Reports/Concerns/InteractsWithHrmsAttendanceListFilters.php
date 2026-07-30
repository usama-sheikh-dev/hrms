<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

use App\Models\HrmsEmployee;
use App\Support\HrmsAdPortalAccess;
use Illuminate\Database\Eloquent\Builder;

trait InteractsWithHrmsAttendanceListFilters
{
    /** '' = all employees. */
    public string $employeeFilter = '';

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function employeeFilterOptionsForList(): array
    {
        $options = [['id' => '', 'name' => __('All')]];

        $query = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('fullName');

        HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query);

        foreach ($query->get(['id', 'fullName', 'employeeCode']) as $employee) {
            $options[] = [
                'id' => (string) $employee->id,
                'name' => $employee->employeeCode.' — '.$employee->full_name,
            ];
        }

        return $options;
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
            $query->whereDate('attendanceDate', '>=', $from);
        }
        if ($to !== null) {
            $query->whereDate('attendanceDate', '<=', $to);
        }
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
            || $hasDateRange
            || filled($this->sortColumn);
    }

    protected function resetAttendanceListFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeFilter = '';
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
    }
}
