<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);
        $permissionColumns = collect(Schema::getColumnListing('sys_permissions'));

        $permissions = [
            [
                'systemId' => $systemId,
                'permissionName' => 'HRMS Dashboard',
                'permissionCode' => 'HRMS_DASHBOARD',
                'resourceType' => 'page',
                'resourcePath' => '/admin/hrms',
                'parentPermissionId' => null,
                'description' => 'Access HRMS area',
                'displayOrder' => 1,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Departments',
                'permissionCode' => 'HRMS_DEPARTMENTS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/departments',
                'parentPermissionId' => null,
                'description' => 'Manage departments',
                'displayOrder' => 2,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Designations',
                'permissionCode' => 'HRMS_DESIGNATIONS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/designations',
                'parentPermissionId' => null,
                'description' => 'Manage designations',
                'displayOrder' => 3,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Employees',
                'permissionCode' => 'HRMS_EMPLOYEES',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/employees',
                'parentPermissionId' => null,
                'description' => 'Manage employees',
                'displayOrder' => 4,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Employee documents',
                'permissionCode' => 'HRMS_EMPLOYEE_DOCUMENTS',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/hrms/employees/*/documents',
                'parentPermissionId' => null,
                'description' => 'Upload and manage employee documents',
                'displayOrder' => 5,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
        ];

        foreach ($permissions as $permission) {
            $filteredPermission = collect($permission)
                ->filter(fn ($value, $key) => $permissionColumns->contains($key))
                ->all();

            DB::table('sys_permissions')->updateOrInsert(
                [
                    'systemId' => $systemId,
                    'permissionCode' => $permission['permissionCode'],
                ],
                $filteredPermission
            );
        }
    }
}
