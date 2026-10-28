<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsRolePermissionsSeeder extends Seeder
{
    /**
     * Maps HRMS portal roles to sys_permissions with CRUD flags
     * (HRMS Role-Based Access Review — client matrix).
     *
     * AD-I: Regular / Deputation / Resource Person / Contract SPPS (type-scoped in app)
     *       + Attendance View, Leave Full (no approve), Org/Settings View, Jobs/KH Full(own),
     *       Reports View(+generate), Hospital, Deputation
     * AD-II: Contract PSDP / Short Term (type-scoped) + House / Medical + Attendance Full
     *        + Leave Full (no approve) + Org/Settings View + Jobs/KH Full(own) + Reports
     * Employee (ESS): own Dashboard + Leave (request/view) + Attendance (view) + Knowledge Hub (read) + Profile / Payslip
     * Settings write / User Manager / Leave approve / Payroll execute: HRMS_ADMIN only
     */
    public function run(): void
    {
        $systemId = (int) config('hrms.system_id', 8);
        $rolePermissionColumns = collect(Schema::getColumnListing('sys_role_permissions'));

        $full = ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1];
        $readOnly = ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0];
        $selfLeave = ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0];

        $adSettingsView = [
            'HRMS_ORG_UNITS' => $readOnly,
            'HRMS_EMPLOYEE_TYPES' => $readOnly,
            'HRMS_DESIGNATIONS' => $readOnly,
            'HRMS_PAY_SCALES' => $readOnly,
            'HRMS_ORG_DEPARTMENTS' => $readOnly,
            'HRMS_SANCTIONED_STRENGTHS' => $readOnly,
            'HRMS_PROJECTS' => $readOnly,
            'HRMS_QUOTAS' => $readOnly,
            'HRMS_BUDGET_SETTINGS' => $readOnly,
            'HRMS_ORGANIZATIONAL_STRUCTURE' => $readOnly,
        ];

        $matrix = [
            // Portal: HRMS Administrator — full access (also short-circuits in Hrms::can).
            'HRMS_ADMIN' => [
                'HRMS_DASHBOARD' => $full,
                'HRMS_ORG_UNITS' => $full,
                'HRMS_EMPLOYEE_TYPES' => $full,
                'HRMS_DESIGNATIONS' => $full,
                'HRMS_PAY_SCALES' => $full,
                'HRMS_ORG_DEPARTMENTS' => $full,
                'HRMS_SANCTIONED_STRENGTHS' => $full,
                'HRMS_PROJECTS' => $full,
                'HRMS_QUOTAS' => $full,
                'HRMS_BUDGET_SETTINGS' => $full,
                'HRMS_ORGANIZATIONAL_STRUCTURE' => $full,
                'HRMS_USER_MANAGER' => $full,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_HOUSE_REQUISITION' => $full,
                'HRMS_MEDICAL_REIMBURSEMENT' => $full,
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
            // Portal: Directors & Senior Officials — view only.
            'HRMS_DIRECTOR' => [
                'HRMS_DASHBOARD' => $readOnly,
                'HRMS_ORG_UNITS' => $readOnly,
                'HRMS_EMPLOYEE_TYPES' => $readOnly,
                'HRMS_DESIGNATIONS' => $readOnly,
                'HRMS_PAY_SCALES' => $readOnly,
                'HRMS_ORG_DEPARTMENTS' => $readOnly,
                'HRMS_SANCTIONED_STRENGTHS' => $readOnly,
                'HRMS_PROJECTS' => $readOnly,
                'HRMS_QUOTAS' => $readOnly,
                'HRMS_BUDGET_SETTINGS' => $readOnly,
                'HRMS_ORGANIZATIONAL_STRUCTURE' => $readOnly,
                'HRMS_EMPLOYEES' => $readOnly,
                'HRMS_HOUSE_REQUISITION' => $readOnly,
                'HRMS_MEDICAL_REIMBURSEMENT' => $readOnly,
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
            // Portal: AD-I — Regular / Deputation / Resource Person / Contract SPPS.
            'HRMS_AD_I' => [
                'HRMS_DASHBOARD' => $full,
                ...$adSettingsView,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
                'HRMS_ATTENDANCE' => $readOnly,
                'HRMS_LEAVE' => $full,
                'HRMS_RECRUITMENT' => $full,
                'HRMS_REPORTS' => $readOnly,
                'HRMS_KNOWLEDGE_HUB' => $full,
                'HRMS_SELF_PROFILE' => $readOnly,
                'HRMS_SELF_PAYSLIP' => $readOnly,
            ],
            // Portal: AD-II — Contract PSDP / Short Term + House / Medical.
            'HRMS_AD_II' => [
                'HRMS_DASHBOARD' => $full,
                ...$adSettingsView,
                'HRMS_EMPLOYEES' => $full,
                'HRMS_HOUSE_REQUISITION' => $full,
                'HRMS_MEDICAL_REIMBURSEMENT' => $full,
                'HRMS_EMPLOYEE_DOCUMENTS' => $full,
                'HRMS_ATTENDANCE' => $full,
                'HRMS_LEAVE' => $full,
                'HRMS_RECRUITMENT' => $full,
                'HRMS_REPORTS' => $readOnly,
                'HRMS_KNOWLEDGE_HUB' => $full,
                'HRMS_SELF_PROFILE' => $readOnly,
                'HRMS_SELF_PAYSLIP' => $readOnly,
            ],
            // Portal: Employee — self-service only (own leave / attendance / knowledge / profile;
            // house / medical = view own records only; HR / AD-II create them).
            'HRMS_EMPLOYEE' => [
                'HRMS_DASHBOARD' => $readOnly,
                'HRMS_LEAVE' => $selfLeave,
                'HRMS_ATTENDANCE' => $readOnly,
                'HRMS_KNOWLEDGE_HUB' => $readOnly,
                'HRMS_HOUSE_REQUISITION' => $readOnly,
                'HRMS_MEDICAL_REIMBURSEMENT' => $readOnly,
                'HRMS_SELF_PROFILE' => $readOnly,
                'HRMS_SELF_PAYSLIP' => $readOnly,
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

            $syncedPermissionIds = [];

            foreach ($permissions as $permissionCode => $ops) {
                $permissionId = DB::table('sys_permissions')
                    ->where('systemId', $systemId)
                    ->where('permissionCode', $permissionCode)
                    ->value('permissionId');

                if (! $permissionId) {
                    continue;
                }

                $syncedPermissionIds[] = (int) $permissionId;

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

            // Drop stale grants so Settings write and other modules do not linger incorrectly.
            $stale = DB::table('sys_role_permissions')->where('roleId', $roleId);
            if ($syncedPermissionIds !== []) {
                $stale->whereNotIn('permissionId', $syncedPermissionIds);
            }
            $stale->delete();
        }
    }
}
