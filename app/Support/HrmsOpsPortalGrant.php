<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsPortalAccess;
use App\Models\User;
use Database\Seeders\HrmsRolesSeeder;
use Illuminate\Support\Facades\Schema;

/**
 * OPS portal allowlist checks (Option A).
 * ESS = Employee Self-Service; OPS = Operations (Admin / Director / AD-I / AD-II).
 */
final class HrmsOpsPortalGrant
{
    /** @var array<string, bool> */
    private static array $requestCache = [];

    /**
     * @return list<string>
     */
    public static function opsRoleCodes(): array
    {
        if (method_exists(HrmsRolesSeeder::class, 'opsRoleCodes')) {
            return HrmsRolesSeeder::opsRoleCodes();
        }

        return ['HRMS_ADMIN', 'HRMS_DIRECTOR', 'HRMS_AD_I', 'HRMS_AD_II'];
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('hrms_portal_access');
    }

    /**
     * Whether the login has an active OPS portal grant (any role, or a specific roleCode).
     */
    public static function has(?User $user, ?string $roleCode = null): bool
    {
        if (! $user) {
            return false;
        }

        if (! self::tableReady()) {
            // Pre-migration safety: fall back to role presence so deploys are not locked out.
            $sid = Hrms::systemId();
            if ($roleCode !== null && $roleCode !== '') {
                return $user->hasRoleInSystem($roleCode, $sid);
            }

            return $user->hasRoleInSystem(self::opsRoleCodes(), $sid);
        }

        $loginId = (int) $user->getAuthIdentifier();
        if ($loginId < 1) {
            return false;
        }

        $cacheKey = $loginId.'|'.($roleCode ?? '*');
        if (array_key_exists($cacheKey, self::$requestCache)) {
            return self::$requestCache[$cacheKey];
        }

        $query = HrmsPortalAccess::query()
            ->active()
            ->forLogin($loginId)
            ->whereIn('roleCode', self::opsRoleCodes());

        if ($roleCode !== null && $roleCode !== '') {
            $query->forRole($roleCode);
        }

        return self::$requestCache[$cacheKey] = $query->exists();
    }

    public static function clearRequestCache(): void
    {
        self::$requestCache = [];
    }

    /**
     * Active grant role code for this login, if any.
     */
    public static function activeRoleCode(?User $user): ?string
    {
        if (! $user || ! self::tableReady()) {
            return null;
        }

        $loginId = (int) $user->getAuthIdentifier();
        if ($loginId < 1) {
            return null;
        }

        $code = HrmsPortalAccess::query()
            ->active()
            ->forLogin($loginId)
            ->whereIn('roleCode', self::opsRoleCodes())
            ->orderByDesc('grantedAt')
            ->value('roleCode');

        return is_string($code) && $code !== '' ? $code : null;
    }
}
