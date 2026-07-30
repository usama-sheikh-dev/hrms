<?php

declare(strict_types=1);

/**
 * Align HRMS (systemId 8) portal role primary keys to 801+:
 *   801 HRMS_ADMIN
 *   802 HRMS_DIRECTOR
 *   803 HRMS_AD_I
 *   804 HRMS_AD_II
 *
 * Updates sys_user_roles / sys_role_permissions / parentRoleId references.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, int> */
    private const TARGETS = [
        'HRMS_ADMIN' => 801,
        'HRMS_DIRECTOR' => 802,
        'HRMS_AD_I' => 803,
        'HRMS_AD_II' => 804,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sys_roles')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $driver = Schema::getConnection()->getDriverName();

        DB::transaction(function () use ($systemId, $driver): void {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            }

            try {
                // Phase 1: park current portal roles on temp ids to free 801–804.
                $tempByCode = [];
                $tempBase = max(9_900_000, (int) DB::table('sys_roles')->max('roleId') + 1);

                foreach (array_keys(self::TARGETS) as $i => $roleCode) {
                    $from = DB::table('sys_roles')
                        ->where('systemId', $systemId)
                        ->where('roleCode', $roleCode)
                        ->value('roleId');

                    if ($from === null) {
                        continue;
                    }

                    $temp = $tempBase + $i;
                    $this->moveRolePrimaryKey((int) $from, $temp);
                    $tempByCode[$roleCode] = $temp;
                }

                // Phase 2: move any non-HRMS occupants off 801–804, then place portal roles.
                foreach (self::TARGETS as $roleCode => $to) {
                    $occupant = DB::table('sys_roles')->where('roleId', $to)->first();
                    if ($occupant !== null) {
                        $park = $tempBase + 100 + (int) $to;
                        $this->moveRolePrimaryKey((int) $occupant->roleId, $park);
                    }

                    if (! isset($tempByCode[$roleCode])) {
                        // Role missing — create with target id if seed data expected later.
                        continue;
                    }

                    $this->moveRolePrimaryKey($tempByCode[$roleCode], $to);
                }
            } finally {
                if ($driver === 'mysql' || $driver === 'mariadb') {
                    DB::statement('SET FOREIGN_KEY_CHECKS=1');
                }
            }
        });
    }

    public function down(): void
    {
        // Irreversible id realignment — no safe reverse without prior snapshot.
    }

    private function moveRolePrimaryKey(int $from, int $to): void
    {
        if ($from === $to) {
            return;
        }

        if (! DB::table('sys_roles')->where('roleId', $from)->exists()) {
            return;
        }

        if (DB::table('sys_roles')->where('roleId', $to)->exists()) {
            throw new RuntimeException("Cannot move roleId {$from} → {$to}: target occupied.");
        }

        DB::table('sys_user_roles')->where('roleId', $from)->update(['roleId' => $to]);

        if (Schema::hasTable('sys_role_permissions')) {
            DB::table('sys_role_permissions')->where('roleId', $from)->update(['roleId' => $to]);
        }

        DB::table('sys_roles')->where('parentRoleId', $from)->update(['parentRoleId' => $to]);
        DB::table('sys_roles')->where('roleId', $from)->update(['roleId' => $to]);
    }
};
