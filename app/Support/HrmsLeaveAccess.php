<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\User;
use InvalidArgumentException;

final class HrmsLeaveAccess
{
    /**
     * HR / admin roles that may see and act on all employees' leave data.
     * Admin + AD-I + AD-II have Leave Management (no employment-type scope on leave).
     */
    public static function isHrOrAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // Portal Access Manager grant role wins (Admin / AD-I / AD-II).
        if (HrmsAdPortalAccess::isAdmin($user)
            || HrmsAdPortalAccess::isAdI($user)
            || HrmsAdPortalAccess::isAdII($user)) {
            return true;
        }

        $sid = Hrms::systemId();
        if ($user->hasRoleInSystem('admin', $sid)) {
            return true;
        }

        $levels = config('hrms.platform_super_levels_full_access', [1, 4, 6]);
        $super = (int) ($user->getAttribute('super') ?? 0);

        return $super > 0 && is_array($levels) && in_array($super, $levels, true);
    }

    /**
     * When false, UI/API must scope leave requests to {@see self::authEmployeeId()}.
     * HR/Admin, AD portals, and Directors & Senior Officials may view all (directors remain write-restricted).
     */
    public static function canViewAllLeaveRequests(?User $user): bool
    {
        if (self::isHrOrAdmin($user)) {
            return true;
        }

        return Hrms::isDirectorViewOnly($user);
    }

    public static function authEmployeeId(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        $id = HrmsEmployee::query()
            ->where('uid', (int) $user->getAuthIdentifier())
            ->where('isActive', true)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function canActOnBehalfOfEmployee(?User $user, int $employeeId): bool
    {
        if (! self::isHrOrAdmin($user)) {
            return self::authEmployeeId($user) === $employeeId;
        }

        // Leave is not employment-type scoped for Admin / AD portals.
        return $employeeId > 0 && HrmsEmployee::query()->whereKey($employeeId)->exists();
    }

    /**
     * Leave approve / reject queue — users with HRMS_LEAVE_APPROVE (Admin in the access matrix).
     * AD-I / AD-II have Leave Full but not approve.
     */
    public static function isHrmsHrManager(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return Hrms::can($user, 'HRMS_LEAVE_APPROVE', 'update')
            || Hrms::can($user, 'HRMS_LEAVE_APPROVE', 'create')
            || Hrms::can($user, 'HRMS_LEAVE_APPROVE', 'read');
    }

    /**
     * HR managers may cancel any employee's pending request (same permission bar as approve/reject).
     */
    public static function mayHrManagerCancelPendingLeave(?User $user): bool
    {
        if (! $user || ! self::isHrmsHrManager($user)) {
            return false;
        }

        return Hrms::ability($user, 'leave.approve');
    }

    /**
     * HR / admin / AD-II may record leave on behalf of employees (wireframe: manual entry, auto-approved).
     */
    public static function maySubmitLeaveOnBehalfOfOthers(?User $user): bool
    {
        return self::isHrOrAdmin($user);
    }

    /**
     * Cancel someone else's pending leave (support / admin). HR managers use {@see mayHrManagerCancelPendingLeave()} instead.
     */
    public static function mayCancelAnyPendingLeave(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (self::isHrmsHrManager($user)) {
            return false;
        }

        if (HrmsAdPortalAccess::isAdmin($user)) {
            return true;
        }

        $sid = Hrms::systemId();
        if ($user->hasRoleInSystem('admin', $sid)) {
            return true;
        }

        $levels = config('hrms.platform_super_levels_full_access', [1, 4, 6]);
        $super = (int) ($user->getAttribute('super') ?? 0);

        return $super > 0 && is_array($levels) && in_array($super, $levels, true);
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function assertEmployeeMaySubmitLeaveFor(?User $user, int $employeeId): void
    {
        if ($user === null) {
            throw new InvalidArgumentException('Not authenticated.');
        }

        // Approve-only operators cannot open new requests; Admin has Leave Full + Approve and may submit.
        if (self::isHrmsHrManager($user) && ! Hrms::can($user, 'HRMS_LEAVE', 'create')) {
            throw new InvalidArgumentException('HR managers only approve or reject leave; they cannot submit new requests.');
        }

        if (self::maySubmitLeaveOnBehalfOfOthers($user)) {
            if ($employeeId < 1) {
                throw new InvalidArgumentException('Select an employee for this leave request.');
            }

            if (! self::canActOnBehalfOfEmployee($user, $employeeId)) {
                throw new InvalidArgumentException('You can only record leave for employees in your portal scope.');
            }

            return;
        }

        if (self::authEmployeeId($user) !== $employeeId) {
            throw new InvalidArgumentException('You can only submit leave for yourself.');
        }
    }
}
