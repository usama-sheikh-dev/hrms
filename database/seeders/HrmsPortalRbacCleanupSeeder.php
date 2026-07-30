<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enforce finalized HRMS Portal Access roles for systemId 8:
 * HRMS_ADMIN, HRMS_DIRECTOR, HRMS_AD_I, HRMS_AD_II — remove all other roles for that system.
 */
final class HrmsPortalRbacCleanupSeeder extends Seeder
{
    /** @var array<string, string> */
    private const LEGACY_ROLE_CODE_MAP = [
        'HRMS_HR' => 'HRMS_AD_I',
        'HRMS_EMPLOYEE' => 'HRMS_AD_II',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('sys_roles')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $keepCodes = HrmsRolesSeeder::portalRoleCodes();

        DB::transaction(function () use ($systemId, $keepCodes): void {
            $this->renameLegacyPortalRoles($systemId);
            $this->call(HrmsRolesSeeder::class);
            $this->call(HrmsRolePermissionsSeeder::class);
            $this->reassignOrphanUserRoles($systemId, $keepCodes);
            $this->deleteNonPortalRoles($systemId, $keepCodes);
        });

        if ($this->command) {
            $roles = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->orderBy('displayOrder')
                ->get(['roleId', 'roleCode', 'roleName']);
            $this->command->info('HRMS portal roles for systemId '.$systemId.':');
            foreach ($roles as $role) {
                $this->command->line("  • {$role->roleCode} ({$role->roleName}) [id={$role->roleId}]");
            }
        }
    }

    private function renameLegacyPortalRoles(int $systemId): void
    {
        foreach (self::LEGACY_ROLE_CODE_MAP as $from => $to) {
            $existsTarget = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $to)
                ->exists();

            if ($existsTarget) {
                continue;
            }

            DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $from)
                ->update([
                    'roleCode' => $to,
                    'updatedAt' => now(),
                ]);
        }
    }

    /**
     * @param  list<string>  $keepCodes
     */
    private function reassignOrphanUserRoles(int $systemId, array $keepCodes): void
    {
        if (! Schema::hasTable('sys_user_roles')) {
            return;
        }

        $keepIds = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleCode', $keepCodes)
            ->pluck('roleId', 'roleCode');

        $fallbackId = $keepIds['HRMS_AD_II'] ?? $keepIds['HRMS_DIRECTOR'] ?? $keepIds->first();
        if (! $fallbackId) {
            return;
        }

        $orphanRoleIds = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereNotIn('roleCode', $keepCodes)
            ->pluck('roleId');

        if ($orphanRoleIds->isEmpty()) {
            return;
        }

        foreach ($orphanRoleIds as $orphanRoleId) {
            $uids = DB::table('sys_user_roles')
                ->where('systemId', $systemId)
                ->where('roleId', $orphanRoleId)
                ->where('isActive', 1)
                ->pluck('uid');

            foreach ($uids as $uid) {
                $alreadyHasPortal = DB::table('sys_user_roles')
                    ->where('uid', $uid)
                    ->where('systemId', $systemId)
                    ->whereIn('roleId', $keepIds->values())
                    ->where('isActive', 1)
                    ->exists();

                if (! $alreadyHasPortal) {
                    $columns = collect(Schema::getColumnListing('sys_user_roles'));
                    $payload = [
                        'uid' => (int) $uid,
                        'roleId' => (int) $fallbackId,
                        'systemId' => $systemId,
                        'scopeId' => null,
                        'scopeType' => 'global',
                        'assignedBy' => (int) $uid,
                        'assignedAt' => now(),
                        'expiresAt' => null,
                        'isActive' => 1,
                        'notes' => 'Reassigned from removed portal/org role',
                        'createdAt' => now(),
                        'updatedAt' => now(),
                    ];
                    DB::table('sys_user_roles')->updateOrInsert(
                        [
                            'uid' => (int) $uid,
                            'roleId' => (int) $fallbackId,
                            'systemId' => $systemId,
                            'scopeType' => 'global',
                        ],
                        collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all(),
                    );
                }
            }
        }

        DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleId', $orphanRoleIds)
            ->delete();
    }

    /**
     * @param  list<string>  $keepCodes
     */
    private function deleteNonPortalRoles(int $systemId, array $keepCodes): void
    {
        $orphanRoleIds = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereNotIn('roleCode', $keepCodes)
            ->pluck('roleId');

        if ($orphanRoleIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('sys_role_permissions')) {
            DB::table('sys_role_permissions')->whereIn('roleId', $orphanRoleIds)->delete();
        }

        if (Schema::hasTable('sys_user_roles')) {
            DB::table('sys_user_roles')->whereIn('roleId', $orphanRoleIds)->delete();
        }

        DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleId', $orphanRoleIds)
            ->delete();
    }
}
