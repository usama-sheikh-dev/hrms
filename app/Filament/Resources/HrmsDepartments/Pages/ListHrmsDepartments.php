<?php

namespace App\Filament\Resources\HrmsDepartments\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDepartments\HrmsDepartmentResource;
use Filament\Resources\Pages\ListRecords;

class ListHrmsDepartments extends ListRecords
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDepartmentResource::class;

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
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Departments',
            'boxTitle' => ($resource::getPluralModelLabel() ?? 'Departments').' list',
            'createLabel' => 'New '.($resource::getModelLabel() ?? 'Department'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
