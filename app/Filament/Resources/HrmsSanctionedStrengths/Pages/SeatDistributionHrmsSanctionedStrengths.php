<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Url;

class SeatDistributionHrmsSanctionedStrengths extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.seat-distribution-hrms-sanctioned-strengths';

    public string $statusFilter = 'all';

    public string $projectFilter = '';

    public string $payScaleFilter = '';

    #[Url(as: 'type', except: 'all')]
    public string $employeeTypeFilter = 'all';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Seat distribution');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function getPageClasses(): array
    {
        return ['hrms-sanctioned-strength-seat-distribution'];
    }

    public function mount(): void
    {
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
                HrmsSanctionedStrengthResource::seatDistributionUrlForEmployeeType(
                    HrmsEmployeeTypeCatalog::regularTypeId()
                ),
                navigate: true,
            );

            return;
        }

        if (! $this->isEmployeeTypeLocked()) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);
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

    /**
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

        return $query;
    }

    public function resetFilters(): void
    {
        $this->statusFilter = 'all';
        $this->projectFilter = '';
        $this->payScaleFilter = '';
        $this->dispatchFiltersReset();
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

        $hasActiveFilters = ($this->statusFilter ?? 'all') !== 'all'
            || filled($this->payScaleFilter ?? '')
            || ($this->isContractEmployeeTypeLocked() && filled($this->projectFilter ?? ''));

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'listUrl' => HrmsSanctionedStrengthResource::listUrlForEmployeeType(
                $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : null
            ),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => __('Seat distribution'),
            'isContractType' => $this->isContractEmployeeTypeLocked(),
            'projectFilterOptions' => $this->isContractEmployeeTypeLocked()
                ? $this->projectFilterOptions()
                : [],
            'payScaleFilterOptions' => $this->payScaleFilterOptions(),
            'hasActiveFilters' => $hasActiveFilters,
            'seatDistributionMatrix' => HrmsSanctionedStrengthAllocationMatrix::build(
                $this->matrixStrengthRecords()
            ),
        ];
    }
}
