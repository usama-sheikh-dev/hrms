<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsDesignations extends ListRecords
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.designations.list-hrms-designations';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'active';

    /** Empty string = all departments. */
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
        $query = HrmsDesignation::query()->with(['department']);

        if ($this->statusFilter === 'active') {
            $query->where('hrms_designations.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('hrms_designations.status', 'inactive');
        }

        if ($this->departmentFilter !== '') {
            $query->where('hrms_designations.departmentId', (int) $this->departmentFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('hrms_designations.name', 'LIKE', $search)
                    ->orWhere('hrms_designations.level', 'LIKE', $search)
                    ->orWhereHas('department', function ($dq) use ($search): void {
                        $dq->where('name', 'LIKE', $search);
                    });
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'department') {
            $query->leftJoin('hrms_departments as desig_dept_sort', 'desig_dept_sort.id', '=', 'hrms_designations.departmentId')
                ->orderBy('desig_dept_sort.name', $dir)
                ->select('hrms_designations.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['name', 'level', 'status', 'createdAt'], true)) {
            $query->orderBy('hrms_designations.'.$this->sortColumn, $dir);
        } else {
            $query->orderBy('hrms_designations.name', 'asc');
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

    public function updatedStatusFilter(): void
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
        $this->statusFilter = 'active';
        $this->departmentFilter = '';
        $this->page = 1;
    }

    public function deleteDesignation(int $designationId): void
    {
        $designation = HrmsDesignation::query()->find($designationId);

        if (! $designation) {
            $this->alertType = 'error';
            $this->alertMessage = 'Designation not found.';

            return;
        }

        if (! HrmsDesignationResource::canDelete($designation)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to delete this designation.';

            return;
        }

        $name = $designation->name;

        $designation->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? 'You marked "'.$name.'" as inactive.'
            : 'Designation was marked as inactive.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'boxTitle' => ($resource::getPluralModelLabel() ?? 'Designations').' list',
            'createLabel' => 'New '.($resource::getModelLabel() ?? 'Designation'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'departmentOptions' => HrmsDepartment::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
