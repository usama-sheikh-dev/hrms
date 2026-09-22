<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDeputations\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDeputations\HrmsDeputationResource;
use App\Models\HrmsDeputation;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsDeputations extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDeputationResource::class;

    protected string $view = 'filament.resources.hrms.deputations.list-hrms-deputations';

    public string $listSearch = '';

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
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function scopedDeputationQuery()
    {
        $query = HrmsDeputation::query()
            ->with(['employee.designation', 'employee.employeeType'])
            ->whereIn('status', ['active', 'extended'])
            ->whereHas('employee.employeeType', function ($q): void {
                $q->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR);
            });

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('borrowingDepartment', 'LIKE', $search)
                    ->orWhere('parentOffice', 'LIKE', $search)
                    ->orWhereHas('employee', function ($eq) use ($search): void {
                        $eq->where('fullName', 'LIKE', $search)
                            ->orWhere('employeeCode', 'LIKE', $search)
                            ->orWhere('email', 'LIKE', $search);
                    })
                    ->orWhereHas('employee.designation', function ($dq) use ($search): void {
                        $dq->where('name', 'LIKE', $search);
                    });
            });
        }

        return $query;
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = $this->scopedDeputationQuery();
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsDeputation)->getTable();

        if ($this->sortColumn === 'name') {
            $query->leftJoin('hrms_employees as dep_emp_sort', 'dep_emp_sort.id', '=', $table.'.employeeId')
                ->orderBy('dep_emp_sort.fullName', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_employees as dep_emp_desig', 'dep_emp_desig.id', '=', $table.'.employeeId')
                ->leftJoin('hrms_designations as dep_desig_sort', 'dep_desig_sort.id', '=', 'dep_emp_desig.designationId')
                ->orderBy('dep_desig_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'dateOfDeputation') {
            $query->orderBy($table.'.dateOfJoiningInNavttc', $dir);
        } elseif ($this->sortColumn === 'dateOfExpiry') {
            $query->orderByRaw('COALESCE('.$table.'.dateOfExpiryOfDeputation, '.$table.'.dateOfCompletionOfDeputation) '.$dir);
        } elseif ($this->sortColumn === 'dateOfExtension') {
            $query->orderBy($table.'.extendedWithEffectFrom', $dir);
        } elseif ($this->sortColumn === 'borrowingDepartment') {
            $query->orderBy($table.'.borrowingDepartment', $dir);
        } else {
            $query->orderByDesc($table.'.dateOfJoiningInNavttc')
                ->orderByDesc($table.'.id');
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
            $this->sortDirection = in_array($column, ['dateOfDeputation', 'dateOfExpiry', 'dateOfExtension'], true)
                ? 'desc'
                : 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        return $this->sortColumn === $column ? $this->sortDirection : null;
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
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public static function formatListDate(mixed $value): string
    {
        if (! filled($value)) {
            return '—';
        }

        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('d-m-Y');
        }

        try {
            return \Carbon\Carbon::parse((string) $value)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'breadcrumbLabel' => __('Deputation'),
            'boxTitle' => HrmsOrganogram::listBoxTitle(__('Deputation')),
        ];
    }
}
