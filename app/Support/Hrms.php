<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SysUserPermission;
use App\Models\SysUserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final class Hrms
{
    /** @var array<string, bool> Cache per PHP request (Filament calls {@see self::can()} many times per page). */
    private static array $canCache = [];

    public static function systemId(): int
    {
        return (int) config('hrms.system_id', 8);
    }

    public static function clearCanCache(): void
    {
        self::$canCache = [];
    }

    /**
     * HRMS authorization: platform bypass, HRMS_ADMIN full access, other portal roles
     * (HRMS_DIRECTOR / HRMS_AD_I / HRMS_AD_II) via sys_role_permissions.
     * When $permissionCode is null, checks "may open HRMS shell" (dashboard / sidebar).
     *
     * OPS modules require an active {@see HrmsOpsPortalGrant} (Option A allowlist).
     * Role alone is not enough — without a grant the user is treated as ESS.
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

        if ($user->hasRoleInSystem('admin', $sid)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        // Option A: OPS shell + module permissions require Portal Access Manager grant.
        if (! HrmsOpsPortalGrant::has($user)) {
            self::$canCache[$cacheKey] = false;

            return false;
        }

        if ($permissionCode === null || $permissionCode === '') {
            $shell = self::canAccessHrmsShell($user, $sid);
            self::$canCache[$cacheKey] = $shell;

            return $shell;
        }

        if ($user->hasRoleInSystem('HRMS_ADMIN', $sid)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        if ($user->hasPermissionInSystem($permissionCode, $sid, null, null, $operation)) {
            self::$canCache[$cacheKey] = true;

            return true;
        }

        self::$canCache[$cacheKey] = false;

        return false;
    }

    /**
     * module.action slug from the RBAC guide → underlying {@see self::can()} on sys_permissions.
     *
     * Special slugs: {@see HrmsLeaveAccess::mayCancelAnyPendingLeave()} for `leave.cancel_any`.
     */
    public static function ability(?User $user, string $slug): bool
    {
        if (! $user) {
            return false;
        }

        $slug = strtolower(trim($slug));

        if ($slug === 'leave.cancel_any') {
            return HrmsLeaveAccess::mayCancelAnyPendingLeave($user);
        }

        /** @var mixed $abilities */
        $abilities = config('hrms_abilities');

        if (! is_array($abilities)) {
            return false;
        }

        /** @var mixed $mapping */
        $mapping = $abilities[$slug] ?? null;

        if ($slug === 'leave.approve') {
            if (is_array($mapping) && count($mapping) >= 2 && self::can($user, (string) $mapping[0], (string) $mapping[1])) {
                return true;
            }

            // HR managers run the approval queue when they can view leave; survives missing HRMS_LEAVE_APPROVE rows or stale config cache.
            return HrmsLeaveAccess::isHrmsHrManager($user) && self::can($user, 'HRMS_LEAVE', 'read');
        }

        if (! is_array($mapping) || count($mapping) < 2) {
            return false;
        }

        return self::can($user, (string) $mapping[0], (string) $mapping[1]);
    }

    private static function canAccessHrmsShell(User $user, int $sid): bool
    {
        if (! HrmsOpsPortalGrant::has($user)) {
            return false;
        }

        return $user->hasRoleInSystem(['HRMS_ADMIN', 'HRMS_DIRECTOR', 'HRMS_AD_I', 'HRMS_AD_II'], $sid);
    }

    /**
     * Whether this login may authenticate into the HRMS Filament panel (/admin).
     * Credentials alone are not enough — the account must belong to HRMS (systemId 8).
     */
    public static function mayLoginToPanel(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (self::hasLoginSuperHrmsBypass($user)) {
            return true;
        }

        $sid = self::systemId();

        if ($user->hasRoleInSystem(['admin', 'HRMS_ADMIN', 'HRMS_DIRECTOR', 'HRMS_AD_I', 'HRMS_AD_II'], $sid)) {
            return true;
        }

        return SysUserRole::query()
            ->where('uid', $user->loginId)
            ->where('systemId', $sid)
            ->where('isActive', 1)
            ->where(function ($query): void {
                $query->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->exists()
            || SysUserPermission::query()
                ->where('uid', $user->loginId)
                ->where('systemId', $sid)
                ->where('isActive', 1)
                ->where(function ($query): void {
                    $query->whereNull('expiresAt')
                        ->orWhere('expiresAt', '>', now());
                })
                ->exists();
    }

    /**
     * Directors & Senior Officials — portal view-only role (no create/update/delete).
     * Only applies when the Director has an active OPS portal grant.
     */
    public static function isDirectorViewOnly(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasRoleInSystem('HRMS_DIRECTOR', self::systemId())
            && HrmsOpsPortalGrant::has($user, 'HRMS_DIRECTOR');
    }

    /**
     * Whether the user may download uploaded/stored files (employee docs, leave attachments, etc.).
     * View-only directors may preview/view inline but not download those uploads.
     *
     * Report Excel/PDF/Print and employee profile PDF use {@see canDownloadGeneratedExports()} instead.
     */
    public static function canDownloadStoredFiles(?User $user = null): bool
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return false;
        }

        return ! self::isDirectorViewOnly($user);
    }

    /**
     * Generated exports (reports Excel/PDF/Print, employee profile PDF).
     * Allowed for portal roles with read access — including view-only Directors.
     */
    public static function canDownloadGeneratedExports(?User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (! $user) {
            return false;
        }

        if (self::isEssOnlyUser($user)) {
            return false;
        }

        return self::can($user, 'HRMS_REPORTS', 'read')
            || self::can($user, 'HRMS_EMPLOYEES', 'read')
            || self::can($user, 'HRMS_ATTENDANCE', 'read')
            || self::can($user, 'HRMS_LEAVE', 'read');
    }

    /**
     * Employee Self-Service (ESS) portal — no active OPS portal grant.
     *
     * Option A: even if the user holds HRMS_ADMIN / DIRECTOR / AD-I / AD-II in
     * sys_user_roles, without Portal Access Manager grant they land on ESS.
     */
    public static function isEssOnlyUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (self::hasLoginSuperHrmsBypass($user)) {
            return false;
        }

        $sid = self::systemId();

        if ($user->hasRoleInSystem('admin', $sid)) {
            return false;
        }

        // Active OPS grant → operations portal, not ESS.
        if (HrmsOpsPortalGrant::has($user)) {
            return false;
        }

        // Anyone else who may enter the panel uses the employee self-service shell.
        return self::mayLoginToPanel($user);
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
