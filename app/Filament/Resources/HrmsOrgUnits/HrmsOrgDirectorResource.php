<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Support\HrmsOrganogram;

class HrmsOrgDirectorResource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_SECTION;
    }
}
