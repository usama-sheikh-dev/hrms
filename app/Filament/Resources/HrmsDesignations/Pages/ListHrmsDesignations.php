<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsDesignations extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.designations.list-hrms-designations';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'active';

    public string $alertType = '';

    public string $alertMessage = '';

    /** @var array<int, string> */
    private array $treeByDepartmentId = [];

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

        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'level', 'status', 'createdAt'], true)) {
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
        $this->page = 1;
        $this->dispatchFiltersReset();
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

    public function designationTreeLabel(HrmsDesignation $designation): string
    {
        $departmentId = (int) ($designation->departmentId ?? 0);
        if ($departmentId <= 0) {
            return '—';
        }

        if ($this->treeByDepartmentId === []) {
            $this->treeByDepartmentId = $this->buildDepartmentTreeMap();
        }

        return $this->treeByDepartmentId[$departmentId] ?? '—';
    }

    /**
     * @return array<int, string>
     */
    private function buildDepartmentTreeMap(): array
    {
        $map = [];
        $departments = HrmsDepartment::query()->get(['id', 'name', 'code']);
        $wings = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->with('parent')
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        foreach ($departments as $department) {
            $wing = $wings->first(function (HrmsOrgUnit $w) use ($department): bool {
                $depName = strtolower((string) $department->name);
                $depCode = strtolower((string) ($department->code ?? ''));
                $wingName = strtolower((string) $w->name);
                $wingCode = strtolower((string) ($w->code ?? ''));

                return $wingName === $depName
                    || ($depName !== '' && str_contains($wingName, $depName))
                    || ($depCode !== '' && $wingCode === $depCode)
                    || ($depCode !== '' && str_contains($wingName, $depCode));
            });

            if (! $wing) {
                $map[(int) $department->id] = '—';
                continue;
            }

            $section = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_SECTION)
                ->where('parentId', (int) $wing->id)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->first();

            $parts = array_filter([
                $wing->parent?->name,
                $wing->name,
                $section?->name,
            ]);

            $map[(int) $department->id] = $parts !== [] ? implode(' / ', $parts) : '—';
        }

        return $map;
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
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Designation'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
