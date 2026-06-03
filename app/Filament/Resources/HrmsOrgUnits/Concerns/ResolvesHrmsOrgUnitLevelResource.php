<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Support\HrmsOrganogram;

trait ResolvesHrmsOrgUnitLevelResource
{
    public static function getResource(): string
    {
        $level = HrmsOrganogram::levelFromRequestRoute();

        if ($level !== null) {
            return HrmsOrganogram::resourceClassForLevel($level);
        }

        return parent::getResource();
    }
}
