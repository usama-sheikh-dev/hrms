<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgDepartments\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgDepartments\HrmsOrgDepartmentResource;
use App\Models\HrmsOrgDepartment;
use App\Support\Hrms;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsOrgDepartments extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsOrgDepartmentResource::class;

    protected string $view = 'filament.resources.hrms.org-departments.list-hrms-org-departments';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'all';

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
        $query = HrmsOrgDepartment::query();

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where('name', 'LIKE', $search);
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'status'], true)) {
            $query->orderBy($this->sortColumn, $dir)->orderByDesc('id');
        } else {
            $query->orderBy('sortOrder')->orderBy('name')->orderByDesc('id');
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
            $this->sortDirection = in_array($column, ['createdAt', 'id'], true) ? 'desc' : 'asc';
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
        $this->statusFilter = 'all';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function disableDepartment(int $departmentId): void
    {
        $department = HrmsOrgDepartment::query()->find($departmentId);

        if (! $department) {
            $this->alertType = 'error';
            $this->alertMessage = 'Section/Portfolio not found.';

            return;
        }

        if (! HrmsOrgDepartmentResource::canDisable($department)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to disable this Section/Portfolio.';

            return;
        }

        $name = $department->name;
        $department->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' was disabled.'
            : 'Section/Portfolio was disabled.';
        $this->page = 1;
    }

    public function enableDepartment(int $departmentId): void
    {
        $department = HrmsOrgDepartment::query()->find($departmentId);

        if (! $department) {
            $this->alertType = 'error';
            $this->alertMessage = 'Section/Portfolio not found.';

            return;
        }

        if (! HrmsOrgDepartmentResource::canEnable($department)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to mark this Section/Portfolio as active.';

            return;
        }

        $name = $department->name;
        $department->status = 'active';
        $department->save();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Section/Portfolio has been marked active.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sections/Portfolios',
            'boxTitle' => __('Sections/Portfolios'),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Section/Portfolio'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'showActionsColumn' => Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'update')
                || Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'delete'),
        ];
    }
}
