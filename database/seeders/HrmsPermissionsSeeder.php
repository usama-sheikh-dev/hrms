<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsPermissionsSeeder extends Seeder
{
    /**
     * Stable HRMS permission IDs start at 8001 (same order as portal grants expect).
     *
     * @return list<array<string, mixed>>
     */
    public static function permissions(): array
    {
        $systemId = (int) config('hrms.system_id', 8);

        return [
            [
                'permissionId' => 8001,
                'systemId' => $systemId,
                'permissionName' => 'HRMS Dashboard',
                'permissionCode' => 'HRMS_DASHBOARD',
                'resourceType' => 'page',
                'resourcePath' => '/admin/dashboard',
                'parentPermissionId' => null,
                'description' => 'Access HRMS area',
                'displayOrder' => 1,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8002,
                'systemId' => $systemId,
                'permissionName' => 'HQ Organogram',
                'permissionCode' => 'HRMS_ORG_UNITS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/wings',
                'parentPermissionId' => null,
                'description' => 'Manage NAVTTC HQ organogram (Head, Wings, Directors, Deputy Directors, Assistant Directors)',
                'displayOrder' => 25,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8003,
                'systemId' => $systemId,
                'permissionName' => 'Employee types',
                'permissionCode' => 'HRMS_EMPLOYEE_TYPES',
                'resourceType' => 'module',
                'resourcePath' => '/admin/employee-types',
                'parentPermissionId' => null,
                'description' => 'Manage employee Employee types (admin only)',
                'displayOrder' => 15,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8004,
                'systemId' => $systemId,
                'permissionName' => 'Designations',
                'permissionCode' => 'HRMS_DESIGNATIONS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/designations',
                'parentPermissionId' => null,
                'description' => 'Manage designations',
                'displayOrder' => 3,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8025,
                'systemId' => $systemId,
                'permissionName' => 'Pay Scales',
                'permissionCode' => 'HRMS_PAY_SCALES',
                'resourceType' => 'module',
                'resourcePath' => '/admin/pay-scales',
                'parentPermissionId' => null,
                'description' => 'Manage pay scale grades by employment type',
                'displayOrder' => 4,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8027,
                'systemId' => $systemId,
                'permissionName' => 'Sections/Portfolios',
                'permissionCode' => 'HRMS_ORG_DEPARTMENTS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/org-departments',
                'parentPermissionId' => null,
                'description' => 'Manage organization department names',
                'displayOrder' => 4,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8026,
                'systemId' => $systemId,
                'permissionName' => 'Sanctioned Strengths',
                'permissionCode' => 'HRMS_SANCTIONED_STRENGTHS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/sanctioned-strengths',
                'parentPermissionId' => null,
                'description' => 'Manage sanctioned strength catalog by employment type',
                'displayOrder' => 5,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8005,
                'systemId' => $systemId,
                'permissionName' => 'Projects',
                'permissionCode' => 'HRMS_PROJECTS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/projects',
                'parentPermissionId' => null,
                'description' => 'Manage projects',
                'displayOrder' => 16,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8007,
                'systemId' => $systemId,
                'permissionName' => 'Quotas',
                'permissionCode' => 'HRMS_QUOTAS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/quotas',
                'parentPermissionId' => null,
                'description' => 'Manage recruitment quotas',
                'displayOrder' => 18,
                'isActive' => 1,
            ],
            // 8008 Accommodation Types CRUD removed — catalog rows still seeded for House Requisition.
            [
                'permissionId' => 8009,
                'systemId' => $systemId,
                'permissionName' => 'Employee',
                'permissionCode' => 'HRMS_EMPLOYEES',
                'resourceType' => 'module',
                'resourcePath' => '/admin/employee',
                'parentPermissionId' => null,
                'description' => 'Manage employee',
                'displayOrder' => 4,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8010,
                'systemId' => $systemId,
                'permissionName' => 'House Requisition',
                'permissionCode' => 'HRMS_HOUSE_REQUISITION',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/employee/*/house-requisition',
                'parentPermissionId' => null,
                'description' => 'Manage employee house requisition (AD-II)',
                'displayOrder' => 20,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8011,
                'systemId' => $systemId,
                'permissionName' => 'Medical Reimbursement',
                'permissionCode' => 'HRMS_MEDICAL_REIMBURSEMENT',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/employee/*/medical-reimbursement',
                'parentPermissionId' => null,
                'description' => 'Manage employee medical reimbursement (AD-II)',
                'displayOrder' => 21,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8012,
                'systemId' => $systemId,
                'permissionName' => 'Employee documents',
                'permissionCode' => 'HRMS_EMPLOYEE_DOCUMENTS',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/employee/*/documents',
                'parentPermissionId' => null,
                'description' => 'Upload and manage employee documents',
                'displayOrder' => 5,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8013,
                'systemId' => $systemId,
                'permissionName' => 'Attendance',
                'permissionCode' => 'HRMS_ATTENDANCE',
                'resourceType' => 'module',
                'resourcePath' => '/admin/attendances',
                'parentPermissionId' => null,
                'description' => 'View and manage employee attendance',
                'displayOrder' => 6,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8014,
                'systemId' => $systemId,
                'permissionName' => 'Leave',
                'permissionCode' => 'HRMS_LEAVE',
                'resourceType' => 'module',
                'resourcePath' => '/admin/leave-management',
                'parentPermissionId' => null,
                'description' => 'leave.view, leave.submit, leave.update (sys row; mapped in config/hrms_abilities.php)',
                'displayOrder' => 7,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8015,
                'systemId' => $systemId,
                'permissionName' => 'Leave approve / reject',
                'permissionCode' => 'HRMS_LEAVE_APPROVE',
                'resourceType' => 'feature',
                'resourcePath' => '/hrms-api/leave-requests/*/approve',
                'parentPermissionId' => null,
                'description' => 'leave.approve — HR queue and approve/reject APIs',
                'displayOrder' => 8,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8016,
                'systemId' => $systemId,
                'permissionName' => 'Payroll (view)',
                'permissionCode' => 'HRMS_PAYROLL',
                'resourceType' => 'module',
                'resourcePath' => '/admin/payroll',
                'parentPermissionId' => null,
                'description' => 'payroll.view',
                'displayOrder' => 9,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8017,
                'systemId' => $systemId,
                'permissionName' => 'Payroll (execute)',
                'permissionCode' => 'HRMS_PAYROLL_EXECUTE',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/payroll/run',
                'parentPermissionId' => null,
                'description' => 'payroll.run',
                'displayOrder' => 10,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8018,
                'systemId' => $systemId,
                'permissionName' => 'Job postings',
                'permissionCode' => 'HRMS_RECRUITMENT',
                'resourceType' => 'module',
                'resourcePath' => '/admin/jobs',
                'parentPermissionId' => null,
                'description' => 'Manage job postings',
                'displayOrder' => 11,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8019,
                'systemId' => $systemId,
                'permissionName' => 'Knowledge Hub',
                'permissionCode' => 'HRMS_KNOWLEDGE_HUB',
                'resourceType' => 'module',
                'resourcePath' => '/admin/knowledge-hub',
                'parentPermissionId' => null,
                'description' => 'Manage and publish organizational policies and office information',
                'displayOrder' => 16,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8020,
                'systemId' => $systemId,
                'permissionName' => 'HRMS reports',
                'permissionCode' => 'HRMS_REPORTS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/reports',
                'parentPermissionId' => null,
                'description' => 'reports.view',
                'displayOrder' => 12,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8021,
                'systemId' => $systemId,
                'permissionName' => 'ESS — own profile',
                'permissionCode' => 'HRMS_SELF_PROFILE',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/profile',
                'parentPermissionId' => null,
                'description' => 'self.profile.view',
                'displayOrder' => 13,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8022,
                'systemId' => $systemId,
                'permissionName' => 'ESS — own payslip',
                'permissionCode' => 'HRMS_SELF_PAYSLIP',
                'resourceType' => 'feature',
                'resourcePath' => '/admin/ess/payslips',
                'parentPermissionId' => null,
                'description' => 'self.payslip.view',
                'displayOrder' => 14,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8023,
                'systemId' => $systemId,
                'permissionName' => 'Budget Settings',
                'permissionCode' => 'HRMS_BUDGET_SETTINGS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/budget-settings',
                'parentPermissionId' => null,
                'description' => 'Manage Medical Reimbursement and House Requisition FY budgets',
                'displayOrder' => 22,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8024,
                'systemId' => $systemId,
                'permissionName' => 'Office Structure',
                'permissionCode' => 'HRMS_ORGANIZATIONAL_STRUCTURE',
                'resourceType' => 'module',
                'resourcePath' => '/admin/office-structure',
                'parentPermissionId' => null,
                'description' => 'Manage Regional Offices and Sub Offices',
                'displayOrder' => 23,
                'isActive' => 1,
            ],
            [
                'permissionId' => 8025,
                'systemId' => $systemId,
                'permissionName' => 'Portal Access Manager',
                'permissionCode' => 'HRMS_USER_MANAGER',
                'resourceType' => 'module',
                'resourcePath' => '/admin/portal-access-manager',
                'parentPermissionId' => null,
                'description' => 'Grant or revoke OPS portal access for Admin / Director / AD roles',
                'displayOrder' => 24,
                'isActive' => 1,
            ],
        ];
    }

    public function run(): void
    {
        $permissionColumns = collect(Schema::getColumnListing('sys_permissions'));
        $now = now();

        foreach (self::permissions() as $permission) {
            $payload = collect($permission)
                ->except(['permissionId'])
                ->filter(fn ($value, $key) => $permissionColumns->contains($key))
                ->all();

            $payload['createdAt'] = $payload['createdAt'] ?? $now;
            $payload['updatedAt'] = $now;

            $existing = DB::table('sys_permissions')
                ->where('systemId', $permission['systemId'])
                ->where('permissionCode', $permission['permissionCode'])
                ->first();

            if ($existing) {
                DB::table('sys_permissions')
                    ->where('permissionId', $existing->permissionId)
                    ->update(collect($payload)->except(['createdAt'])->all());

                continue;
            }

            $attrs = $payload;
            if (
                $permissionColumns->contains('permissionId')
                && ! DB::table('sys_permissions')->where('permissionId', $permission['permissionId'])->exists()
            ) {
                $attrs['permissionId'] = $permission['permissionId'];
            }

            DB::table('sys_permissions')->insert($attrs);
        }
    }
}
