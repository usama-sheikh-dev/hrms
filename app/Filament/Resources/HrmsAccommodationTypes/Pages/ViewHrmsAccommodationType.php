<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource;
use App\Models\HrmsAccommodationType;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsAccommodationType extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsAccommodationTypeResource::class;

    protected string $view = 'filament.resources.hrms.accommodation-types.view-hrms-accommodation-type';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsAccommodationType $type */
        $type = $this->record;
        $resource = static::getResource();

        return [
            'type' => $type,
            'breadcrumbLabel' => __('View Accommodation Type'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Accommodation Types',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($type)
                ? $resource::getUrl('edit', ['record' => $type])
                : null,
        ];
    }
}
