<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsDesignation extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.designations.view-hrms-designation';

    public ?string $returnEmployeeTypeId = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        $resolvedTypeId = HrmsDesignationResource::resolveEmployeeTypeId($requestedType);
        $this->returnEmployeeTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        if ($this->returnEmployeeTypeId === null) {
            $typeId = HrmsDesignationResource::employeeTypeIdForDesignation($this->record);
            $this->returnEmployeeTypeId = $typeId ? (string) $typeId : null;
        }
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsDesignation $designation */
        $designation = $this->record->load(['employeeType', 'employeeTypes', 'payScale']);
        $resource = static::getResource();
        $employmentTypeNames = $designation->resolvedEmployeeTypes()
            ->pluck('name')
            ->filter()
            ->implode(', ');

        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : HrmsDesignationResource::employeeTypeIdForDesignation($designation);

        return [
            'designation' => $designation,
            'breadcrumbLabel' => __('View Designation'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'listUrl' => HrmsDesignationResource::listUrlForEmployeeType($typeId),
            'editUrl' => $resource::canEdit($designation)
                ? $resource::getUrl('edit', ['record' => $designation]).HrmsDesignationResource::typeQueryString($typeId)
                : null,
            'employmentTypes' => $employmentTypeNames !== '' ? $employmentTypeNames : '—',
            'showTimeScale' => \App\Support\HrmsEmployeeTypeCatalog::employeeTypeIdSupportsDesignationTimeScale($typeId),
        ];
    }
}
