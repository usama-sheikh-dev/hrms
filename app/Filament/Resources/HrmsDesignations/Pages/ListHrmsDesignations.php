<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use Filament\Resources\Pages\ListRecords;

class ListHrmsDesignations extends ListRecords
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.hrms-list-page';

    protected function getHeaderActions(): array
    {
        return [];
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
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'boxTitle' => ($resource::getPluralModelLabel() ?? 'Designations').' list',
            'createLabel' => 'New '.($resource::getModelLabel() ?? 'Designation'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
