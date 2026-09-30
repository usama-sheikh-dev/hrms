<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource;
use App\Models\HrmsAccommodationType;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsAccommodationTypes extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsAccommodationTypeResource::class;

    protected string $view = 'filament.resources.hrms.accommodation-types.list-hrms-accommodation-types';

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
        $query = HrmsAccommodationType::query();

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'LIKE', $search)
                    ->orWhere('code', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn && in_array($this->sortColumn, ['code', 'name', 'status'], true)) {
            \App\Support\HrmsCodedListSorting::apply(
                $query,
                $this->sortColumn,
                $dir,
                ['code', 'name', 'status'],
                ['code'],
            );
        } else {
            \App\Support\HrmsCodedListSorting::newestFirst($query);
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
            $this->sortDirection = in_array($column, ['code', 'createdAt', 'id'], true) ? 'desc' : 'asc';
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

    public function disableAccommodationType(int $accommodationTypeId): void
    {
        $type = HrmsAccommodationType::query()->find($accommodationTypeId);

        if (! $type) {
            $this->alertType = 'error';
            $this->alertMessage = 'Accommodation type not found.';

            return;
        }

        if (! HrmsAccommodationTypeResource::canDisable($type)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to disable this Accommodation type.';

            return;
        }

        $name = $type->name;
        $type->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' was disabled.'
            : 'Accommodation type was disabled.';
        $this->page = 1;
    }

    public function enableAccommodationType(int $accommodationTypeId): void
    {
        $type = HrmsAccommodationType::query()->find($accommodationTypeId);

        if (! $type) {
            $this->alertType = 'error';
            $this->alertMessage = 'Accommodation type not found.';

            return;
        }

        if (! HrmsAccommodationTypeResource::canEnable($type)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to mark this Accommodation type as active.';

            return;
        }

        $name = $type->name;
        $type->status = 'active';
        $type->save();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Accommodation type has been marked active.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Accommodation Types',
            'boxTitle' => __('Accommodation types'),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Accommodation type'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
