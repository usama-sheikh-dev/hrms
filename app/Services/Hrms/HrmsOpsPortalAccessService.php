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
 *
 * - User picker: OPS-role logins that do not already have an active OPS portal grant
 *   (Admin / Director / AD-I / AD-II). One active grant per login.
 * - Grant: selected OPS role is assigned in sys_user_roles and becomes the effective
 *   portal on login (grant wins).
 */
final class HrmsOpsPortalAccessService
{
    /**
     * Logins that hold any OPS role and are eligible for a new grant.
     *
     * Excludes anyone with an active OPS portal grant for Admin / Director / AD-I / AD-II
     * (not only the selected role). $excludeRoleCode is kept for call-site compatibility
     * and is unused for filtering.
     *
     * @return list<array{id: int, name: string, username: string, email: string}>
     */
    public function usersWithAnyOpsRoleEligibleForGrant(?string $excludeRoleCode = null): array
    {
        unset($excludeRoleCode);

        if (! Schema::hasTable('login') || ! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return [];
        }

        $opsIds = HrmsOpsPortalGrant::opsRoleIds();
        if ($opsIds === []) {
            return [];
        }

        $systemId = Hrms::systemId();

        // Hide users who already have any active OPS portal access.
        $grantedLoginIds = [];
        if (HrmsOpsPortalGrant::tableReady()) {
            $grantedLoginIds = HrmsPortalAccess::query()
                ->active()
                ->whereIn('roleId', $opsIds)
                ->pluck('loginId')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $uidQuery = DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleId', $opsIds)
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
     * @deprecated Use usersWithAnyOpsRoleEligibleForGrant()
     *
     * @return list<array{id: int, name: string, username: string, email: string}>
     */
    public function usersWithRoleEligibleForGrant(string $roleCode): array
    {
        return $this->usersWithAnyOpsRoleEligibleForGrant($roleCode);
    }

    /**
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
     * Full grant/revoke audit trail across all OPS portal roles.
     *
     * @param  array{
     *     roleCode?: string|null,
     *     status?: string|null,
     *     search?: string|null,
     *     dateFrom?: string|null,
     *     dateTo?: string|null
     * }  $filters  status: ''|granted|revoked; dates as Y-m-d
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsPortalAccess>
     */
    public function historyQuery(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        $this->assertTableReady();

        $opsIds = HrmsOpsPortalGrant::opsRoleIds();
        if ($opsIds === []) {
            return HrmsPortalAccess::query()->whereRaw('1 = 0');
        }

        $query = HrmsPortalAccess::query()
            ->from('hrms_portal_access')
            ->whereIn('hrms_portal_access.roleId', $opsIds)
            ->leftJoin('login', 'login.loginId', '=', 'hrms_portal_access.loginId')
            ->select([
                'hrms_portal_access.*',
                'login.Name as loginName',
                'login.username as loginUsername',
                'login.email as loginEmail',
            ]);

        $roleCode = trim((string) ($filters['roleCode'] ?? ''));
        if ($roleCode !== '' && in_array($roleCode, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            $query->forRoleId($this->requireOpsRoleId($roleCode));
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status === 'granted') {
            $query->where('hrms_portal_access.isActive', 1);
        } elseif ($status === 'revoked') {
            $query->where('hrms_portal_access.isActive', 0);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('login.Name', 'LIKE', $like)
                    ->orWhere('login.username', 'LIKE', $like)
                    ->orWhere('login.email', 'LIKE', $like);
            });
        }

        $dateFrom = $this->normalizeFilterDateYmd($filters['dateFrom'] ?? null);
        $dateTo = $this->normalizeFilterDateYmd($filters['dateTo'] ?? null);
        if ($dateFrom !== null) {
            $query->whereDate('hrms_portal_access.grantedAt', '>=', $dateFrom);
        }
        if ($dateTo !== null) {
            $query->whereDate('hrms_portal_access.grantedAt', '<=', $dateTo);
        }

        return $query;
    }

    private function normalizeFilterDateYmd(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $date = trim((string) $date);
        if ($date === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            $parts = explode('-', $date);

            return $parts[2].'-'.$parts[1].'-'.$parts[0];
        }

        return null;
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

        // Candidate must already hold at least one OPS role (shown in the User dropdown).
        if (! $this->userHasAnyActiveOpsRole($loginId)) {
            throw new RuntimeException('Selected user does not have an OPS portal role (Admin / Director / AD-I / AD-II).');
        }

        $grantedBy = $grantedBy ?? (int) (Auth::id() ?: 0);
        $now = now();

        return DB::transaction(function () use ($loginId, $roleId, $roleCode, $grantedBy, $notes, $now): HrmsPortalAccess {
            // Make the granted role the effective OPS role in sys_user_roles.
            $this->assignOpsPortalRole($loginId, $roleId, $grantedBy > 0 ? $grantedBy : $loginId);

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
                'notes' => $notes ?? 'Granted via Settings → Portal Access Manager ('.$roleCode.')',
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

        DB::transaction(function () use ($grant, $actorId): void {
            $grant->fill([
                'isActive' => 0,
                'revokedBy' => $actorId > 0 ? $actorId : null,
                'revokedAt' => now(),
            ]);
            $grant->save();

            // Drop OPS role for this grant; keep / ensure HRMS_EMPLOYEE for ESS.
            $this->deactivateOpsRole((int) $grant->loginId, (int) $grant->roleId);
            $this->ensureEmployeeRole((int) $grant->loginId, $actorId > 0 ? $actorId : (int) $grant->loginId);
        });

        HrmsOpsPortalGrant::clearRequestCache();
        Hrms::clearCanCache();
    }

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

    /**
     * Activate the granted OPS role; deactivate other OPS portal roles; keep Employee.
     */
    private function assignOpsPortalRole(int $loginId, int $roleId, int $assignedBy): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $systemId = Hrms::systemId();
        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $now = now();

        $opsIds = HrmsOpsPortalGrant::opsRoleIds();
        $otherOpsIds = array_values(array_filter($opsIds, static fn (int $id): bool => $id !== $roleId));

        if ($otherOpsIds !== [] && $columns->contains('isActive')) {
            $deactivate = ['isActive' => 0];
            if ($columns->contains('updatedAt')) {
                $deactivate['updatedAt'] = $now;
            }
            DB::table('sys_user_roles')
                ->where('uid', $loginId)
                ->where('systemId', $systemId)
                ->whereIn('roleId', $otherOpsIds)
                ->update($deactivate);
        }

        $keys = [
            'uid' => $loginId,
            'roleId' => $roleId,
            'systemId' => $systemId,
            'scopeType' => 'global',
        ];

        $values = collect([
            'scopeId' => null,
            'assignedBy' => $assignedBy,
            'assignedAt' => $now,
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'Assigned via Settings → Portal Access Manager',
            'updatedAt' => $now,
            'createdAt' => $now,
        ])->filter(static fn ($value, $key): bool => $columns->contains($key))->all();

        $existingId = DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('roleId', $roleId)
            ->where('systemId', $systemId)
            ->where('scopeType', 'global')
            ->value('userRoleId');

        if ($existingId) {
            unset($values['createdAt']);
            DB::table('sys_user_roles')->where('userRoleId', $existingId)->update($values);
        } else {
            DB::table('sys_user_roles')->insert(array_merge($keys, $values));
        }

        $this->ensureEmployeeRole($loginId, $assignedBy);
    }

    private function deactivateOpsRole(int $loginId, int $roleId): void
    {
        if (! Schema::hasTable('sys_user_roles') || $roleId < 1) {
            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        if (! $columns->contains('isActive')) {
            return;
        }

        $payload = ['isActive' => 0];
        if ($columns->contains('updatedAt')) {
            $payload['updatedAt'] = now();
        }

        DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('systemId', Hrms::systemId())
            ->where('roleId', $roleId)
            ->update($payload);
    }

    private function ensureEmployeeRole(int $loginId, int $assignedBy): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $systemId = Hrms::systemId();
        $employeeRoleId = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', 'HRMS_EMPLOYEE')
            ->value('roleId');

        if (! $employeeRoleId) {
            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $now = now();
        $keys = [
            'uid' => $loginId,
            'roleId' => (int) $employeeRoleId,
            'systemId' => $systemId,
            'scopeType' => 'global',
        ];
        $values = collect([
            'scopeId' => null,
            'assignedBy' => $assignedBy,
            'assignedAt' => $now,
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'ESS role kept for Portal Access Manager revoke fallback',
            'updatedAt' => $now,
            'createdAt' => $now,
        ])->filter(static fn ($value, $key): bool => $columns->contains($key))->all();

        $existingId = DB::table('sys_user_roles')
            ->where($keys)
            ->value('userRoleId');

        if ($existingId) {
            unset($values['createdAt']);
            DB::table('sys_user_roles')->where('userRoleId', $existingId)->update($values);
        } else {
            DB::table('sys_user_roles')->insert(array_merge($keys, $values));
        }
    }

    private function userHasAnyActiveOpsRole(int $loginId): bool
    {
        $opsIds = HrmsOpsPortalGrant::opsRoleIds();
        if ($opsIds === []) {
            return false;
        }

        return DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('systemId', Hrms::systemId())
            ->whereIn('roleId', $opsIds)
            ->where('isActive', 1)
            ->where(function ($q): void {
                $q->whereNull('expiresAt')->orWhere('expiresAt', '>', now());
            })
            ->exists();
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
