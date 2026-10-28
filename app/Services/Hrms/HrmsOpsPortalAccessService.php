<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsPortalAccess;
use App\Support\Hrms;
use App\Support\HrmsOpsPortalGrant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

/**
 * Grant / revoke OPS portal allowlist rows (Settings → Portal Access Manager).
 * Persists sys_roles.roleId; public methods still accept roleCode from the UI.
 */
final class HrmsOpsPortalAccessService
{
    /**
     * @return list<array{id: int, name: string, username: string, email: string}>
     */
    public function usersWithRoleEligibleForGrant(string $roleCode): array
    {
        $roleId = $this->requireOpsRoleId($roleCode);

        if (! Schema::hasTable('login') || ! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return [];
        }

        $systemId = Hrms::systemId();

        $grantedLoginIds = [];
        if (HrmsOpsPortalGrant::tableReady()) {
            $grantedLoginIds = HrmsPortalAccess::query()
                ->active()
                ->forRoleId($roleId)
                ->pluck('loginId')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        $uidQuery = DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->where('roleId', $roleId)
            ->where('isActive', 1)
            ->where(function ($q): void {
                $q->whereNull('expiresAt')->orWhere('expiresAt', '>', now());
            });

        if ($grantedLoginIds !== []) {
            $uidQuery->whereNotIn('uid', $grantedLoginIds);
        }

        $loginIds = $uidQuery->pluck('uid')->map(static fn ($id): int => (int) $id)->unique()->values()->all();
        if ($loginIds === []) {
            return [];
        }

        return DB::table('login')
            ->whereIn('loginId', $loginIds)
            ->orderBy('Name')
            ->get(['loginId', 'Name', 'username', 'email'])
            ->map(static fn ($row): array => [
                'id' => (int) $row->loginId,
                'name' => trim((string) ($row->Name ?? '')) !== ''
                    ? (string) $row->Name
                    : (string) ($row->username ?? ('#'.$row->loginId)),
                'username' => (string) ($row->username ?? ''),
                'email' => (string) ($row->email ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Active grants query for Settings → Portal Access Manager list (join login for search/sort).
     *
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsPortalAccess>
     */
    public function activeGrantsQuery(string $roleCode, string $search = ''): \Illuminate\Database\Eloquent\Builder
    {
        $roleId = $this->requireOpsRoleId($roleCode);
        $this->assertTableReady();

        $query = HrmsPortalAccess::query()
            ->from('hrms_portal_access')
            ->active()
            ->forRoleId($roleId)
            ->leftJoin('login', 'login.loginId', '=', 'hrms_portal_access.loginId')
            ->select([
                'hrms_portal_access.*',
                'login.Name as loginName',
                'login.username as loginUsername',
                'login.email as loginEmail',
            ]);

        $search = trim($search);
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('login.Name', 'LIKE', $like)
                    ->orWhere('login.username', 'LIKE', $like)
                    ->orWhere('login.email', 'LIKE', $like);
            });
        }

        return $query;
    }

    /**
     * @return list<array{
     *     id: int,
     *     loginId: int,
     *     roleId: int,
     *     roleCode: string,
     *     name: string,
     *     username: string,
     *     email: string,
     *     grantedAt: string|null
     * }>
     */
    public function listActiveGrants(?string $roleCode = null): array
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            return [];
        }

        $opsIds = HrmsOpsPortalGrant::opsRoleIds();
        if ($opsIds === []) {
            return [];
        }

        $query = HrmsPortalAccess::query()
            ->active()
            ->whereIn('roleId', $opsIds)
            ->orderByDesc('grantedAt');

        if ($roleCode !== null && $roleCode !== '') {
            $query->forRoleId($this->requireOpsRoleId($roleCode));
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return [];
        }

        $loginIds = $rows->pluck('loginId')->map(static fn ($id): int => (int) $id)->unique()->all();
        $logins = DB::table('login')
            ->whereIn('loginId', $loginIds)
            ->get(['loginId', 'Name', 'username', 'email'])
            ->keyBy('loginId');

        return $rows->map(static function (HrmsPortalAccess $grant) use ($logins): array {
            $login = $logins->get($grant->loginId);
            $roleId = (int) $grant->roleId;

            return [
                'id' => (int) $grant->getKey(),
                'loginId' => (int) $grant->loginId,
                'roleId' => $roleId,
                'roleCode' => HrmsOpsPortalGrant::roleCodeForId($roleId) ?? '',
                'name' => $login
                    ? (trim((string) ($login->Name ?? '')) !== ''
                        ? (string) $login->Name
                        : (string) ($login->username ?? ('#'.$grant->loginId)))
                    : '#'.$grant->loginId,
                'username' => $login ? (string) ($login->username ?? '') : '',
                'email' => $login ? (string) ($login->email ?? '') : '',
                'grantedAt' => $grant->grantedAt?->format('Y-m-d H:i') ?? null,
            ];
        })->values()->all();
    }

    public function grant(int $loginId, string $roleCode, ?int $grantedBy = null, ?string $notes = null): HrmsPortalAccess
    {
        $roleId = $this->requireOpsRoleId($roleCode);
        $this->assertTableReady();

        if ($loginId < 1) {
            throw new InvalidArgumentException('Invalid login.');
        }

        if (! $this->userHasActiveOpsRoleId($loginId, $roleId)) {
            throw new RuntimeException('Selected user does not have this role. Assign the role first, then grant portal access.');
        }

        $grantedBy = $grantedBy ?? (int) (Auth::id() ?: 0);
        $now = now();

        return DB::transaction(function () use ($loginId, $roleId, $grantedBy, $notes, $now): HrmsPortalAccess {
            // One active OPS grant per login.
            HrmsPortalAccess::query()
                ->forLogin($loginId)
                ->active()
                ->where('roleId', '!=', $roleId)
                ->update([
                    'isActive' => 0,
                    'revokedBy' => $grantedBy > 0 ? $grantedBy : null,
                    'revokedAt' => $now,
                    'updatedAt' => $now,
                ]);

            $existing = HrmsPortalAccess::query()
                ->forLogin($loginId)
                ->forRoleId($roleId)
                ->first();

            if ($existing) {
                $existing->fill([
                    'isActive' => 1,
                    'grantedBy' => $grantedBy > 0 ? $grantedBy : null,
                    'grantedAt' => $now,
                    'revokedBy' => null,
                    'revokedAt' => null,
                    'notes' => $notes,
                ]);
                $existing->save();
                HrmsOpsPortalGrant::clearRequestCache();
                Hrms::clearCanCache();

                return $existing->fresh() ?? $existing;
            }

            $grant = HrmsPortalAccess::query()->create([
                'loginId' => $loginId,
                'roleId' => $roleId,
                'isActive' => 1,
                'grantedBy' => $grantedBy > 0 ? $grantedBy : null,
                'grantedAt' => $now,
                'notes' => $notes,
            ]);

            HrmsOpsPortalGrant::clearRequestCache();
            Hrms::clearCanCache();

            return $grant;
        });
    }

    public function revoke(int $grantId, ?int $revokedBy = null): void
    {
        $this->assertTableReady();

        $grant = HrmsPortalAccess::query()->find($grantId);
        if (! $grant || ! $grant->isActive) {
            throw new RuntimeException('Portal access grant not found or already revoked.');
        }

        $actorId = $revokedBy ?? (int) (Auth::id() ?: 0);

        if ((int) $grant->loginId === $actorId) {
            throw new RuntimeException('You cannot revoke your own portal access.');
        }

        $adminRoleId = HrmsOpsPortalGrant::roleIdForCode('HRMS_ADMIN');
        if ($adminRoleId !== null
            && (int) $grant->roleId === $adminRoleId
            && $this->activeAdminGrantCount($adminRoleId) <= 1) {
            throw new RuntimeException('Cannot revoke the last Administrator portal access.');
        }

        $grant->fill([
            'isActive' => 0,
            'revokedBy' => $actorId > 0 ? $actorId : null,
            'revokedAt' => now(),
        ]);
        $grant->save();

        HrmsOpsPortalGrant::clearRequestCache();
        Hrms::clearCanCache();
    }

    /**
     * Ensure an active grant exists for a login that already has the OPS role (seed / backfill).
     */
    public function ensureGrant(int $loginId, string $roleCode, ?string $notes = null): void
    {
        if (! HrmsOpsPortalGrant::tableReady() || $loginId < 1) {
            return;
        }

        try {
            $roleId = $this->requireOpsRoleId($roleCode);
        } catch (InvalidArgumentException) {
            return;
        }

        if (! $this->userHasActiveOpsRoleId($loginId, $roleId)) {
            return;
        }

        $existing = HrmsPortalAccess::query()
            ->forLogin($loginId)
            ->forRoleId($roleId)
            ->active()
            ->exists();

        if ($existing) {
            return;
        }

        $this->grant($loginId, $roleCode, $loginId, $notes ?? 'Backfilled OPS portal access');
    }

    /**
     * Backfill grants for every login that currently holds an active OPS role.
     *
     * @return int Number of grants created/reactivated
     */
    public function backfillFromActiveOpsRoles(): int
    {
        if (! HrmsOpsPortalGrant::tableReady()
            || ! Schema::hasTable('sys_user_roles')
            || ! Schema::hasTable('sys_roles')) {
            return 0;
        }

        $systemId = Hrms::systemId();
        $count = 0;

        foreach (HrmsOpsPortalGrant::opsRoleCodes() as $roleCode) {
            $roleId = HrmsOpsPortalGrant::roleIdForCode($roleCode);
            if ($roleId === null) {
                continue;
            }

            $loginIds = DB::table('sys_user_roles')
                ->where('systemId', $systemId)
                ->where('roleId', $roleId)
                ->where('isActive', 1)
                ->where(function ($q): void {
                    $q->whereNull('expiresAt')->orWhere('expiresAt', '>', now());
                })
                ->pluck('uid')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->all();

            foreach ($loginIds as $loginId) {
                $before = HrmsPortalAccess::query()
                    ->forLogin($loginId)
                    ->forRoleId($roleId)
                    ->active()
                    ->exists();

                $this->ensureGrant($loginId, $roleCode, 'Backfilled from existing OPS role');

                $after = HrmsPortalAccess::query()
                    ->forLogin($loginId)
                    ->forRoleId($roleId)
                    ->active()
                    ->exists();

                if (! $before && $after) {
                    $count++;
                }
            }
        }

        return $count;
    }

    private function userHasActiveOpsRoleId(int $loginId, int $roleId): bool
    {
        return DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('systemId', Hrms::systemId())
            ->where('roleId', $roleId)
            ->where('isActive', 1)
            ->where(function ($q): void {
                $q->whereNull('expiresAt')->orWhere('expiresAt', '>', now());
            })
            ->exists();
    }

    private function activeAdminGrantCount(int $adminRoleId): int
    {
        return HrmsPortalAccess::query()
            ->active()
            ->forRoleId($adminRoleId)
            ->count();
    }

    private function requireOpsRoleId(string $roleCode): int
    {
        if (! in_array($roleCode, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            throw new InvalidArgumentException('Invalid OPS portal role.');
        }

        $roleId = HrmsOpsPortalGrant::roleIdForCode($roleCode);
        if ($roleId === null || $roleId < 1) {
            throw new RuntimeException("OPS role {$roleCode} is missing in sys_roles. Run HrmsRolesSeeder.");
        }

        return $roleId;
    }

    private function assertTableReady(): void
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            throw new RuntimeException('Portal access table is not available. Run migrations first.');
        }
    }
}
