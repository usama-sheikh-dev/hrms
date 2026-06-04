<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Support\HrmsOrganogram;
use Filament\Panel;

class HrmsOrgSubSection1Resource extends HrmsOrgUnitResource
{
    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_SUB_SECTION_1;
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'sections/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1;
    }
}
