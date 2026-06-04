<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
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
        $designation = $this->record->load(['department']);
        $resource = static::getResource();

        $roleCode = $designation->roleLevelCode
            ?? HrmsDesignationPlacement::inferRoleCodeFromName((string) $designation->name);

        $placementPath = HrmsEmployeeOrgPlacement::formatPlacementPath(
            $designation->orgHeadId ? (int) $designation->orgHeadId : null,
            $designation->orgWingId ? (int) $designation->orgWingId : null,
            $designation->orgSectionId ? (int) $designation->orgSectionId : null,
            $designation->orgSubSection1Id ? (int) $designation->orgSubSection1Id : null,
            $designation->orgSubSection2Id ? (int) $designation->orgSubSection2Id : null,
        );

        return [
            'designation' => $designation,
            'breadcrumbLabel' => $designation->name ?: 'View Designation',
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'listUrl' => $resource::getUrl('index'),
            'placementPath' => $placementPath,
            'mappingSteps' => HrmsDesignationPlacement::mappingSteps($designation),
            'roleLabel' => $roleCode ? HrmsNavttcRoleLevels::label($roleCode) : '—',
        ];
    }
}
