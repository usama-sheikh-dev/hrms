<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPositionProjects\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPositionProjects\HrmsPositionProjectResource;
use App\Models\HrmsProject;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsPositionProject extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsPositionProjectResource::class;

    protected string $view = 'filament.resources.hrms.position-projects.view-hrms-position-project';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsProject $project */
        $project = $this->record;
        $resource = static::getResource();

        return [
            'project' => $project,
            'breadcrumbLabel' => __('View PSDP Project'),
            'detailsTitle' => __('PSDP project details'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'PSDP Project List',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($project)
                ? $resource::getUrl('edit', ['record' => $project])
                : null,
        ];
    }
}
