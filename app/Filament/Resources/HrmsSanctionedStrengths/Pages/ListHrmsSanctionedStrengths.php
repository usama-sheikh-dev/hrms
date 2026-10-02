<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Models\HrmsSanctionedStrength;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

class ListHrmsSanctionedStrengths extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.list-hrms-sanctioned-strengths';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'all';

    public string $projectFilter = '';

    public string $payScaleFilter = '';

    #[Url(as: 'type', except: 'all')]
    public string $employeeTypeFilter = 'all';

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

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        if (filled($requestedType) && (string) $requestedType !== 'all') {
            $typeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);
            $code = $typeId !== null
                ? HrmsSanctionedStrengthResource::resolveEmployeeTypeCode($typeId)
                : null;
            $this->employeeTypeFilter = $code ?? 'all';
        }

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId(
            HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType)
        )) {
            $this->redirect(
                HrmsSanctionedStrengthResource::listUrlForEmployeeType(HrmsEmployeeTypeCatalog::regularTypeId()),
                navigate: true,
            );

            return;
        }

        if (! $this->isEmployeeTypeLocked()) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);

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
            && HrmsSanctionedStrengthResource::resolveEmployeeTypeId($this->employeeTypeFilter) !== null;
    }

    public function lockedEmployeeTypeId(): ?int
    {
        return HrmsSanctionedStrengthResource::resolveEmployeeTypeId($this->employeeTypeFilter);
    }

    public function isContractEmployeeTypeLocked(): bool
    {
        return HrmsSanctionedStrengthResource::isContractType($this->employeeTypeFilter);
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function projectFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All projects')]];
        foreach (HrmsProject::query()->active()->orderBy('name')->get(['id', 'name']) as $project) {
            $options[] = [
                'id' => (string) $project->id,
                'name' => (string) $project->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function payScaleFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Pay Scales')]];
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

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = $this->filteredSanctionedStrengthsQuery();

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'postName') {
            $query->leftJoin('hrms_designations as d', 'd.id', '=', 'hrms_sanctioned_strengths.designationId')
                ->orderBy('d.name', $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id')
                ->select('hrms_sanctioned_strengths.*');
        } elseif ($this->sortColumn === 'payScale') {
            $query->leftJoin('hrms_designations as d', 'd.id', '=', 'hrms_sanctioned_strengths.designationId')
                ->leftJoin('hrms_pay_scales as ps', 'ps.id', '=', 'd.payScaleId')
                ->orderBy('ps.name', $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id')
                ->select('hrms_sanctioned_strengths.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['sanctioned', 'sortOrder', 'status'], true)) {
            $query->orderBy('hrms_sanctioned_strengths.'.$this->sortColumn, $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id');
        } else {
            $query->orderBy('hrms_sanctioned_strengths.sortOrder')
                ->orderByDesc('hrms_sanctioned_strengths.id');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    /**
     * Filtered catalog rows for the seat-distribution matrix (no pagination).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, HrmsSanctionedStrength>
     */
    public function matrixStrengthRecords()
    {
        return $this->filteredSanctionedStrengthsQuery()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'allocations',
            ])
            ->orderBy('hrms_sanctioned_strengths.sortOrder')
            ->orderBy('hrms_sanctioned_strengths.id')
            ->get();
    }

    protected function filteredSanctionedStrengthsQuery()
    {
        $query = HrmsSanctionedStrength::query()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'project:id,name',
                'employeeType:id,code,name',
            ]);

        $employeeTypeId = $this->lockedEmployeeTypeId();
        if ($employeeTypeId !== null) {
            $query->where('hrms_sanctioned_strengths.employeeTypeId', $employeeTypeId);
        }

        if ($this->isContractEmployeeTypeLocked() && filled($this->projectFilter)) {
            $query->where('hrms_sanctioned_strengths.projectId', (int) $this->projectFilter);
        }

        if (filled($this->payScaleFilter)) {
            $payScaleId = (int) $this->payScaleFilter;
            $query->whereHas('designation', function ($q) use ($payScaleId): void {
                $q->where('payScaleId', $payScaleId);
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('hrms_sanctioned_strengths.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('hrms_sanctioned_strengths.status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('designation', function ($dq) use ($search): void {
                    $dq->where('name', 'LIKE', $search)
                        ->orWhereHas('payScale', fn ($pq) => $pq->where('name', 'LIKE', $search));
                })
                    ->orWhere('hrms_sanctioned_strengths.remarks', 'LIKE', $search);
            });
        }

        return $query;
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
        $this->projectFilter = '';
        $this->payScaleFilter = '';
        $this->employeeTypeFilter = $lockedType;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deleteSanctionedStrength(int $id): void
    {
        $record = HrmsSanctionedStrength::query()->with('designation:id,name')->find($id);

        if (! $record) {
            $this->alertType = 'error';
            $this->alertMessage = 'Sanctioned strength not found.';

            return;
        }

        if (! HrmsSanctionedStrengthResource::canDelete($record)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to deactivate this record.';

            return;
        }

        $name = $record->designation?->name;
        $record->delete();
        HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked inactive.'
            : 'Sanctioned strength has been marked inactive.';
        $this->page = 1;
    }

    public function activateSanctionedStrength(int $id): void
    {
        $record = HrmsSanctionedStrength::query()->with('designation:id,name')->find($id);

        if (! $record) {
            $this->alertType = 'error';
            $this->alertMessage = 'Sanctioned strength not found.';

            return;
        }

        if (! HrmsSanctionedStrengthResource::canEnable($record)) {
            $this->alertType = 'error';
            $this->alertMessage = $record->status !== 'inactive'
                ? 'This record is already active.'
                : 'You do not have permission to activate this record.';

            return;
        }

        $name = $record->designation?->name;
        $record->status = 'active';
        $record->save();
        HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Sanctioned strength has been marked active.';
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
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => $resource::getPluralModelLabel() ?? 'Sanctioned Strengths',
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Sanctioned Strength'),
            'createUrl' => $resource::canCreate()
                ? HrmsSanctionedStrengthResource::createUrlForEmployeeType(
                    $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : null
                )
                : null,
            'isContractType' => $this->isContractEmployeeTypeLocked(),
            'projectFilterOptions' => $this->isContractEmployeeTypeLocked()
                ? $this->projectFilterOptions()
                : [],
            'payScaleFilterOptions' => $this->payScaleFilterOptions(),
            'seatDistributionMatrix' => HrmsSanctionedStrengthAllocationMatrix::build(
                $this->matrixStrengthRecords()
            ),
        ];
    }
}
