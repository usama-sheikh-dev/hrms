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
 */
final class HrmsOpsPortalAccessService
{
    /**
     * @return list<array{id: int, name: string, username: string, email: string}>
     */
    public function usersWithRoleEligibleForGrant(string $roleCode): array
    {
        $this->assertOpsRole($roleCode);

        if (! Schema::hasTable('login') || ! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return [];
        }

        $systemId = Hrms::systemId();
        $roleId = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        if (! $roleId) {
            return [];
        }

        $grantedLoginIds = [];
        if (HrmsOpsPortalGrant::tableReady()) {
            $grantedLoginIds = HrmsPortalAccess::query()
                ->active()
                ->forRole($roleCode)
                ->pluck('loginId')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        $uidQuery = DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->where('roleId', (int) $roleId)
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
        $this->assertOpsRole($roleCode);
        $this->assertTableReady();

        $query = HrmsPortalAccess::query()
            ->from('hrms_portal_access')
            ->active()
            ->forRole($roleCode)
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

        $query = HrmsPortalAccess::query()
            ->active()
            ->whereIn('roleCode', HrmsOpsPortalGrant::opsRoleCodes())
            ->orderByDesc('grantedAt');

        if ($roleCode !== null && $roleCode !== '') {
            $this->assertOpsRole($roleCode);
            $query->forRole($roleCode);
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

            return [
                'id' => (int) $grant->getKey(),
                'loginId' => (int) $grant->loginId,
                'roleCode' => (string) $grant->roleCode,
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
        $this->assertOpsRole($roleCode);
        $this->assertTableReady();

        if ($loginId < 1) {
            throw new InvalidArgumentException('Invalid login.');
        }

        if (! $this->userHasActiveOpsRole($loginId, $roleCode)) {
            throw new RuntimeException('Selected user does not have this role. Assign the role first, then grant portal access.');
        }

        $grantedBy = $grantedBy ?? (int) (Auth::id() ?: 0);
        $now = now();

        return DB::transaction(function () use ($loginId, $roleCode, $grantedBy, $notes, $now): HrmsPortalAccess {
            // One active OPS grant per login.
            HrmsPortalAccess::query()
                ->forLogin($loginId)
                ->active()
                ->where('roleCode', '!=', $roleCode)
                ->update([
                    'isActive' => 0,
                    'revokedBy' => $grantedBy > 0 ? $grantedBy : null,
                    'revokedAt' => $now,
                    'updatedAt' => $now,
                ]);

            $existing = HrmsPortalAccess::query()
                ->forLogin($loginId)
                ->forRole($roleCode)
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
                'roleCode' => $roleCode,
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

        if ($grant->roleCode === 'HRMS_ADMIN' && $this->activeAdminGrantCount() <= 1) {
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
            $this->assertOpsRole($roleCode);
        } catch (InvalidArgumentException) {
            return;
        }

        if (! $this->userHasActiveOpsRole($loginId, $roleCode)) {
            return;
        }

        $existing = HrmsPortalAccess::query()
            ->forLogin($loginId)
            ->forRole($roleCode)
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
            $roleId = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $roleCode)
                ->value('roleId');

            if (! $roleId) {
                continue;
            }

            $loginIds = DB::table('sys_user_roles')
                ->where('systemId', $systemId)
                ->where('roleId', (int) $roleId)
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
                    ->forRole($roleCode)
                    ->active()
                    ->exists();

                $this->ensureGrant($loginId, $roleCode, 'Backfilled from existing OPS role');

                $after = HrmsPortalAccess::query()
                    ->forLogin($loginId)
                    ->forRole($roleCode)
                    ->active()
                    ->exists();

                if (! $before && $after) {
                    $count++;
                }
            }
        }

        return $count;
    }

    private function userHasActiveOpsRole(int $loginId, string $roleCode): bool
    {
        $systemId = Hrms::systemId();
        $roleId = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        if (! $roleId) {
            return false;
        }

        return DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('systemId', $systemId)
            ->where('roleId', (int) $roleId)
            ->where('isActive', 1)
            ->where(function ($q): void {
                $q->whereNull('expiresAt')->orWhere('expiresAt', '>', now());
            })
            ->exists();
    }

    private function activeAdminGrantCount(): int
    {
        return HrmsPortalAccess::query()
            ->active()
            ->forRole('HRMS_ADMIN')
            ->count();
    }

    private function assertOpsRole(string $roleCode): void
    {
        if (! in_array($roleCode, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            throw new InvalidArgumentException('Invalid OPS portal role.');
        }
    }

    private function assertTableReady(): void
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            throw new RuntimeException('Portal access table is not available. Run migrations first.');
        }
    }
}
