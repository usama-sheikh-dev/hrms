<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgHeadResource;
use App\Support\HrmsOrganogram;

class ListHrmsOrgHead extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrgHeadResource::class;

    public string $orgLevel = HrmsOrganogram::LEVEL_HEAD;

    public static function getResource(): string
    {
        return HrmsOrgHeadResource::class;
    }
}
