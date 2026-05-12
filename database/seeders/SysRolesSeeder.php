<?php

namespace Database\Seeders;

use App\Models\SysRole;
use Illuminate\Database\Seeder;

class SysRolesSeeder extends Seeder
{
    /**
     * Seed core application roles in sys_roles (AMS_* codes; shared with institute workflows).
     */
    public function run(): void
    {
        $systemId = 4; // Primary NAVTTC admin RBAC system

        $instituteUser = SysRole::updateOrCreate(
            [
                'systemId' => $systemId,
                'roleCode' => 'AMS_INST_USER',
            ],
            [
                'roleName' => 'Institute User',
                'description' => 'Institute level user',
                'parentRoleId' => null,
                'isSystemRole' => 1,
                'displayOrder' => 4,
                'isActive' => 1,
            ]
        );

        $roles = [
            [
                'roleName' => 'TEVTA',
                'roleCode' => 'AMS_TEVTA',
                'description' => 'TEVTA participant for institute / accreditation workflow',
                'displayOrder' => 3,
                'parentRoleId' => null,
            ],
            [
                'roleName' => 'Convenor',
                'roleCode' => 'AMS_CONVENOR',
                'description' => 'Visit convenor for institute visits',
                'displayOrder' => 4,
                'parentRoleId' => $instituteUser->roleId,
            ],
            [
                'roleName' => 'Assessor',
                'roleCode' => 'AMS_ASSESSOR',
                'description' => 'Visit assessor for institute assessments',
                'displayOrder' => 5,
                'parentRoleId' => $instituteUser->roleId,
            ],
            [
                'roleName' => 'Lead Assessor',
                'roleCode' => 'AMS_LEAD_ASSESSOR',
                'description' => 'Lead assessor for institute assessments',
                'displayOrder' => 6,
                'parentRoleId' => $instituteUser->roleId,
            ],
        ];

        foreach ($roles as $role) {
            SysRole::updateOrCreate(
                [
                    'systemId' => $systemId,
                    'roleCode' => $role['roleCode'],
                ],
                [
                    'roleName' => $role['roleName'],
                    'description' => $role['description'],
                    'parentRoleId' => $role['parentRoleId'],
                    'isSystemRole' => 1,
                    'displayOrder' => $role['displayOrder'],
                    'isActive' => 1,
                ]
            );
        }
    }
}
