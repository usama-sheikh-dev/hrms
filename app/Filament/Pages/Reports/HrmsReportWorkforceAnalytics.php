<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class HrmsReportWorkforceAnalytics extends Page
{
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    protected static ?string $title = 'Employee Analytics';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.workforce-analytics';

    public string $designationFilter = '';

    public string $managerFilter = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function designationFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All designations')]];

        $seen = [];
        foreach (HrmsDesignation::query()
            ->active()
            ->orderBy('name')
            ->pluck('name') as $name) {
            $label = trim((string) $name);
            if ($label === '' || HrmsNavttcRoleLevels::excludeFromDesignationFilter($label)) {
                continue;
            }

            $key = strtolower($label);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $options[] = [
                'id' => $label,
                'name' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function reportingManagerFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All reporting managers')]];

        foreach (HrmsEmployee::query()
            ->where('status', 'active')
            ->where('isActive', true)
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get(['id', 'firstName', 'lastName', 'employeeCode']) as $manager) {
            $options[] = [
                'id' => (string) $manager->id,
                'name' => trim($manager->firstName.' '.$manager->lastName).' ('.$manager->employeeCode.')',
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function employeeActiveStatusFilterOptions(): array
    {
        return [
            ['id' => '', 'name' => __('All statuses')],
            ['id' => 'active', 'name' => __('Active')],
            ['id' => 'inactive', 'name' => __('Inactive')],
        ];
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    protected function employeeListQuery(): Builder
    {
        $query = HrmsEmployee::query()
            ->with(['employeeType', 'designation', 'manager']);

        if ($this->designationFilter !== '') {
            $designationName = $this->designationFilter;
            $query->whereHas('designation', function (Builder $q) use ($designationName): void {
                $q->whereRaw('LOWER(name) = ?', [strtolower($designationName)]);
            });
        }

        if ($this->managerFilter !== '') {
            $query->where('managerId', (int) $this->managerFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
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

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->orderBy($table.'.lastName', $dir)->orderBy($table.'.firstName', $dir);
        } elseif ($this->sortColumn === 'employeeCode') {
            $query->orderBy($table.'.employeeCode', $dir);
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy($table.'.status', $dir);
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_desig_sort', 'emp_desig_sort.id', '=', $table.'.designationId')
                ->orderBy('emp_desig_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'manager') {
            $query->leftJoin('hrms_employees as emp_mgr_sort', 'emp_mgr_sort.id', '=', $table.'.managerId')
                ->orderBy('emp_mgr_sort.lastName', $dir)
                ->orderBy('emp_mgr_sort.firstName', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'employmentType') {
            $query->leftJoin('hrms_employee_types as emp_type_sort', 'emp_type_sort.id', '=', $table.'.employeeTypeId')
                ->orderBy('emp_type_sort.name', $dir)
                ->select($table.'.*');
        } else {
            $query->orderBy($table.'.lastName')->orderBy($table.'.firstName');
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getEmployeeListRecords(): LengthAwarePaginator
    {
        return $this->employeeListQuery()
            ->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function resetFilters(): void
    {
        $this->resetAttendanceListFilters();
        $this->statusFilter = '';
        $this->designationFilter = '';
        $this->managerFilter = '';
        $this->page = 1;
    }

    public function updatedDesignationFilter(): void
    {
        $this->page = 1;
    }

    public function updatedManagerFilter(): void
    {
        $this->page = 1;
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->employeeListQuery()->get()->map(fn (HrmsEmployee $employee): array => [
            $employee->employeeCode,
            trim($employee->firstName.' '.$employee->lastName),
            $employee->employeeType?->name ?? '',
            $employee->designation?->name ?? '',
            $employee->manager
                ? trim($employee->manager->firstName.' '.$employee->manager->lastName)
                : '',
            $employee->manager?->employeeCode ?? '',
            ucfirst((string) $employee->status),
            $employee->email ?? '',
        ])->all();

        return $this->downloadCsv(
            'employee-analytics-'.now()->format('Y-m-d').'.csv',
            [
                __('Employee Code'),
                __('Employee'),
                __('Employment type'),
                __('Designation'),
                __('Reporting manager'),
                __('Manager code'),
                __('Status'),
                __('Email'),
            ],
            $rows,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'designationOptions' => $this->designationFilterOptions(),
            'reportingManagerOptions' => $this->reportingManagerFilterOptions(),
            'activeStatusOptions' => $this->employeeActiveStatusFilterOptions(),
            'showFiltersReset' => filled($this->tableSearch)
                || filled($this->statusFilter)
                || filled($this->designationFilter)
                || filled($this->managerFilter),
        ];
    }
}
