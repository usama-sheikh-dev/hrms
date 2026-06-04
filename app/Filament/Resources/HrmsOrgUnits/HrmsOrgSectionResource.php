<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgUnits;
use App\Filament\Resources\HrmsOrgUnits\Pages\ViewHrmsOrgUnit;
use App\Support\HrmsOrganogram;

class HrmsOrgSectionResource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_SECTION;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgUnits::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'view' => ViewHrmsOrgUnit::route('/details/{record}'),
            'edit' => EditHrmsOrgUnit::route('/details/{record}/edit'),
        ];
    }
}
