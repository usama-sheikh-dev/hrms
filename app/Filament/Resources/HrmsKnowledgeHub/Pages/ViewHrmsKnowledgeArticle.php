<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsKnowledgeArticle extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsKnowledgeHubResource::class;

    protected string $view = 'filament.resources.hrms.knowledge-hub.view-hrms-knowledge-article';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $this->getRecord()->loadMissing('files');

        return [
            'article' => $this->getRecord(),
            'sectionLabel' => $resource::getPluralModelLabel() ?? __('Knowledge Hub'),
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($this->getRecord())
                ? $resource::getUrl('edit', ['record' => $this->getRecord()])
                : null,
            'breadcrumbLabel' => __('View Article'),
        ];
    }
}
