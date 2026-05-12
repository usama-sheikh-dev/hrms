<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use Filament\Resources\Pages\ListRecords;

class ListHrmsEmployees extends ListRecords
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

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
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Employees',
            'boxTitle' => ($resource::getPluralModelLabel() ?? 'Employees').' list',
            'createLabel' => 'New '.($resource::getModelLabel() ?? 'Employee'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
        ];
    }
}
