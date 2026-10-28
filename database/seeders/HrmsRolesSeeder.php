<?php

namespace Database\Seeders;

use App\Models\SysRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsRolesSeeder extends Seeder
{
    /**
     * Finalized HRMS Portal Access (RBAC) roles for systemId 8.
     * Stable roleIds start at 801 (Admin, Director, AD-I, AD-II, Employee).
     *
     * @return list<array{roleId: int, roleCode: string, roleName: string, description: string, displayOrder: int}>
     */
    public static function portalRoles(): array
    {
        return [
            [
                'roleId' => 801,
                'roleCode' => 'HRMS_ADMIN',
                'roleName' => 'HRMS Administrator',
                'description' => 'Full access to HRMS portal modules',
                'displayOrder' => 1,
            ],
            [
                'roleId' => 802,
                'roleCode' => 'HRMS_DIRECTOR',
                'roleName' => 'Directors & Senior Officials',
                'description' => 'View-only access to HRMS portal modules',
                'displayOrder' => 2,
            ],
            [
                'roleId' => 803,
                'roleCode' => 'HRMS_AD_I',
                'roleName' => 'AD-I',
                'description' => 'Partial access — Regular / Deputation / Resource Person / Contract SPPS; leave full; attendance view; org/settings view; jobs/KH own; no leave approve',
                'displayOrder' => 3,
            ],
            [
                'roleId' => 804,
                'roleCode' => 'HRMS_AD_II',
                'roleName' => 'AD-II',
                'description' => 'Partial access — Contract PSDP / Short Term; house/medical; leave & attendance full; org/settings view; jobs/KH own; no leave approve',
                'displayOrder' => 4,
            ],
            [
                'roleId' => 805,
                'roleCode' => 'HRMS_EMPLOYEE',
                'roleName' => 'Employee',
                'description' => 'Employee self-service — own leave, attendance, knowledge hub, and profile only',
                'displayOrder' => 5,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function portalRoleCodes(): array
    {
        return array_column(self::portalRoles(), 'roleCode');
    }

    /**
     * OPS (operations) portal roles — require Portal Access Manager grant (Option A).
     *
     * @return list<string>
     */
    public static function opsRoleCodes(): array
    {
        return ['HRMS_ADMIN', 'HRMS_DIRECTOR', 'HRMS_AD_I', 'HRMS_AD_II'];
    }

    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);

        foreach (self::portalRoles() as $role) {
            $existing = SysRole::query()
                ->where('systemId', $systemId)
                ->where('roleCode', $role['roleCode'])
                ->first();

            if ($existing) {
                $existing->fill([
                    'roleName' => $role['roleName'],
                    'description' => $role['description'],
                    'parentRoleId' => null,
                    'isSystemRole' => 1,
                    'displayOrder' => $role['displayOrder'],
                    'isActive' => 1,
                ]);
                $existing->save();

                continue;
            }

            // Prefer fixed roleId when free; otherwise let auto-increment assign.
            $attrs = [
                'systemId' => $systemId,
                'roleCode' => $role['roleCode'],
                'roleName' => $role['roleName'],
                'description' => $role['description'],
                'parentRoleId' => null,
                'isSystemRole' => 1,
                'displayOrder' => $role['displayOrder'],
                'isActive' => 1,
            ];

            if (! DB::table('sys_roles')->where('roleId', $role['roleId'])->exists()) {
                $attrs['roleId'] = $role['roleId'];
                if (Schema::getConnection()->getDriverName() === 'mysql'
                    || Schema::getConnection()->getDriverName() === 'mariadb') {
                    DB::table('sys_roles')->insert([
                        ...$attrs,
                        'createdAt' => now(),
                        'updatedAt' => now(),
                    ]);

                    continue;
                }
            }

            SysRole::query()->create($attrs);
        }
    }
}
