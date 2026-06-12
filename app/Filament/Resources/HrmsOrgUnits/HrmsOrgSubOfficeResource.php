<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgSubOffice;
use App\Support\HrmsOrganogram;

class HrmsOrgSubOfficeResource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_SUB_OFFICE;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgSubOffice::route('/'),
        ];
    }
}
