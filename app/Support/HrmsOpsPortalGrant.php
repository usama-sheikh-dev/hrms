<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsPortalAccess;
use App\Models\User;
use Database\Seeders\HrmsRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * OPS portal allowlist checks (Option A).
 * ESS = Employee Self-Service; OPS = Operations (Admin / Director / AD-I / AD-II).
 *
 * DB stores sys_roles.roleId; public APIs still accept roleCode for UI/callers.
 */
final class HrmsOpsPortalGrant
{
    /** @var array<string, bool> */
    private static array $requestCache = [];

    /** @var array<string, int>|null roleCode => roleId */
    private static ?array $opsRoleIdByCode = null;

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

    /**
     * @return list<int>
     */
    public static function opsRoleIds(): array
    {
        return array_values(self::opsRoleIdByCode());
    }

    public static function roleIdForCode(string $roleCode): ?int
    {
        $map = self::opsRoleIdByCode();

        return $map[$roleCode] ?? null;
    }

    public static function roleCodeForId(int $roleId): ?string
    {
        foreach (self::opsRoleIdByCode() as $code => $id) {
            if ($id === $roleId) {
                return $code;
            }
        }

        return null;
    }

    public static function clearRoleIdCache(): void
    {
        self::$opsRoleIdByCode = null;
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('hrms_portal_access')
            && Schema::hasColumn('hrms_portal_access', 'roleId');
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

        $opsIds = self::opsRoleIds();
        if ($opsIds === []) {
            return self::$requestCache[$cacheKey] = false;
        }

        $query = HrmsPortalAccess::query()
            ->active()
            ->forLogin($loginId)
            ->whereIn('roleId', $opsIds);

        if ($roleCode !== null && $roleCode !== '') {
            $roleId = self::roleIdForCode($roleCode);
            if ($roleId === null) {
                return self::$requestCache[$cacheKey] = false;
            }
            $query->forRoleId($roleId);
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

        $opsIds = self::opsRoleIds();
        if ($opsIds === []) {
            return null;
        }

        $roleId = HrmsPortalAccess::query()
            ->active()
            ->forLogin($loginId)
            ->whereIn('roleId', $opsIds)
            ->orderByDesc('grantedAt')
            ->value('roleId');

        if ($roleId === null) {
            return null;
        }

        return self::roleCodeForId((int) $roleId);
    }

    /**
     * @return array<string, int>
     */
    private static function opsRoleIdByCode(): array
    {
        if (self::$opsRoleIdByCode !== null) {
            return self::$opsRoleIdByCode;
        }

        if (! Schema::hasTable('sys_roles')) {
            return self::$opsRoleIdByCode = [];
        }

        $rows = DB::table('sys_roles')
            ->where('systemId', Hrms::systemId())
            ->whereIn('roleCode', self::opsRoleCodes())
            ->get(['roleId', 'roleCode']);

        $map = [];
        foreach ($rows as $row) {
            $code = (string) ($row->roleCode ?? '');
            $id = (int) ($row->roleId ?? 0);
            if ($code !== '' && $id > 0) {
                $map[$code] = $id;
            }
        }

        return self::$opsRoleIdByCode = $map;
    }
}
