<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use Database\Seeders\HrmsRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Creates login + sys_user_roles when an HRMS employee is created from the employee form, and links hrms_employees.uid.
 *
 * Create-Employee always gets HRMS_EMPLOYEE (self-service). Admin / Director / AD-I / AD-II portal
 * accounts are provisioned separately by system owners — never via this form flow.
 */
final class HrmsEmployeeLoginProvisioner
{
    public const FORM_PORTAL_ROLE = 'HRMS_EMPLOYEE';

    /** Initial password for logins created from the Create Employee form. */
    public const FORM_INITIAL_PASSWORD = '11223344';

    /** @var array{username: string, password: string, loginId: int, roleCode: string}|null */
    private static ?array $lastProvisionedCredentials = null;

    /**
     * @return array{username: string, password: string, loginId: int, roleCode: string}|null
     */
    public static function pullLastCredentials(): ?array
    {
        $credentials = self::$lastProvisionedCredentials;
        self::$lastProvisionedCredentials = null;

        return $credentials;
    }

    /**
     * Provision login + Employee portal role when the employee has no linked uid yet.
     *
     * @return array{username: string, password: string, loginId: int, roleCode: string}|null
     */
    public function provisionIfNeeded(HrmsEmployee $employee): ?array
    {
        $employee->refresh();

        if (filled($employee->uid)) {
            return null;
        }

        if (! Schema::hasTable('login')) {
            Log::warning('hrms.employee.login_provision.skipped_no_login_table', [
                'employeeId' => $employee->getKey(),
            ]);

            return null;
        }

        try {
            return DB::transaction(function () use ($employee): array {
                $password = self::FORM_INITIAL_PASSWORD;
                $username = self::uniqueUsername($employee);
                $systemId = (int) config('hrms.system_id', 8);
                $roleCode = self::resolvePortalRoleCode($employee);

                $loginId = $this->createLogin($employee, $username, $password, $systemId);
                $this->assignPortalRole($loginId, $roleCode, $systemId);

                $employee->uid = $loginId;
                $employee->saveQuietly();

                $credentials = [
                    'username' => $username,
                    'password' => $password,
                    'loginId' => $loginId,
                    'roleCode' => $roleCode,
                ];

                self::$lastProvisionedCredentials = $credentials;

                Log::info('hrms.employee.login_provision.created', [
                    'employeeId' => $employee->getKey(),
                    'loginId' => $loginId,
                    'username' => $username,
                    'roleCode' => $roleCode,
                ]);

                return $credentials;
            });
        } catch (\Throwable $e) {
            Log::error('hrms.employee.login_provision.failed', [
                'employeeId' => $employee->getKey(),
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Portal role for Create Employee form logins — always Employee self-service.
     * Ops portals (Admin / Director / AD-I / AD-II) are assigned by system owners only.
     */
    public static function resolvePortalRoleCode(HrmsEmployee $employee): string
    {
        return self::FORM_PORTAL_ROLE;
    }

    private function createLogin(
        HrmsEmployee $employee,
        string $username,
        string $password,
        int $systemId,
    ): int {
        $columns = collect(Schema::getColumnListing('login'));
        $email = filled($employee->email)
            ? strtolower(trim((string) $employee->email))
            : strtolower($username).'@hrms.local';
        $displayName = trim((string) ($employee->full_name ?: $username));

        $payload = [
            'Name' => $displayName !== '' ? $displayName : $username,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make($password),
            'systemId' => $systemId,
            'status' => 1,
            'isDeleted' => 0,
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        if ($columns->contains('emailVerifiedAt')) {
            $payload['emailVerifiedAt'] = now();
        }
        if ($columns->contains('super')) {
            $payload['super'] = 0;
        }

        $filtered = collect($payload)
            ->filter(static fn ($value, $key): bool => $columns->contains($key))
            ->all();

        return (int) DB::table('login')->insertGetId($filtered, 'loginId');
    }

    private function assignPortalRole(int $loginId, string $roleCode, int $systemId): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $roleId = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        if (! $roleId) {
            Log::warning('hrms.employee.login_provision.role_missing', [
                'loginId' => $loginId,
                'roleCode' => $roleCode,
                'systemId' => $systemId,
            ]);

            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $portalRoleCodes = HrmsRolesSeeder::portalRoleCodes();

        if (in_array($roleCode, $portalRoleCodes, true) && $columns->contains('isActive')) {
            $otherPortalRoleIds = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->whereIn('roleCode', array_values(array_diff($portalRoleCodes, [$roleCode])))
                ->pluck('roleId');

            if ($otherPortalRoleIds->isNotEmpty()) {
                $deactivate = ['isActive' => 0];
                if ($columns->contains('updatedAt')) {
                    $deactivate['updatedAt'] = now();
                }
                DB::table('sys_user_roles')
                    ->where('uid', $loginId)
                    ->where('systemId', $systemId)
                    ->whereIn('roleId', $otherPortalRoleIds)
                    ->update($deactivate);
            }
        }

        $assignedBy = Auth::id() ?: $loginId;

        $payload = [
            'uid' => $loginId,
            'roleId' => (int) $roleId,
            'systemId' => $systemId,
            'scopeId' => null,
            'scopeType' => 'global',
            'assignedBy' => $assignedBy,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'Auto-provisioned Employee role on create-employee form',
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        DB::table('sys_user_roles')->updateOrInsert(
            [
                'uid' => $loginId,
                'roleId' => (int) $roleId,
                'systemId' => $systemId,
                'scopeType' => 'global',
            ],
            collect($payload)->filter(static fn ($value, $key): bool => $columns->contains($key))->all(),
        );
    }

    private static function uniqueUsername(HrmsEmployee $employee): string
    {
        $base = '';
        if (filled($employee->email) && str_contains((string) $employee->email, '@')) {
            $base = Str::before(strtolower(trim((string) $employee->email)), '@');
        }
        if ($base === '' && filled($employee->employeeCode)) {
            $base = strtolower(preg_replace('/[^a-zA-Z0-9._-]+/', '.', (string) $employee->employeeCode) ?? '');
        }
        if ($base === '' && filled($employee->full_name)) {
            $base = Str::slug((string) $employee->full_name, '.');
        }
        if ($base === '') {
            $base = 'emp'.$employee->getKey();
        }

        $base = strtolower(preg_replace('/[^a-z0-9._-]+/', '', $base) ?? 'emp');
        $base = trim($base, '._-') ?: 'emp';
        $base = Str::limit($base, 40, '');

        $candidate = $base;
        $i = 0;
        while (DB::table('login')->where('username', $candidate)->exists()) {
            $i++;
            $suffix = (string) ($employee->getKey() ?: $i);
            $candidate = Str::limit($base, 40 - strlen($suffix) - 1, '').'.'.$suffix;
            if ($i > 50) {
                $candidate = 'emp.'.Str::lower(Str::random(8));
                break;
            }
        }

        return $candidate;
    }
}
