<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsRolePermissionsSeeder extends Seeder
{
    /**
     * Maps HRMS roles to permissions with CRUD flags (aligned with sprint guide matrices).
     */
    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);
        $rolePermissionColumns = collect(Schema::getColumnListing('sys_role_permissions'));

        $full = ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1];
        $readOnly = ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0];

        $matrix = [
            'HRMS_ADMIN' => [
                'HRMS_DASHBOARD' => $full,
                'HRMS_DEPARTMENTS' => $full,
                'HRMS_DESIGNATIONS' => $full,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
            ],
            'HRMS_HR' => [
                'HRMS_DASHBOARD' => $full,
                'HRMS_DEPARTMENTS' => $full,
                'HRMS_DESIGNATIONS' => $full,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
            ],
            'HRMS_EMPLOYEE' => [
                'HRMS_DASHBOARD' => $readOnly,
                // ESS permissions arrive in later sprints; placeholder read-only dashboard
            ],
        ];

        foreach ($matrix as $roleCode => $permissions) {
            $roleId = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $roleCode)
                ->value('roleId');

            if (! $roleId) {
                continue;
            }

            foreach ($permissions as $permissionCode => $ops) {
                $permissionId = DB::table('sys_permissions')
                    ->where('systemId', $systemId)
                    ->where('permissionCode', $permissionCode)
                    ->value('permissionId');

                if (! $permissionId) {
                    continue;
                }

                $payload = [
                    'roleId' => $roleId,
                    'permissionId' => $permissionId,
                    'canCreate' => $ops['create'],
                    'canRead' => $ops['read'],
                    'canUpdate' => $ops['update'],
                    'canDelete' => $ops['delete'],
                    'conditions' => null,
                    'isActive' => 1,
                    'createdAt' => now(),
                    'updatedAt' => now(),
                ];

                $filteredPayload = collect($payload)
                    ->filter(fn ($value, $key) => $rolePermissionColumns->contains($key))
                    ->all();

                DB::table('sys_role_permissions')->updateOrInsert(
                    [
                        'roleId' => $roleId,
                        'permissionId' => $permissionId,
                    ],
                    $filteredPayload
                );
            }
        }
    }
}
