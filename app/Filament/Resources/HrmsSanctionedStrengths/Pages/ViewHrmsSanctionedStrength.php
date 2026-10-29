<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsSanctionedStrength extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.view-hrms-sanctioned-strength';

    public ?string $returnEmployeeTypeId = null;

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsSanctionedStrength $strength */
        $strength = $this->record;
        $strength->loadMissing([
            'designation:id,name,payScaleId',
            'designation.payScale:id,name',
            'employeeType:id,code,name',
            'project:id,name',
            'allocations.orgHead:id,departmentId',
            'allocations.orgHead.department:id,name',
            'allocations.orgRegionalOffice:id,name',
            'allocations.orgSubOffice:id,name',
        ]);

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        $resolvedTypeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId)
            ?? HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId(
                filled($strength->employeeTypeId) ? (int) $strength->employeeTypeId : null
            );

        $this->returnEmployeeTypeId = $resolvedTypeId !== null
            ? (string) $resolvedTypeId
            : (filled($strength->employeeTypeId) ? (string) $strength->employeeTypeId : null);

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId($strength->employeeTypeId)) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);
        }
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-sanctioned-strength-view']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsSanctionedStrength $strength */
        $strength = $this->record;
        $resource = static::getResource();

        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (filled($strength->employeeTypeId) ? (int) $strength->employeeTypeId : null);
        $typeLabel = $typeId
            ? HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId)
            : null;
        $typeQuery = HrmsSanctionedStrengthResource::typeQueryString($typeId);
        $listUrl = HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId);
        $editUrl = $resource::canEdit($strength)
            ? $resource::getUrl('edit', ['record' => $strength]).$typeQuery
            : null;

        $allocatedTotal = (int) $strength->allocations->sum('seats');
        $seatDistributionMatrix = HrmsSanctionedStrengthAllocationMatrix::build(collect([$strength]));

        return [
            'strength' => $strength,
            'allocations' => $strength->allocations,
            'allocatedTotal' => $allocatedTotal,
            'seatDistributionMatrix' => $seatDistributionMatrix,
            'breadcrumbLabel' => __('View'),
            'sectionLabel' => $resource::getPluralModelLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'typeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'listUrl' => $listUrl,
            'editUrl' => $editUrl,
            'requiresProject' => HrmsSanctionedStrengthResource::usesProjectType($typeId),
        ];
    }
}
