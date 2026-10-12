<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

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

    public string $statusFilter = 'all';

    #[Url(as: 'type', except: 'all')]
    public string $employeeTypeFilter = 'all';

    #[Url(as: 'projectFilter', except: 'all')]
    public string $projectFilter = 'all';

    #[Url(as: 'payScaleFilter', except: 'all')]
    public string $payScaleFilter = 'all';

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

        // Prefer ?type=contract; still accept legacy ?employeeTypeFilter=11.
        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        if (filled($requestedType) && (string) $requestedType !== 'all') {
            $typeId = HrmsDesignationResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);
            $code = $typeId !== null
                ? HrmsDesignationResource::resolveEmployeeTypeCode($typeId)
                : null;
            $this->employeeTypeFilter = $code ?? 'all';
        }

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId(
            HrmsDesignationResource::resolveEmployeeTypeId($requestedType)
        )) {
            $this->redirect(
                HrmsDesignationResource::listUrlForEmployeeType(HrmsEmployeeTypeCatalog::regularTypeId()),
                navigate: true,
            );

            return;
        }

        // Hub cards are the entry point — unfiltered /list is not a destination.
        if (! $this->isEmployeeTypeLocked()) {
            $this->redirect(HrmsDesignationResource::getUrl('index'), navigate: true);

            return;
        }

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

    public function isEmployeeTypeLocked(): bool
    {
        return filled($this->employeeTypeFilter)
            && $this->employeeTypeFilter !== 'all'
            && HrmsDesignationResource::resolveEmployeeTypeId($this->employeeTypeFilter) !== null;
    }

    public function lockedEmployeeTypeId(): ?int
    {
        return HrmsDesignationResource::resolveEmployeeTypeId($this->employeeTypeFilter);
    }

    public function isContractEmployeeTypeLocked(): bool
    {
        if (! $this->isEmployeeTypeLocked()) {
            return false;
        }

        $code = HrmsDesignationResource::resolveEmployeeTypeCode($this->employeeTypeFilter);

        // Project filter/column: Contract (PSDP) and Short Term — SPPS is not project-scoped.
        return HrmsEmployeeTypeCatalog::usesProjectDesignations($code);
    }

    public function isRegularEmployeeTypeLocked(): bool
    {
        if (! $this->isEmployeeTypeLocked()) {
            return false;
        }

        return HrmsEmployeeTypeCatalog::isRegularTypeId($this->lockedEmployeeTypeId());
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function projectFilterOptions(): array
    {
        $options = [
            ['id' => 'all', 'name' => __('All projects')],
        ];

        $typeId = $this->lockedEmployeeTypeId();
        $projects = $typeId !== null
            ? HrmsProject::selectOptionsForEmployeeType($typeId)
            : HrmsProject::query()
                ->active()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
                ->all();

        foreach ($projects as $id => $name) {
            $options[] = [
                'id' => (string) $id,
                'name' => (string) $name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function payScaleFilterOptions(): array
    {
        $options = [
            ['id' => 'all', 'name' => __('All Pay Scales')],
        ];

        $typeId = $this->lockedEmployeeTypeId();

        $query = HrmsPayScale::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name');

        if ($typeId !== null) {
            $query->where(function ($q) use ($typeId): void {
                $q->where('employeeTypeId', $typeId)
                    ->orWhereNull('employeeTypeId');
            });
        }

        foreach ($query->get(['id', 'name']) as $scale) {
            $options[] = [
                'id' => (string) $scale->id,
                'name' => (string) $scale->name,
            ];
        }

        return $options;
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function employeeTypeFilterOptions(): array
    {
        $options = [
            ['id' => 'all', 'name' => __('All employment types')],
        ];

        foreach (HrmsEmployeeType::employmentDetailSelectOptions() as $id => $name) {
            $code = HrmsDesignationResource::resolveEmployeeTypeCode($id);
            if (! filled($code)) {
                continue;
            }

            $options[] = [
                'id' => $code,
                'name' => (string) $name,
            ];
        }

        return $options;
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsDesignation::query()
            ->with([
                'employeeType',
                'payScale',
                'orgType',
                'project',
                'employeeTypes' => fn ($q) => $q->orderBy('sortOrder')->orderBy('name'),
            ])
            // Hide untyped clone rows when another same-name designation already has employment types.
            ->where(function ($q): void {
                $q->whereHas('employeeTypes')
                    ->orWhereNotNull('employeeTypeId')
                    ->orWhereNotExists(function ($sub): void {
                        $sub->selectRaw(1)
                            ->from('hrms_designations as sibling')
                            ->whereRaw('LOWER(TRIM(sibling.name)) = LOWER(TRIM(hrms_designations.name))')
                            ->whereColumn('sibling.id', '!=', 'hrms_designations.id')
                            ->where(function ($typed): void {
                                $typed->whereNotNull('sibling.employeeTypeId')
                                    ->orWhereExists(function ($pivot): void {
                                        $pivot->selectRaw(1)
                                            ->from('hrms_designation_employee_types')
                                            ->whereColumn(
                                                'hrms_designation_employee_types.designationId',
                                                'sibling.id',
                                            );
                                    });
                            });
                    });
            });

        if ($this->statusFilter === 'active') {
            $query->where('hrms_designations.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('hrms_designations.status', 'inactive');
        }

        if ($this->employeeTypeFilter !== '' && $this->employeeTypeFilter !== 'all') {
            $employeeTypeId = $this->lockedEmployeeTypeId();
            if ($employeeTypeId !== null) {
                // Same as Create-Employee dropdowns: employment type → pivot catalog only.
                $query->whereHas(
                    'employeeTypes',
                    fn ($rel) => $rel->where('hrms_employee_types.id', $employeeTypeId),
                );
            }
        }

        if ($this->isContractEmployeeTypeLocked()) {
            if ($this->projectFilter !== '' && $this->projectFilter !== 'all') {
                $query->where('hrms_designations.projectId', (int) $this->projectFilter);
            }
        }

        if ($this->payScaleFilter !== '' && $this->payScaleFilter !== 'all') {
            $query->where('hrms_designations.payScaleId', (int) $this->payScaleFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('hrms_designations.name', 'LIKE', $search)
                    ->orWhereHas('payScale', function ($pq) use ($search): void {
                        $pq->where('hrms_pay_scales.name', 'LIKE', $search);
                    })
                    ->orWhereHas('employeeType', function ($eq) use ($search): void {
                        $eq->where('hrms_employee_types.name', 'LIKE', $search);
                    })
                    ->orWhereHas('employeeTypes', function ($eq) use ($search): void {
                        $eq->where('hrms_employee_types.name', 'LIKE', $search);
                    });
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'status'], true)) {
            $query->orderBy('hrms_designations.'.$this->sortColumn, $dir)
                ->orderByDesc('hrms_designations.id');
        } else {
            \App\Support\HrmsCodedListSorting::newestFirst($query, 'hrms_designations');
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

    public function updatedProjectFilter(): void
    {
        $this->page = 1;
    }

    public function updatedPayScaleFilter(): void
    {
        $this->page = 1;
    }

    public function updatedEmployeeTypeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $lockedType = $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : 'all';

        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->statusFilter = 'all';
        $this->projectFilter = 'all';
        $this->payScaleFilter = 'all';
        $this->employeeTypeFilter = $lockedType;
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
        HrmsRegularDeputationMirror::syncDesignationStatus($designation);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked inactive.'
            : 'Designation has been marked inactive.';
        $this->page = 1;
    }

    public function activateDesignation(int $designationId): void
    {
        $designation = HrmsDesignation::query()->find($designationId);

        if (! $designation) {
            $this->alertType = 'error';
            $this->alertMessage = 'Designation not found.';

            return;
        }

        if (! HrmsDesignationResource::canEnable($designation)) {
            $this->alertType = 'error';
            $this->alertMessage = $designation->status !== 'inactive'
                ? 'This designation is already active.'
                : 'You do not have permission to activate this designation.';

            return;
        }

        $name = $designation->name;
        $designation->status = 'active';
        $designation->save();
        HrmsRegularDeputationMirror::syncDesignationStatus($designation);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Designation has been marked active.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $typeLabel = null;
        $lockedTypeId = $this->lockedEmployeeTypeId();
        if ($lockedTypeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($lockedTypeId);
        }

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'hubUrl' => $resource::getUrl('index'),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => $resource::getPluralModelLabel() ?? 'Designations',
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Designation'),
            'createUrl' => $resource::canCreate()
                ? HrmsDesignationResource::createUrlForEmployeeType(
                    $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : null
                )
                : null,
        ];
    }
}
