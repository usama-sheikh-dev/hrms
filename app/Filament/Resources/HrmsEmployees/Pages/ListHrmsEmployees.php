<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsEmployee;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsEmployees extends ListRecords
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    protected string $view = 'filament.resources.hrms.employees.list-hrms-employees';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    /** Empty string = all departments (same as Filament filter). */
    public string $departmentFilter = '';

    public string $alertType = '';

    public string $alertMessage = '';

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        $this->activeTab = null;
        $this->isTableReordering = false;

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }
        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('error');
            session()->forget('error');
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsEmployee::query()
            ->where('hrms_employees.isActive', true)
            ->with([
                'department',
                'designation',
                'employeeType',
                'manager',
                'project',
                'domicileProvince',
                'hrQualification',
            ]);

        if ($this->departmentFilter !== '') {
            $query->where('hrms_employees.departmentId', (int) $this->departmentFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('hrms_employees.firstName', 'LIKE', $search)
                    ->orWhere('hrms_employees.lastName', 'LIKE', $search)
                    ->orWhere('hrms_employees.email', 'LIKE', $search)
                    ->orWhere('hrms_employees.employeeCode', 'LIKE', $search)
                    ->orWhere('hrms_employees.empNumber', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'department') {
            $query->leftJoin('hrms_departments as emp_list_dept', 'emp_list_dept.id', '=', 'hrms_employees.departmentId')
                ->orderBy('emp_list_dept.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_list_desig', 'emp_list_desig.id', '=', 'hrms_employees.designationId')
                ->orderBy('emp_list_desig.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'employeeType') {
            $query->leftJoin('hrms_employee_types as emp_list_etype', 'emp_list_etype.id', '=', 'hrms_employees.employeeTypeId')
                ->orderBy('emp_list_etype.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['employeeCode', 'email', 'joiningDate', 'lastName'], true)) {
            $query->orderBy('hrms_employees.'.$this->sortColumn, $dir);
            if ($this->sortColumn === 'lastName') {
                $query->orderBy('hrms_employees.firstName', $dir);
            }
        } else {
            $query->orderBy('hrms_employees.lastName', 'asc')
                ->orderBy('hrms_employees.firstName', 'asc');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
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

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedDepartmentFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->departmentFilter = '';
        $this->page = 1;
    }

    public function deleteEmployee(int $employeeId): void
    {
        $employee = HrmsEmployee::query()->find($employeeId);

        if (! $employee) {
            $this->alertType = 'error';
            $this->alertMessage = 'Employee not found.';

            return;
        }

        if (! HrmsEmployeeResource::canDelete($employee)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to remove this employee from the active list.';

            return;
        }

        $name = $employee->full_name;

        $employee->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? 'You removed "'.$name.'" from the active employee list.'
            : 'Employee was removed from the active list.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Employees',
            'boxTitle' => ($resource::getPluralModelLabel() ?? 'Employees').' list',
            'createLabel' => 'New '.($resource::getModelLabel() ?? 'Employee'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'departmentOptions' => HrmsDepartment::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
