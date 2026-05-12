<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class Hrms
{
    /** @var array<string, bool> Cache per PHP request (Filament calls {@see self::can()} many times per page). */
    private static array $canCache = [];

    public static function systemId(): int
    {
        return (int) config('hrms.system_id', 8);
    }

    /**
     * Sprint 1 admin UI: platform admin, HRMS roles, or explicit HRMS permission on system 8.
     */
    public static function can(?User $user, ?string $permissionCode = null, ?string $operation = 'read'): bool
    {
        if (! $user) {
            return false;
        }

        $op = $operation ?? 'read';
        $code = $permissionCode ?? '';
        $cacheKey = (string) $user->getAuthIdentifier().'|'.$code.'|'.$op;
        if (\array_key_exists($cacheKey, self::$canCache)) {
            return self::$canCache[$cacheKey];
        }

        $sid = self::systemId();

        if (self::hasLoginSuperHrmsBypass($user)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        if ($user->hasRole(['admin', 'INST_REG_ADMIN'])) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        if ($user->hasRoleInSystem(['HRMS_ADMIN', 'HRMS_HR'], $sid)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        if ($permissionCode !== null && $user->hasPermissionInSystem($permissionCode, $sid, null, null, $operation)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        self::$canCache[$cacheKey] = false;

        return false;
    }

    /**
     * Legacy login.super tiers (1 super admin, 4 admin, 6 admin alt in seed data) that mirror full panel access.
     */
    private static function hasLoginSuperHrmsBypass(User $user): bool
    {
        $levels = config('hrms.platform_super_levels_full_access', [1, 4, 6]);
        if ($levels === [] || ! is_array($levels)) {
            return false;
        }

        $super = (int) ($user->getAttribute('super') ?? 0);

        return $super > 0 && in_array($super, $levels, true);
    }
}
