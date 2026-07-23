<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsRolePermissionsSeeder extends Seeder
{
    /**
     * Maps HRMS roles to sys_permissions with CRUD flags (Module 2 RBAC + HRMS modules).
     */
    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);
        $rolePermissionColumns = collect(Schema::getColumnListing('sys_role_permissions'));

        $full = ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1];
        $readOnly = ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0];
        $payrollRun = ['create' => 1, 'read' => 1, 'update' => 0, 'delete' => 0];
        $employeeAttendanceMark = ['create' => 0, 'read' => 0, 'update' => 1, 'delete' => 0];

        $matrix = [
            // Portal: HRMS Administrator — full access (also short-circuits in Hrms::can).
            'HRMS_ADMIN' => [
                'HRMS_DASHBOARD' => $full,
                'HRMS_ORG_UNITS' => $full,
                'HRMS_EMPLOYEE_TYPES' => $full,
                'HRMS_DESIGNATIONS' => $full,
                'HRMS_PSDP_PROJECTS' => $full,
                'HRMS_SHORT_TERM_PROJECTS' => $full,
                'HRMS_QUOTAS' => $full,
                'HRMS_ACCOMMODATION_TYPES' => $full,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
                'HRMS_ATTENDANCE' => $full,
                'HRMS_LEAVE' => $full,
                'HRMS_LEAVE_APPROVE' => $full,
                'HRMS_PAYROLL' => $full,
                'HRMS_PAYROLL_EXECUTE' => $full,
                'HRMS_RECRUITMENT' => $full,
                'HRMS_REPORTS' => $full,
                'HRMS_KNOWLEDGE_HUB' => $full,
                'HRMS_SELF_PROFILE' => $full,
                'HRMS_SELF_PAYSLIP' => $full,
            ],
            // Portal: Directors & Senior Officials — view only (no create/update/delete / approve / payroll run).
            'HRMS_DIRECTOR' => [
                'HRMS_DASHBOARD' => $readOnly,
                'HRMS_ORG_UNITS' => $readOnly,
                'HRMS_EMPLOYEE_TYPES' => $readOnly,
                'HRMS_DESIGNATIONS' => $readOnly,
                'HRMS_PSDP_PROJECTS' => $readOnly,
                'HRMS_SHORT_TERM_PROJECTS' => $readOnly,
                'HRMS_QUOTAS' => $readOnly,
                'HRMS_ACCOMMODATION_TYPES' => $readOnly,
                'HRMS_EMPLOYEES' => $readOnly,
                'HRMS_EMPLOYEE_DOCUMENTS' => $readOnly,
                'HRMS_ATTENDANCE' => $readOnly,
                'HRMS_LEAVE' => $readOnly,
                'HRMS_PAYROLL' => $readOnly,
                'HRMS_RECRUITMENT' => $readOnly,
                'HRMS_REPORTS' => $readOnly,
                'HRMS_KNOWLEDGE_HUB' => $readOnly,
                'HRMS_SELF_PROFILE' => $readOnly,
                'HRMS_SELF_PAYSLIP' => $readOnly,
            ],
            'HRMS_HR' => [
                'HRMS_DASHBOARD' => $full,
                'HRMS_ORG_UNITS' => $full,
                'HRMS_DESIGNATIONS' => $full,
                'HRMS_PSDP_PROJECTS' => $full,
                'HRMS_SHORT_TERM_PROJECTS' => $full,
                'HRMS_QUOTAS' => $full,
                'HRMS_ACCOMMODATION_TYPES' => $full,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
                'HRMS_ATTENDANCE' => $full,
                'HRMS_LEAVE' => $readOnly,
                'HRMS_LEAVE_APPROVE' => $readOnly,
                'HRMS_PAYROLL' => $readOnly,
                'HRMS_PAYROLL_EXECUTE' => $payrollRun,
                'HRMS_RECRUITMENT' => $full,
                'HRMS_REPORTS' => $readOnly,
                'HRMS_KNOWLEDGE_HUB' => $full,
            ],
            'HRMS_EMPLOYEE' => [
                'HRMS_DASHBOARD' => $readOnly,
                'HRMS_SELF_PROFILE' => $readOnly,
                'HRMS_SELF_PAYSLIP' => $readOnly,
                'HRMS_LEAVE' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0],
                'HRMS_ATTENDANCE' => $employeeAttendanceMark,
                'HRMS_KNOWLEDGE_HUB' => $readOnly,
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
