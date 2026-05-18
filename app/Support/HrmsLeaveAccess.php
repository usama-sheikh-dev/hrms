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
     */
    public static function isHrOrAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $sid = Hrms::systemId();

        if ($user->hasRoleInSystem(['HRMS_ADMIN', 'HRMS_HR'], $sid)) {
            return true;
        }

        if ($user->hasRole(['admin', 'INST_REG_ADMIN'])) {
            return true;
        }

        $levels = config('hrms.platform_super_levels_full_access', [1, 4, 6]);
        $super = (int) ($user->getAttribute('super') ?? 0);

        return $super > 0 && is_array($levels) && in_array($super, $levels, true);
    }

    /**
     * When false, UI/API must scope leave requests to {@see self::authEmployeeId()}.
     */
    public static function canViewAllLeaveRequests(?User $user): bool
    {
        return self::isHrOrAdmin($user);
    }

    public static function authEmployeeId(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        $id = HrmsEmployee::query()
            ->where('userId', (int) $user->getAuthIdentifier())
            ->where('isActive', true)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function canActOnBehalfOfEmployee(?User $user, int $employeeId): bool
    {
        if (self::isHrOrAdmin($user)) {
            return true;
        }

        return self::authEmployeeId($user) === $employeeId;
    }

    /**
     * HR manager role (approval workflow only — no leave submission per sprint guide).
     */
    public static function isHrmsHrManager(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasRoleInSystem('HRMS_HR', Hrms::systemId());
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
     * HRMS admin / platform admins may create leave for another employee (support); HR managers may not.
     */
    public static function maySubmitLeaveOnBehalfOfOthers(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (self::isHrmsHrManager($user)) {
            return false;
        }

        $sid = Hrms::systemId();

        if ($user->hasRoleInSystem('HRMS_ADMIN', $sid)) {
            return true;
        }

        if ($user->hasRole(['admin', 'INST_REG_ADMIN'])) {
            return true;
        }

        $levels = config('hrms.platform_super_levels_full_access', [1, 4, 6]);
        $super = (int) ($user->getAttribute('super') ?? 0);

        return $super > 0 && is_array($levels) && in_array($super, $levels, true);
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

        $sid = Hrms::systemId();

        if ($user->hasRoleInSystem('HRMS_ADMIN', $sid)) {
            return true;
        }

        if ($user->hasRole(['admin', 'INST_REG_ADMIN'])) {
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

        if (self::isHrmsHrManager($user)) {
            throw new InvalidArgumentException('HR managers only approve or reject leave; they cannot submit new requests.');
        }

        if (self::maySubmitLeaveOnBehalfOfOthers($user)) {
            if ($employeeId < 1) {
                throw new InvalidArgumentException('Select an employee for this leave request.');
            }

            return;
        }

        if (self::authEmployeeId($user) !== $employeeId) {
            throw new InvalidArgumentException('You can only submit leave for yourself.');
        }
    }
}
