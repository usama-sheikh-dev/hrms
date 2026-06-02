<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time realignment for HRMS RBAC primary keys (sys_roles / sys_permissions) and org titles.
 *
 * - HRMS core roles: HRMS_ADMIN → roleId 15, HRMS_HR → 16, HRMS_EMPLOYEE → 8 (was 408/409/410 in legacy data).
 * - Org titles in the same {@see config('hrms.system_id')} system: 801–806.
 * - HRMS permissions for that system: sequential permissionId starting at 8001 (display order).
 */
final class HrmsRbacIdMigrationSeeder extends Seeder
{
    private const HRMS_ROLE_MOVES = [
        ['roleCode' => 'HRMS_ADMIN', 'legacyFrom' => 408, 'to' => 15],
        ['roleCode' => 'HRMS_HR', 'legacyFrom' => 409, 'to' => 16],
        ['roleCode' => 'HRMS_EMPLOYEE', 'legacyFrom' => 410, 'to' => 8],
    ];

    /** Same order as {@see HrmsPermissionsSeeder} displayOrder 1–14. */
    private const HRMS_PERMISSION_CODES_ORDERED = [
        'HRMS_DASHBOARD',
        'HRMS_DEPARTMENTS',
        'HRMS_DESIGNATIONS',
        'HRMS_EMPLOYEES',
        'HRMS_EMPLOYEE_DOCUMENTS',
        'HRMS_ATTENDANCE',
        'HRMS_LEAVE',
        'HRMS_LEAVE_APPROVE',
        'HRMS_PAYROLL',
        'HRMS_PAYROLL_EXECUTE',
        'HRMS_RECRUITMENT',
        'HRMS_REPORTS',
        'HRMS_SELF_PROFILE',
        'HRMS_SELF_PAYSLIP',
    ];

    /** Fixed org roles (same HRMS systemId). */
    private const ORG_ROLES = [
        801 => ['roleCode' => 'ORG_CHAIRMAN', 'roleName' => 'Chairman', 'displayOrder' => 20],
        802 => ['roleCode' => 'ORG_EXECUTIVE_DIRECTOR', 'roleName' => 'Executive Director', 'displayOrder' => 21],
        803 => ['roleCode' => 'ORG_DIRECTOR_GENERAL', 'roleName' => 'Director General', 'displayOrder' => 22],
        804 => ['roleCode' => 'ORG_DIRECTOR', 'roleName' => 'Director', 'displayOrder' => 23],
        805 => ['roleCode' => 'ORG_DEPUTY_DIRECTOR', 'roleName' => 'Deputy Director', 'displayOrder' => 24],
        806 => ['roleCode' => 'ORG_ASSISTANT_DIRECTOR', 'roleName' => 'Assistant Director', 'displayOrder' => 25],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('sys_roles') || ! Schema::hasTable('sys_permissions')) {
            if ($this->command) {
                $this->command->warn('HrmsRbacIdMigrationSeeder: sys_roles / sys_permissions missing — skipped.');
            }

            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $driver = Schema::getConnection()->getDriverName();

        DB::transaction(function () use ($systemId, $driver): void {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');
            }

            try {
                $this->seedOrgRoles($systemId);
                $this->migrateHrmsRoleIds($systemId);
                $this->migrateHrmsPermissionIds($systemId);
            } finally {
                if ($driver === 'mysql' || $driver === 'mariadb') {
                    DB::statement('SET FOREIGN_KEY_CHECKS=1');
                } elseif ($driver === 'sqlite') {
                    DB::statement('PRAGMA foreign_keys = ON');
                }
            }
        });

        if ($this->command) {
            $this->command->info('HrmsRbacIdMigrationSeeder: HRMS role/permission IDs and org roles (801–806) applied.');
        }
    }

    private function seedOrgRoles(int $systemId): void
    {
        $columns = collect(Schema::getColumnListing('sys_roles'));

        foreach (self::ORG_ROLES as $roleId => $meta) {
            $payload = [
                'roleId' => $roleId,
                'systemId' => $systemId,
                'roleName' => $meta['roleName'],
                'roleCode' => $meta['roleCode'],
                'description' => $meta['roleName'].' (organizational)',
                'parentRoleId' => null,
                'isSystemRole' => 1,
                'displayOrder' => $meta['displayOrder'],
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ];

            $filtered = collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all();

            DB::table('sys_roles')->updateOrInsert(
                ['roleId' => $roleId],
                $filtered
            );
        }
    }

    private function migrateHrmsRoleIds(int $systemId): void
    {
        foreach (self::HRMS_ROLE_MOVES as $spec) {
            $from = $this->resolveHrmsRoleId($systemId, (string) $spec['roleCode'], (int) $spec['legacyFrom']);
            $to = (int) $spec['to'];
            if ($from === null || $from === $to) {
                continue;
            }
            $this->moveRolePrimaryKey($from, $to);
        }
    }

    private function resolveHrmsRoleId(int $systemId, string $roleCode, int $legacyFrom): ?int
    {
        $byCode = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        if ($byCode !== null) {
            return (int) $byCode;
        }

        $legacy = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleId', $legacyFrom)
            ->value('roleId');

        return $legacy !== null ? (int) $legacy : null;
    }

    private function moveRolePrimaryKey(int $from, int $to): void
    {
        $occupant = DB::table('sys_roles')->where('roleId', $to)->first();
        if ($occupant !== null) {
            $temp = $this->allocateTempRoleId();
            if ((int) $occupant->roleId !== $from) {
                $this->moveRolePrimaryKey((int) $occupant->roleId, $temp);
            }
        }

        DB::table('sys_user_roles')->where('roleId', $from)->update(['roleId' => $to]);

        if (Schema::hasTable('sys_role_permissions')) {
            DB::table('sys_role_permissions')->where('roleId', $from)->update(['roleId' => $to]);
        }

        DB::table('sys_roles')->where('parentRoleId', $from)->update(['parentRoleId' => $to]);

        DB::table('sys_roles')->where('roleId', $from)->update(['roleId' => $to]);
    }

    private function allocateTempRoleId(): int
    {
        static $n = 0;
        $n++;
        $base = (int) DB::table('sys_roles')->max('roleId');

        return max($base, 9_900_000) + $n;
    }

    private function migrateHrmsPermissionIds(int $systemId): void
    {
        $orderedIds = [];
        foreach (self::HRMS_PERMISSION_CODES_ORDERED as $code) {
            $id = DB::table('sys_permissions')
                ->where('systemId', $systemId)
                ->where('permissionCode', $code)
                ->value('permissionId');
            if ($id === null) {
                if ($this->command) {
                    $this->command->warn("HrmsRbacIdMigrationSeeder: permission {$code} missing for system {$systemId} — run HrmsPermissionsSeeder first.");
                }

                return;
            }
            $orderedIds[] = (int) $id;
        }

        $targetStart = 8001;
        $alreadyAligned = true;
        foreach ($orderedIds as $i => $current) {
            if ($current !== $targetStart + $i) {
                $alreadyAligned = false;
                break;
            }
        }
        if ($alreadyAligned) {
            return;
        }

        $tempBase = max(9_800_000, (int) DB::table('sys_permissions')->max('permissionId') + 1_000);
        foreach ($orderedIds as $i => $oldId) {
            $temp = $tempBase + $i + 1;
            $this->retargetPermissionForeignKeys($oldId, $temp);
            DB::table('sys_permissions')->where('permissionId', $oldId)->update(['permissionId' => $temp]);
        }

        foreach (self::HRMS_PERMISSION_CODES_ORDERED as $i => $_code) {
            $temp = $tempBase + $i + 1;
            $final = $targetStart + $i;
            $this->retargetPermissionForeignKeys($temp, $final);
            DB::table('sys_permissions')->where('permissionId', $temp)->update(['permissionId' => $final]);
        }
    }

    private function retargetPermissionForeignKeys(int $from, int $to): void
    {
        if (Schema::hasTable('sys_role_permissions')) {
            DB::table('sys_role_permissions')->where('permissionId', $from)->update(['permissionId' => $to]);
        }
        if (Schema::hasTable('sys_user_permissions')) {
            DB::table('sys_user_permissions')->where('permissionId', $from)->update(['permissionId' => $to]);
        }
        DB::table('sys_permissions')->where('parentPermissionId', $from)->update(['parentPermissionId' => $to]);
    }
}
