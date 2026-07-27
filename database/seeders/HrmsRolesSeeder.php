<?php

namespace Database\Seeders;

use App\Models\SysRole;
use Illuminate\Database\Seeder;

class HrmsRolesSeeder extends Seeder
{
    /**
     * Finalized HRMS Portal Access (RBAC) roles for systemId 8.
     *
     * @return list<array{roleCode: string, roleName: string, description: string, displayOrder: int}>
     */
    public static function portalRoles(): array
    {
        return [
            [
                'roleCode' => 'HRMS_ADMIN',
                'roleName' => 'HRMS Administrator',
                'description' => 'Full access to HRMS portal modules',
                'displayOrder' => 1,
            ],
            [
                'roleCode' => 'HRMS_DIRECTOR',
                'roleName' => 'Directors & Senior Officials',
                'description' => 'View-only access to HRMS portal modules',
                'displayOrder' => 2,
            ],
            [
                'roleCode' => 'HRMS_AD_I',
                'roleName' => 'AD-I',
                'description' => 'Partial access — HR operations (employees, attendance, leave, payroll run, recruitment)',
                'displayOrder' => 3,
            ],
            [
                'roleCode' => 'HRMS_AD_II',
                'roleName' => 'AD-II',
                'description' => 'Partial access — limited operational rights (no payroll run / leave approve / org master write)',
                'displayOrder' => 4,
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

    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);

        foreach (self::portalRoles() as $role) {
            SysRole::updateOrCreate(
                [
                    'systemId' => $systemId,
                    'roleCode' => $role['roleCode'],
                ],
                [
                    'roleName' => $role['roleName'],
                    'description' => $role['description'],
                    'parentRoleId' => null,
                    'isSystemRole' => 1,
                    'displayOrder' => $role['displayOrder'],
                    'isActive' => 1,
                ]
            );
        }
    }
}
