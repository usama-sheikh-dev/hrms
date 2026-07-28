<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time realignment for HRMS RBAC primary keys (sys_roles / sys_permissions).
 * Portal roles are owned by {@see HrmsRolesSeeder} / {@see HrmsPortalRbacCleanupSeeder} (no ORG_* roles).
 *
 * - Prefer stable ids: HRMS_ADMIN → 801, DIRECTOR → 802, AD_I → 803, AD_II → 804.
 * - HRMS permissions: sequential permissionId starting at 8001 (display order).
 */
final class HrmsRbacIdMigrationSeeder extends Seeder
{
    private const HRMS_ROLE_MOVES = [
        ['roleCode' => 'HRMS_ADMIN', 'legacyFrom' => 15, 'to' => 801],
        ['roleCode' => 'HRMS_DIRECTOR', 'legacyFrom' => 807, 'to' => 802],
        ['roleCode' => 'HRMS_AD_I', 'legacyFrom' => 16, 'to' => 803],
        ['roleCode' => 'HRMS_AD_II', 'legacyFrom' => 8, 'to' => 804],
    ];

    /** Same order as {@see HrmsPermissionsSeeder} displayOrder subset used historically. */
    private const HRMS_PERMISSION_CODES_ORDERED = [
        'HRMS_DASHBOARD',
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
            $this->command->info('HrmsRbacIdMigrationSeeder: HRMS role IDs (801+) and permission IDs aligned.');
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
