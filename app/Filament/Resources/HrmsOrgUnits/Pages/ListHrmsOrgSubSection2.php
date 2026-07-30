<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection2Resource;
use App\Support\HrmsOrganogram;

class ListHrmsOrgSubSection2 extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrgSubSection2Resource::class;

    public string $orgLevel = HrmsOrganogram::LEVEL_SUB_SECTION_2;

    public static function getResource(): string
    {
        return HrmsOrgSubSection2Resource::class;
    }
}
