<?php

declare(strict_types=1);

/**
 * Keep exactly one sys_user_roles row per HRMS portal role (systemId 8).
 * Accepts current usernames (AD1/AD2) or legacy (aao.accounts / aao.finance).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, list<string>> roleCode => username candidates (first match wins) */
    private const CANONICAL = [
        'HRMS_ADMIN' => ['executive.director'],
        'HRMS_DIRECTOR' => ['director.general'],
        'HRMS_AD_I' => ['AD1', 'aao.accounts'],
        'HRMS_AD_II' => ['AD2', 'aao.finance'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles') || ! Schema::hasTable('login')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $keepUserRoleIds = [];

        foreach (self::CANONICAL as $roleCode => $usernames) {
            $roleId = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $roleCode)
                ->value('roleId');

            $uid = DB::table('login')
                ->whereIn('username', $usernames)
                ->orderByRaw('FIELD(username, '.implode(',', array_map(fn ($u) => "'".str_replace("'", "''", $u)."'", $usernames)).')')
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
            $filtered = collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all();
            $keepUserRoleIds[] = (int) DB::table('sys_user_roles')->insertGetId($filtered);
        }

        // Only prune when we successfully resolved at least one canonical row.
        if ($keepUserRoleIds === []) {
            return;
        }

        $portalRoleIds = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleCode', array_keys(self::CANONICAL))
            ->pluck('roleId')
            ->all();

        if ($portalRoleIds === []) {
            return;
        }

        DB::table('sys_user_roles')
            ->where('systemId', $systemId)
            ->whereIn('roleId', $portalRoleIds)
            ->whereNotIn('userRoleId', $keepUserRoleIds)
            ->delete();
    }

    public function down(): void
    {
        // Non-reversible cleanup.
    }
};
