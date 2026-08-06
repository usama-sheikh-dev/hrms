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
        $designation = $this->record->load(['employeeType', 'employeeTypes']);
        $resource = static::getResource();
        $employmentTypeNames = $designation->resolvedEmployeeTypes()
            ->pluck('name')
            ->filter()
            ->implode(', ');

        return [
            'designation' => $designation,
            'breadcrumbLabel' => __('View Designation'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($designation)
                ? $resource::getUrl('edit', ['record' => $designation])
                : null,
            'employmentTypes' => $employmentTypeNames !== '' ? $employmentTypeNames : '—',
        ];
    }
}
