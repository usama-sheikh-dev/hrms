<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection1Resource;
use App\Support\HrmsOrganogram;

class ListHrmsOrgSubSection1 extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrgSubSection1Resource::class;

    public string $orgLevel = HrmsOrganogram::LEVEL_SUB_SECTION_1;

    public static function getResource(): string
    {
        return HrmsOrgSubSection1Resource::class;
    }
}
