<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPayScales\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

class ListHrmsPayScales extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsPayScaleResource::class;

    protected string $view = 'filament.resources.hrms.pay-scales.list-hrms-pay-scales';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'active';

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
            $typeId = HrmsPayScaleResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);
            $code = $typeId !== null
                ? HrmsPayScaleResource::resolveEmployeeTypeCode($typeId)
                : null;
            $this->employeeTypeFilter = $code ?? 'all';
        }

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId(
            HrmsPayScaleResource::resolveEmployeeTypeId($requestedType)
        )) {
            $this->redirect(
                HrmsPayScaleResource::listUrlForEmployeeType(HrmsEmployeeTypeCatalog::regularTypeId()),
                navigate: true,
            );

            return;
        }

        if (! $this->isEmployeeTypeLocked()) {
            $this->redirect(HrmsPayScaleResource::getUrl('index'), navigate: true);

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
            && HrmsPayScaleResource::resolveEmployeeTypeId($this->employeeTypeFilter) !== null;
    }

    public function lockedEmployeeTypeId(): ?int
    {
        return HrmsPayScaleResource::resolveEmployeeTypeId($this->employeeTypeFilter);
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsPayScale::query()
            ->with(['employeeType']);

        $employeeTypeId = $this->lockedEmployeeTypeId();
        if ($employeeTypeId !== null) {
            $query->where('hrms_pay_scales.employeeTypeId', $employeeTypeId);
        }

        if ($this->statusFilter === 'active') {
            $query->where('hrms_pay_scales.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('hrms_pay_scales.status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where('hrms_pay_scales.name', 'LIKE', $search);
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'sortOrder', 'status'], true)) {
            $query->orderBy('hrms_pay_scales.'.$this->sortColumn, $dir)
                ->orderByDesc('hrms_pay_scales.id');
        } else {
            $query->orderBy('hrms_pay_scales.sortOrder')
                ->orderBy('hrms_pay_scales.name')
                ->orderByDesc('hrms_pay_scales.id');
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
        $lockedType = $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : 'all';

        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->statusFilter = 'active';
        $this->employeeTypeFilter = $lockedType;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deletePayScale(int $payScaleId): void
    {
        $payScale = HrmsPayScale::query()->find($payScaleId);

        if (! $payScale) {
            $this->alertType = 'error';
            $this->alertMessage = 'Pay scale not found.';

            return;
        }

        if (! HrmsPayScaleResource::canDelete($payScale)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to deactivate this pay scale.';

            return;
        }

        $name = $payScale->name;

        $payScale->delete();
        HrmsRegularDeputationMirror::syncPayScaleStatus($payScale);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked inactive.'
            : 'Pay scale has been marked inactive.';
        $this->page = 1;
    }

    public function activatePayScale(int $payScaleId): void
    {
        $payScale = HrmsPayScale::query()->find($payScaleId);

        if (! $payScale) {
            $this->alertType = 'error';
            $this->alertMessage = 'Pay scale not found.';

            return;
        }

        if (! HrmsPayScaleResource::canEnable($payScale)) {
            $this->alertType = 'error';
            $this->alertMessage = $payScale->status !== 'inactive'
                ? 'This pay scale is already active.'
                : 'You do not have permission to activate this pay scale.';

            return;
        }

        $name = $payScale->name;
        $payScale->status = 'active';
        $payScale->save();
        HrmsRegularDeputationMirror::syncPayScaleStatus($payScale);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Pay scale has been marked active.';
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
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Pay Scales',
            'hubUrl' => $resource::getUrl('index'),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => $resource::getPluralModelLabel() ?? 'Pay Scales',
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Pay Scale'),
            'createUrl' => $resource::canCreate()
                ? HrmsPayScaleResource::createUrlForEmployeeType(
                    $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : null
                )
                : null,
            // Hide Actions when the role cannot edit / enable / disable (delete uses delete right).
            'showActionsColumn' => Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'update')
                || Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'delete'),
        ];
    }
}
