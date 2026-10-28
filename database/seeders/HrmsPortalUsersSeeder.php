<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Upsert HRMS portal logins (systemId 8) and attach sys_user_roles.
 *
 * Two HRMS_ADMIN accounts:
 * 1) hafizmanas3838@gmail.com — login row is never modified; role only if missing
 * 2) hrms_admin (legacy executive.director) — credentials updated in place (or created)
 *
 * Director / AD-I / AD-II — update the existing role login, or create if absent.
 *
 * Does NOT create HRMS_EMPLOYEE / ESS demo logins. Removes previously seeded
 * demo employee accounts (hrms_employee / employee@hrms.com) on each run.
 */
class HrmsPortalUsersSeeder extends Seeder
{
    private const PASSWORD = '11223344';

    /** Shared platform admin — credentials must never be rewritten by this seeder. */
    private const PROTECTED_ADMIN_EMAIL = 'ali.ahmed@gmail.com';

    /**
     * Demo ESS logins previously created by this seeder — removed on run (not recreated).
     *
     * @var list<string>
     */
    private const REMOVED_DEMO_EMPLOYEE_USERNAMES = ['hrms_employee'];

    /**
     * @var list<string>
     */
    private const REMOVED_DEMO_EMPLOYEE_EMAILS = ['employee@hrms.com'];

    /**
     * Canonical portal logins (credentials updated / created).
     * HRMS_ADMIN here is the second admin (alongside the protected email account).
     * No HRMS_EMPLOYEE login — staff get logins when real employees are created.
     *
     * @var array<string, array{name: string, email: string, username: string, legacyUsernames: list<string>}>
     */
    private const PORTAL_USERS = [
        'HRMS_ADMIN' => [
            'name' => 'HRMS Admin',
            'email' => 'admin@hrms.com',
            'username' => 'hrms_admin',
            'legacyUsernames' => ['hrms_admin', 'executive.director'],
        ],
        'HRMS_DIRECTOR' => [
            'name' => 'HRMS Director',
            'email' => 'director@hrms.com',
            'username' => 'hrms_director',
            'legacyUsernames' => ['hrms_director', 'director.general'],
        ],
        'HRMS_AD_I' => [
            'name' => 'HRMS AD-I',
            'email' => 'ad1@hrms.com',
            'username' => 'hrms_ad1',
            'legacyUsernames' => ['hrms_ad1', 'AD1', 'aao.accounts'],
        ],
        'HRMS_AD_II' => [
            'name' => 'HRMS AD-II',
            'email' => 'ad2@hrms.com',
            'username' => 'hrms_ad2',
            'legacyUsernames' => ['hrms_ad2', 'AD2', 'aao.finance'],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('login')
            || ! Schema::hasTable('sys_roles')
            || ! Schema::hasTable('sys_user_roles')) {
            $this->command?->warn('HrmsPortalUsersSeeder skipped: login/sys_roles/sys_user_roles missing.');

            return;
        }

        $systemId = (int) config('hrms.system_id', 8);

        DB::transaction(function () use ($systemId): void {
            // 0) Drop legacy seeded ESS demo logins (never recreate)
            $this->removeSeededDemoEmployeeLogins($systemId);

            // 1) Protected admin — role only; never rewrite login credentials
            $this->ensureProtectedAdminRole($systemId);

            // 2) Canonical portal users (Admin / Director / AD-I / AD-II only)
            foreach (self::PORTAL_USERS as $roleCode => $creds) {
                $this->upsertPortalLogin($systemId, $roleCode, $creds);
            }
        });

        $this->command?->info('HRMS portal users ready (2× HRMS_ADMIN + Director / AD-I / AD-II; no Employee login).');
    }

    private function ensureProtectedAdminRole(int $systemId): void
    {
        $login = DB::table('login')
            ->whereRaw('LOWER(email) = ?', [strtolower(self::PROTECTED_ADMIN_EMAIL)])
            ->first();

        if (! $login) {
            $this->command?->warn(
                'Protected admin '.self::PROTECTED_ADMIN_EMAIL.' not found in login — skipped HRMS_ADMIN assign.'
            );

            return;
        }

        $loginId = (int) $login->loginId;
        $this->assignRole($loginId, 'HRMS_ADMIN', $systemId);
        $this->ensurePortalGrant($loginId, 'HRMS_ADMIN');

        $this->command?->info(
            'HRMS_ADMIN ensured for '.self::PROTECTED_ADMIN_EMAIL." (loginId={$loginId}) — login unchanged."
        );
    }

    /**
     * Remove demo ESS accounts created by older versions of this seeder.
     * Does not touch unrelated platform logins (e.g. generic username "employee").
     */
    private function removeSeededDemoEmployeeLogins(int $systemId): void
    {
        $loginIds = DB::table('login')
            ->where(function ($q): void {
                $q->whereIn('username', self::REMOVED_DEMO_EMPLOYEE_USERNAMES);
                foreach (self::REMOVED_DEMO_EMPLOYEE_EMAILS as $email) {
                    $q->orWhereRaw('LOWER(email) = ?', [strtolower($email)]);
                }
            })
            ->whereRaw('LOWER(COALESCE(email, "")) != ?', [strtolower(self::PROTECTED_ADMIN_EMAIL)])
            ->pluck('loginId')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($loginIds === []) {
            return;
        }

        $employeeRoleId = $this->roleId('HRMS_EMPLOYEE', $systemId);

        foreach ($loginIds as $loginId) {
            if ($this->isProtectedAdminLogin($loginId)) {
                continue;
            }

            // Only remove if this login is (or was) the seeded ESS demo — not a shared admin/AD account.
            $isDemoUsername = DB::table('login')
                ->where('loginId', $loginId)
                ->whereIn('username', self::REMOVED_DEMO_EMPLOYEE_USERNAMES)
                ->exists();
            $isDemoEmail = DB::table('login')
                ->where('loginId', $loginId)
                ->where(function ($q): void {
                    foreach (self::REMOVED_DEMO_EMPLOYEE_EMAILS as $email) {
                        $q->orWhereRaw('LOWER(email) = ?', [strtolower($email)]);
                    }
                })
                ->exists();

            if (! $isDemoUsername && ! $isDemoEmail) {
                continue;
            }

            if (Schema::hasTable('hrms_employees')) {
                DB::table('hrms_employees')->where('uid', $loginId)->update([
                    'uid' => null,
                    'updatedAt' => now(),
                ]);
            }

            if ($employeeRoleId !== null) {
                DB::table('sys_user_roles')
                    ->where('uid', $loginId)
                    ->where('systemId', $systemId)
                    ->where('roleId', $employeeRoleId)
                    ->delete();
            }

            DB::table('sys_user_roles')->where('uid', $loginId)->where('systemId', $systemId)->delete();
            DB::table('login')->where('loginId', $loginId)->delete();

            $this->command?->info("Removed seeded demo employee login loginId={$loginId}.");
        }
    }

    /**
     * @param  array{name: string, email: string, username: string, legacyUsernames: list<string>}  $creds
     */
    private function upsertPortalLogin(int $systemId, string $roleCode, array $creds): void
    {
        if ($this->roleId($roleCode, $systemId) === null) {
            $this->command?->warn("Role {$roleCode} missing — run HrmsRolesSeeder first.");

            return;
        }

        $loginId = $this->resolveLoginId($systemId, $roleCode, $creds);

        // Never rewrite the protected admin account if it was resolved somehow
        if ($loginId !== null && $this->isProtectedAdminLogin($loginId)) {
            $this->assignRole($loginId, $roleCode, $systemId);
            $this->ensurePortalGrant($loginId, $roleCode);
            $this->command?->warn(
                "Skipped credential update for protected ".self::PROTECTED_ADMIN_EMAIL."; role {$roleCode} ensured."
            );

            return;
        }

        $columns = collect(Schema::getColumnListing('login'));
        $payload = collect([
            'Name' => $creds['name'],
            'email' => $creds['email'],
            'username' => $creds['username'],
            'password' => Hash::make(self::PASSWORD),
            'systemId' => $systemId,
            'status' => 1,
            'emailVerifiedAt' => now(),
            'updatedAt' => now(),
        ])->filter(static fn ($value, $key): bool => $columns->contains($key))->all();

        // Avoid username collision with a different row
        if ($loginId !== null && isset($payload['username'])) {
            $payload = $this->safeUsernamePayload($loginId, $payload);
        }

        // Avoid email collision with the protected admin (or any other login)
        if ($loginId !== null && isset($payload['email'])) {
            $payload = $this->safeEmailPayload($loginId, $payload);
        }

        if ($loginId !== null) {
            DB::table('login')->where('loginId', $loginId)->update($payload);
            $this->command?->info("Updated loginId={$loginId} → {$creds['username']} ({$roleCode})");
        } else {
            if ($columns->contains('createdAt')) {
                $payload['createdAt'] = now();
            }

            // Final collision guards before insert
            if (isset($payload['username']) && $this->usernameTaken($payload['username'], null)) {
                $this->command?->error("Cannot create {$roleCode}: username {$payload['username']} already taken.");

                return;
            }
            if (isset($payload['email']) && $this->emailTaken($payload['email'], null)) {
                $this->command?->error("Cannot create {$roleCode}: email {$payload['email']} already taken.");

                return;
            }

            $loginId = (int) DB::table('login')->insertGetId($payload, 'loginId');
            $this->command?->info("Created loginId={$loginId} → {$creds['username']} ({$roleCode})");
        }

        $this->assignRole($loginId, $roleCode, $systemId);
        $this->ensurePortalGrant($loginId, $roleCode);
        $this->syncLinkedEmployee($loginId, $creds['name'], $creds['email']);
    }

    private function ensurePortalGrant(int $loginId, string $roleCode): void
    {
        if (! \App\Support\HrmsOpsPortalGrant::tableReady()) {
            return;
        }

        app(\App\Services\Hrms\HrmsOpsPortalAccessService::class)->ensureGrant(
            $loginId,
            $roleCode,
            'Seeded OPS portal login',
        );
    }

    /**
     * Prefer canonical/legacy username match, then an existing active role holder
     * (excluding the protected admin so two HRMS_ADMIN accounts can coexist).
     *
     * @param  array{name: string, email: string, username: string, legacyUsernames: list<string>}  $creds
     */
    private function resolveLoginId(int $systemId, string $roleCode, array $creds): ?int
    {
        $candidates = array_values(array_unique(array_filter([
            $creds['username'],
            ...$creds['legacyUsernames'],
        ])));

        if ($candidates !== []) {
            $fieldList = implode(',', array_map(
                static fn (string $u): string => "'".str_replace("'", "''", $u)."'",
                $candidates
            ));

            $byUsername = DB::table('login')
                ->whereIn('username', $candidates)
                ->whereRaw('LOWER(COALESCE(email, "")) != ?', [strtolower(self::PROTECTED_ADMIN_EMAIL)])
                ->orderByRaw("FIELD(username, {$fieldList})")
                ->value('loginId');

            if ($byUsername) {
                return (int) $byUsername;
            }
        }

        $roleId = $this->roleId($roleCode, $systemId);
        if ($roleId === null) {
            return null;
        }

        $protectedId = $this->protectedAdminLoginId();

        $query = DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->where('roleId', $roleId)
            ->where('isActive', 1)
            ->orderBy('userRoleId');

        if ($protectedId !== null) {
            $query->where('uid', '!=', $protectedId);
        }

        $byRole = $query->value('uid');

        return $byRole ? (int) $byRole : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function safeUsernamePayload(int $loginId, array $payload): array
    {
        $username = (string) ($payload['username'] ?? '');
        if ($username === '' || ! $this->usernameTaken($username, $loginId)) {
            return $payload;
        }

        $this->command?->warn(
            "Username {$username} already on another login — keeping existing username on loginId={$loginId}."
        );
        unset($payload['username']);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function safeEmailPayload(int $loginId, array $payload): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '' || ! $this->emailTaken($email, $loginId)) {
            return $payload;
        }

        $this->command?->warn(
            "Email {$email} already on another login — keeping existing email on loginId={$loginId}."
        );
        unset($payload['email']);

        return $payload;
    }

    private function usernameTaken(string $username, ?int $exceptLoginId): bool
    {
        $q = DB::table('login')->where('username', $username);
        if ($exceptLoginId !== null) {
            $q->where('loginId', '!=', $exceptLoginId);
        }

        return $q->exists();
    }

    private function emailTaken(string $email, ?int $exceptLoginId): bool
    {
        $q = DB::table('login')->whereRaw('LOWER(email) = ?', [strtolower($email)]);
        if ($exceptLoginId !== null) {
            $q->where('loginId', '!=', $exceptLoginId);
        }

        return $q->exists();
    }

    private function isProtectedAdminLogin(int $loginId): bool
    {
        $protectedId = $this->protectedAdminLoginId();

        return $protectedId !== null && $protectedId === $loginId;
    }

    private function protectedAdminLoginId(): ?int
    {
        $id = DB::table('login')
            ->whereRaw('LOWER(email) = ?', [strtolower(self::PROTECTED_ADMIN_EMAIL)])
            ->value('loginId');

        return $id ? (int) $id : null;
    }

    private function assignRole(int $loginId, string $roleCode, int $systemId): void
    {
        $roleId = $this->roleId($roleCode, $systemId);
        if ($roleId === null || $loginId < 1) {
            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $keys = [
            'uid' => $loginId,
            'roleId' => $roleId,
            'systemId' => $systemId,
            'scopeType' => 'global',
        ];

        $existingId = DB::table('sys_user_roles')
            ->where('uid', $loginId)
            ->where('roleId', $roleId)
            ->where('systemId', $systemId)
            ->where('scopeType', 'global')
            ->value('userRoleId');

        $values = collect([
            'scopeId' => null,
            'assignedBy' => $loginId,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'Seeded HRMS portal login',
            'updatedAt' => now(),
        ])->filter(static fn ($value, $key): bool => $columns->contains($key))->all();

        if ($existingId) {
            DB::table('sys_user_roles')->where('userRoleId', $existingId)->update($values);

            return;
        }

        if ($columns->contains('createdAt')) {
            $values['createdAt'] = now();
        }

        DB::table('sys_user_roles')->insert(array_merge($keys, $values));
    }

    private function roleId(string $roleCode, int $systemId): ?int
    {
        $id = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        return $id ? (int) $id : null;
    }

    private function syncLinkedEmployee(int $loginId, string $name, string $email): void
    {
        if (! Schema::hasTable('hrms_employees') || $loginId < 1) {
            return;
        }

        $columns = collect(Schema::getColumnListing('hrms_employees'));
        $update = collect([
            'email' => $email,
            'fullName' => $name,
            'updatedAt' => now(),
        ])->filter(static fn ($value, $key): bool => $columns->contains($key))->all();

        if ($update === []) {
            return;
        }

        DB::table('hrms_employees')->where('uid', $loginId)->update($update);
    }
}
