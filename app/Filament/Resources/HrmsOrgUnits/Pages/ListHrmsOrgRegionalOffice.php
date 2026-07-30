<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgRegionalOfficeResource;
use App\Support\HrmsOrganogram;

class ListHrmsOrgRegionalOffice extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrgRegionalOfficeResource::class;

    public string $orgLevel = HrmsOrganogram::LEVEL_REGIONAL_OFFICE;

    public static function getResource(): string
    {
        return HrmsOrgRegionalOfficeResource::class;
    }
}
