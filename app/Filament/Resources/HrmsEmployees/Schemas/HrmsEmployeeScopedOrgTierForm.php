<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOfficeScope;
use App\Support\NavttcHqHierarchy;

final class HrmsEmployeeScopedOrgTierForm
{
    public static function scopedDdHasAdPosts(callable $get): bool
    {
        $ddId = $get('orgSubSection1Id');
        if (! filled($ddId)) {
            return false;
        }

        return HrmsEmployeeOrgPlacement::optionsForLevel(
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
            (int) $ddId,
            $get('roleLevelCode'),
            $get('officeScope'),
        ) !== [];
    }

    /**
     * Regional / sub office HQ post roles use tier IDs instead of NAVTTC name keys.
     */
    public static function usesScopedTierPlacement(callable $get): bool
    {
        if (! NavttcHqHierarchy::isHqPostRole($get('roleLevelCode'))) {
            return false;
        }

        $scope = $get('officeScope') ?? HrmsOfficeScope::HEAD_OFFICE;

        return ! HrmsOfficeScope::isHeadOfficeLike($scope);
    }
}
