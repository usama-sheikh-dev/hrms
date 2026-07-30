<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgRegionalOffice;
use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;
use App\Support\HrmsOrganogram;

class HrmsOrgRegionalOfficeResource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_REGIONAL_OFFICE;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgRegionalOffice::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'view' => static::orgUnitViewRoute(),
            'edit' => static::orgUnitEditRoute(),
        ];
    }
}
