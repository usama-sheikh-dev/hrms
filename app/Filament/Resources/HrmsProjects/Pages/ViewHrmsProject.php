<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsProjects\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsProjects\HrmsProjectResource;
use App\Models\HrmsProject;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsProject extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsProjectResource::class;

    protected string $view = 'filament.resources.hrms.projects.view-hrms-project';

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
            'breadcrumbLabel' => __('View Project'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Projects',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($project)
                ? $resource::getUrl('edit', ['record' => $project])
                : null,
        ];
    }
}
