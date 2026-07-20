<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeActionModals;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use Livewire\WithFileUploads;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsEmployees extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeActionModals;
    use ManagesHrmsEmployeePendingDocuments;
    use ManagesHrmsEmployeeServiceRecords;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected string $view = 'filament.resources.hrms.employees.list-hrms-employees';

    public string $listSearch = '';

    public string $designationFilter = '';

    public string $statusFilter = 'active';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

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
            ->with([
                'orgWing',
                'designation',
                'employeeType',
                'manager',
                'domicileProvince',
                'hrQualification',
            ]);

        $this->applyStatusFilterToQuery($query);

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

        if ($this->designationFilter !== '') {
            $query->where('hrms_employees.designationId', (int) $this->designationFilter);
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'wing') {
            $query->leftJoin('hrms_org_wings as emp_list_wing', 'emp_list_wing.id', '=', 'hrms_employees.orgWingId')
                ->orderBy('emp_list_wing.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_list_desig', 'emp_list_desig.id', '=', 'hrms_employees.designationId')
                ->orderBy('emp_list_desig.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'employeeType') {
            $query->leftJoin('hrms_employee_types as emp_list_etype', 'emp_list_etype.id', '=', 'hrms_employees.employeeTypeId')
                ->orderBy('emp_list_etype.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy('hrms_employees.isActive', $dir === 'asc' ? 'desc' : 'asc')
                ->orderBy('hrms_employees.status', $dir);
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

    public function updatedDesignationFilter(): void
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

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->designationFilter = '';
        $this->statusFilter = 'active';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function designationFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All designations')]];

        $designationScope = HrmsEmployee::query();
        $this->applyStatusFilterToQuery($designationScope);

        $designationIds = (clone $designationScope)
            ->whereNotNull('designationId')
            ->distinct()
            ->pluck('designationId');

        $adPostDesignationIds = (clone $designationScope)
            ->whereIn('designationId', $designationIds)
            ->where(function ($query): void {
                $query->whereNotNull('orgSubSection2Id')
                    ->orWhere('roleLevelCode', HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR);
            })
            ->distinct()
            ->pluck('designationId');

        foreach (HrmsDesignation::query()
            ->whereIn('id', $designationIds)
            ->orderBy('name')
            ->get(['id', 'name', 'roleLevelCode', 'orgSubSection2Id']) as $designation) {
            if (HrmsNavttcRoleLevels::excludeFromDesignationFilter((string) $designation->name)) {
                continue;
            }

            $options[] = [
                'id' => (string) $designation->id,
                'name' => HrmsNavttcRoleLevels::designationDisplayName(
                    $designation,
                    null,
                    $adPostDesignationIds->contains($designation->id),
                ),
            ];
        }

        return $options;
    }

    private function applyStatusFilterToQuery(Builder $query): void
    {
        if ($this->statusFilter === 'active') {
            $query->where('hrms_employees.isActive', true)
                ->where('hrms_employees.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where(function (Builder $statusQuery): void {
                $statusQuery->where('hrms_employees.isActive', false)
                    ->orWhere('hrms_employees.status', '!=', 'active');
            });
        }
    }

    public function disableEmployee(int $employeeId): void
    {
        $employee = HrmsEmployee::query()->find($employeeId);

        if (! $employee) {
            $this->alertType = 'error';
            $this->alertMessage = 'Employee not found.';

            return;
        }

        if (! HrmsEmployeeResource::canDelete($employee)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to disable this employee.';

            return;
        }

        $name = $employee->full_name;

        $employee->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? '"'.$name.'" has been disabled and removed from the active employee list.'
            : 'Employee has been disabled and removed from the active list.';
        $this->page = 1;
    }

    /** @deprecated Use disableEmployee() */
    public function deleteEmployee(int $employeeId): void
    {
        $this->disableEmployee($employeeId);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Employee',
            'boxTitle' => HrmsOrganogram::listBoxTitle($resource::getPluralModelLabel() ?? 'Employee'),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Employee'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
