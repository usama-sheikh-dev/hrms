<?php

namespace Database\Seeders;

use App\Models\SysRole;
use Illuminate\Database\Seeder;

class HrmsRolesSeeder extends Seeder
{
    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);

        $roles = [
            [
                'roleCode' => 'HRMS_ADMIN',
                'roleName' => 'HRMS Administrator',
                'description' => 'Full access to HRMS modules',
                'displayOrder' => 1,
            ],
            [
                'roleCode' => 'HRMS_HR',
                'roleName' => 'HRMS HR',
                'description' => 'HR operations (employees, attendance, leave, payroll per guide)',
                'displayOrder' => 2,
            ],
            [
                'roleCode' => 'HRMS_EMPLOYEE',
                'roleName' => 'HRMS Employee',
                'description' => 'Self-service (ESS) — future sprints',
                'displayOrder' => 3,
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
                    'parentRoleId' => null,
                    'isSystemRole' => 1,
                    'displayOrder' => $role['displayOrder'],
                    'isActive' => 1,
                ]
            );
        }
    }
}
