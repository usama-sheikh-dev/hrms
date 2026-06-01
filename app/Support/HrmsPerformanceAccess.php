<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class HrmsPerformanceAccess
{
    public static function canAccessModule(?User $user): bool
    {
        return $user !== null && Hrms::can($user, 'HRMS_EMPLOYEES', 'read');
    }

    public static function canManageAll(?User $user): bool
    {
        return HrmsLeaveAccess::isHrOrAdmin($user);
    }

    public static function canManageEmployee(?User $user, int $targetEmployeeId): bool
    {
        if (self::canManageAll($user)) {
            return true;
        }

        $reviewerId = HrmsLeaveAccess::authEmployeeId($user);
        if (! $reviewerId) {
            return false;
        }

        return HrmsPerformanceHierarchy::canManageEmployee($reviewerId, $targetEmployeeId);
    }

    /**
     * Performance reports (goals, reviews, feedback) are for managers / HR only — not employees.
     */
    public static function canAccessTeamPerformance(?User $user): bool
    {
        if (! self::canAccessModule($user)) {
            return false;
        }

        if (self::canManageAll($user)) {
            return true;
        }

        $empId = HrmsLeaveAccess::authEmployeeId($user);
        if (! $empId) {
            return false;
        }

        if (HrmsPerformanceHierarchy::reviewerHasHqWideAccess($user)) {
            return true;
        }

        return HrmsPerformanceHierarchy::manageableEmployees((int) $empId)->isNotEmpty();
    }

    public static function canViewEmployee(?User $user, int $targetEmployeeId): bool
    {
        return self::canManageEmployee($user, $targetEmployeeId);
    }
}
