<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgSubSection2;
use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;
use App\Support\HrmsOrganogram;

class HrmsOrgSubSection2Resource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_SUB_SECTION_2;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgSubSection2::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'view' => static::orgUnitViewRoute(),
            'edit' => static::orgUnitEditRoute(),
        ];
    }
}
