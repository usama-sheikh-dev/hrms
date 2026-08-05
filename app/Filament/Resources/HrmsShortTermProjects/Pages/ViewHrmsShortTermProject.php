<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsShortTermProjects\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsShortTermProjects\HrmsShortTermProjectResource;
use App\Models\HrmsProject;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsShortTermProject extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsShortTermProjectResource::class;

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
            'breadcrumbLabel' => __('View Short Term Project'),
            'detailsTitle' => __('Short Term project details'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Short Term Project List',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($project)
                ? $resource::getUrl('edit', ['record' => $project])
                : null,
        ];
    }
}
