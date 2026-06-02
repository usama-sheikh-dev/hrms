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
                'permissionName' => 'HQ Organogram',
                'permissionCode' => 'HRMS_ORG_UNITS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms-org-units',
                'parentPermissionId' => null,
                'description' => 'Manage NAVTTC HQ organogram (Head, Wings, Sections, Section 1, Section 2)',
                'displayOrder' => 25,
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
            [
                'systemId' => $systemId,
                'permissionName' => 'Attendance',
                'permissionCode' => 'HRMS_ATTENDANCE',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/attendances',
                'parentPermissionId' => null,
                'description' => 'View and manage employee attendance',
                'displayOrder' => 6,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Leave',
                'permissionCode' => 'HRMS_LEAVE',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms-leave-requests',
                'parentPermissionId' => null,
                'description' => 'leave.view, leave.submit, leave.update (sys row; mapped in config/hrms_abilities.php)',
                'displayOrder' => 7,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Leave approve / reject',
                'permissionCode' => 'HRMS_LEAVE_APPROVE',
                'resourceType' => 'feature',
                'resourcePath' => '/hrms-api/leave/requests/*/approve',
                'parentPermissionId' => null,
                'description' => 'leave.approve — HR queue and approve/reject APIs',
                'displayOrder' => 8,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Payroll (view)',
                'permissionCode' => 'HRMS_PAYROLL',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/payroll',
                'parentPermissionId' => null,
                'description' => 'payroll.view',
                'displayOrder' => 9,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Payroll (execute)',
                'permissionCode' => 'HRMS_PAYROLL_EXECUTE',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/hrms/payroll/run',
                'parentPermissionId' => null,
                'description' => 'payroll.run',
                'displayOrder' => 10,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Recruitment',
                'permissionCode' => 'HRMS_RECRUITMENT',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/recruitment',
                'parentPermissionId' => null,
                'description' => 'recruitment.manage',
                'displayOrder' => 11,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'HRMS reports',
                'permissionCode' => 'HRMS_REPORTS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/hrms/reports',
                'parentPermissionId' => null,
                'description' => 'reports.view',
                'displayOrder' => 12,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'ESS — own profile',
                'permissionCode' => 'HRMS_SELF_PROFILE',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/profile',
                'parentPermissionId' => null,
                'description' => 'self.profile.view',
                'displayOrder' => 13,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'ESS — own payslip',
                'permissionCode' => 'HRMS_SELF_PAYSLIP',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/hrms/ess/payslips',
                'parentPermissionId' => null,
                'description' => 'self.payslip.view',
                'displayOrder' => 14,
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
