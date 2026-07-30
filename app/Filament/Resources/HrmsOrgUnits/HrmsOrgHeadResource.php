<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgHead;
use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;
use App\Support\HrmsOrganogram;

class HrmsOrgHeadResource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_HEAD;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgHead::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'view' => static::orgUnitViewRoute(),
            'edit' => static::orgUnitEditRoute(),
        ];
    }
}
