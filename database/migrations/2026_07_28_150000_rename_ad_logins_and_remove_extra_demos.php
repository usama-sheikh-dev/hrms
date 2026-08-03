<?php

declare(strict_types=1);

/**
 * HRMS portal logins (systemId 8): keep only 4 accounts.
 * Rename aao.accounts → AD1, aao.finance → AD2.
 * Remove obsolete hierarchy demos (director / deputy.director / assistant.director).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const OBSOLETE_USERNAMES = [
        'director',
        'deputy.director',
        'assistant.director',
        'aao.accounts',
        'aao.finance',
        'hrms_adi',
        'hrms_hr',
    ];

    /** @var array<string, string> old username => new username */
    private const RENAME = [
        'aao.accounts' => 'AD1',
        'aao.finance' => 'AD2',
    ];

    /** @var array<string, string> roleCode => username */
    private const CANONICAL = [
        'HRMS_ADMIN' => 'executive.director',
        'HRMS_DIRECTOR' => 'director.general',
        'HRMS_AD_I' => 'AD1',
        'HRMS_AD_II' => 'AD2',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('login')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);

        foreach (self::RENAME as $from => $to) {
            $this->renameLogin($from, $to, $systemId);
        }

        $this->deleteObsoleteLogins($systemId);
        $this->alignPortalUserRoles($systemId);
        $this->refreshCanonicalDisplayNames($systemId);
    }

    public function down(): void
    {
        // Non-reversible.
    }

    private function renameLogin(string $from, string $to, int $systemId): void
    {
        $row = DB::table('login')
            ->where('username', $from)
            ->where('systemId', $systemId)
            ->first();

        if (! $row) {
            // Already renamed, or created as AD1/AD2.
            return;
        }

        $targetExists = DB::table('login')->where('username', $to)->exists();
        if ($targetExists) {
            // Prefer existing AD1/AD2; drop the legacy username row after moving roles.
            $this->deleteLoginCascade((int) $row->loginId);

            return;
        }

        $name = $to === 'AD1' ? 'AD-I' : ($to === 'AD2' ? 'AD-II' : (string) $row->Name);
        $email = strtolower($to).'@hrms.demo';

        DB::table('login')->where('loginId', $row->loginId)->update([
            'username' => $to,
            'email' => $email,
            'Name' => $name,
            'updatedAt' => now(),
        ]);

        if (Schema::hasTable('hrms_employees')) {
            $employeeUpdate = [
                'email' => $email,
                'updatedAt' => now(),
            ];
            if ($to === 'AD1') {
                $employeeUpdate['employeeCode'] = 'DEMO-AD1';
                if (Schema::hasColumn('hrms_employees', 'fullName')) {
                    $employeeUpdate['fullName'] = 'Hassan Ali';
                }
                if (Schema::hasColumn('hrms_employees', 'firstName')) {
                    $employeeUpdate['firstName'] = 'Hassan';
                }
                if (Schema::hasColumn('hrms_employees', 'lastName')) {
                    $employeeUpdate['lastName'] = 'Ali';
                }
            } elseif ($to === 'AD2') {
                $employeeUpdate['employeeCode'] = 'DEMO-AD2';
                if (Schema::hasColumn('hrms_employees', 'fullName')) {
                    $employeeUpdate['fullName'] = 'Usman Raza';
                }
                if (Schema::hasColumn('hrms_employees', 'firstName')) {
                    $employeeUpdate['firstName'] = 'Usman';
                }
                if (Schema::hasColumn('hrms_employees', 'lastName')) {
                    $employeeUpdate['lastName'] = 'Raza';
                }
            }
            $loginFk = Schema::hasColumn('hrms_employees', 'uid')
                ? 'uid'
                : (Schema::hasColumn('hrms_employees', 'userId') ? 'userId' : null);

            if ($loginFk) {
                DB::table('hrms_employees')
                    ->where($loginFk, $row->loginId)
                    ->update($employeeUpdate);
            }
        }
    }

    private function deleteObsoleteLogins(int $systemId): void
    {
        // After rename, aao.* should already be gone; still wipe leftover hierarchy demos.
        $usernames = array_values(array_diff(self::OBSOLETE_USERNAMES, array_keys(self::RENAME)));
        // Also delete any leftover aao.* if rename failed somehow.
        $usernames = array_merge($usernames, ['aao.accounts', 'aao.finance']);

        $ids = DB::table('login')
            ->where('systemId', $systemId)
            ->whereIn('username', array_unique($usernames))
            ->pluck('loginId')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($ids as $loginId) {
            $this->deleteLoginCascade($loginId);
        }
    }

    private function deleteLoginCascade(int $loginId): void
    {
        if ($loginId < 1) {
            return;
        }

        if (Schema::hasTable('sys_user_roles')) {
            DB::table('sys_user_roles')->where('uid', $loginId)->delete();
        }

        if (Schema::hasTable('hrms_employees')) {
            $loginFk = Schema::hasColumn('hrms_employees', 'uid')
                ? 'uid'
                : (Schema::hasColumn('hrms_employees', 'userId') ? 'userId' : null);

            if ($loginFk) {
                $employeeIds = DB::table('hrms_employees')->where($loginFk, $loginId)->pluck('id');
                foreach ($employeeIds as $employeeId) {
                    $this->deleteEmployeeCascade((int) $employeeId);
                }
            }
        }

        DB::table('login')->where('loginId', $loginId)->delete();
    }

    private function deleteEmployeeCascade(int $employeeId): void
    {
        // Clear manager refs pointing at this employee.
        if (Schema::hasColumn('hrms_employees', 'managerId')) {
            DB::table('hrms_employees')->where('managerId', $employeeId)->update([
                'managerId' => null,
                'updatedAt' => now(),
            ]);
        }

        foreach ([
            'hrms_employee_postings',
            'hrms_leave_requests',
            'hrms_leave_balances',
            'hrms_attendance_records',
            'hrms_employee_documents',
        ] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'employeeId')) {
                DB::table($table)->where('employeeId', $employeeId)->delete();
            }
        }

        DB::table('hrms_employees')->where('id', $employeeId)->delete();
    }

    private function alignPortalUserRoles(int $systemId): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $keepUserRoleIds = [];

        foreach (self::CANONICAL as $roleCode => $username) {
            $roleId = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $roleCode)
                ->value('roleId');
            $uid = DB::table('login')
                ->where('systemId', $systemId)
                ->where('username', $username)
                ->value('loginId');

            if (! $roleId || ! $uid) {
                continue;
            }

            $existingId = DB::table('sys_user_roles')
                ->where('systemId', $systemId)
                ->where('roleId', $roleId)
                ->where('uid', $uid)
                ->value('userRoleId');

            if ($existingId) {
                $keepUserRoleIds[] = (int) $existingId;
                if (Schema::hasColumn('sys_user_roles', 'isActive')) {
                    DB::table('sys_user_roles')->where('userRoleId', $existingId)->update([
                        'isActive' => 1,
                        'updatedAt' => now(),
                    ]);
                }

                continue;
            }

            $payload = [
                'uid' => (int) $uid,
                'roleId' => (int) $roleId,
                'systemId' => $systemId,
                'scopeId' => null,
                'scopeType' => 'global',
                'assignedBy' => (int) $uid,
                'assignedAt' => now(),
                'expiresAt' => null,
                'isActive' => 1,
                'notes' => 'Canonical HRMS portal login',
                'createdAt' => now(),
                'updatedAt' => now(),
            ];
            $columns = collect(Schema::getColumnListing('sys_user_roles'));
            $keepUserRoleIds[] = (int) DB::table('sys_user_roles')->insertGetId(
                collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all()
            );
        }

        $portalRoleIds = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleCode', array_keys(self::CANONICAL))
            ->pluck('roleId')
            ->all();

        if ($portalRoleIds === []) {
            return;
        }

        $query = DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleId', $portalRoleIds);

        if ($keepUserRoleIds !== []) {
            $query->whereNotIn('userRoleId', $keepUserRoleIds);
        }

        $query->delete();
    }

    private function refreshCanonicalDisplayNames(int $systemId): void
    {
        $names = [
            'executive.director' => 'Executive Director',
            'director.general' => 'Director General',
            'AD1' => 'AD-I',
            'AD2' => 'AD-II',
        ];

        foreach ($names as $username => $displayName) {
            DB::table('login')
                ->where('systemId', $systemId)
                ->where('username', $username)
                ->update([
                    'Name' => $displayName,
                    'updatedAt' => now(),
                ]);
        }
    }
};
