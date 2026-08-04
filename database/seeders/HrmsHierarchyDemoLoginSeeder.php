<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgHead;
use App\Support\HrmsNavttcRoleLevels;
use Database\Seeders\Concerns\SeedsHrmsWireframeDemoAccounts;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wireframe portal accounts only — exactly 4 logins + 4 linked employees.
 *
 * Logins keep portal RBAC (Admin / Director / AD-I / AD-II).
 * Linked employees use simple staff posts (not ED / DG / Director titles).
 *
 * Usernames: executive.director, director.general, AD1, AD2
 * Password: {@see DEMO_PASSWORD}
 */
class HrmsHierarchyDemoLoginSeeder extends Seeder
{
    use SeedsHrmsWireframeDemoAccounts;

    public const DEMO_PASSWORD = '11223344';

    /** Canonical portal usernames (one per role). */
    public const PORTAL_USERNAMES = [
        'executive.director',
        'director.general',
        'AD1',
        'AD2',
    ];

    /** Linked employee codes for the four portal accounts. */
    public const PORTAL_EMPLOYEE_CODES = [
        'EMP-2401',
        'EMP-2402',
        'EMP-2403',
        'EMP-2404',
    ];

    /** Linked employee emails (also kept by purge). */
    public const PORTAL_EMPLOYEE_EMAILS = [
        'ali.ahmed@gmail.com',
        'ahmad.khan@gmail.com',
        'hassan.ali@gmail.com',
        'usman.raza@gmail.com',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('hrms_employees')) {
            return;
        }

        $head = HrmsOrgHead::query()->where('externalId', 'org-head')->first();
        if (! $head) {
            if ($this->command) {
                $this->command->warn('HrmsHierarchyDemoLoginSeeder: run HrmsOrgUnitsSeeder first (org-head missing).');
            }

            return;
        }

        $headId = (int) $head->id;
        $employeeTypeId = (int) (HrmsEmployeeType::query()->where('code', 'regular')->value('id') ?? 1);
        $org = $this->resolveWireframeOrgIds();

        // Same portal logins/roles; employees are ordinary HQ staff with real names/emails.
        $accounts = [
            [
                'username' => 'executive.director',
                'employeeCode' => 'EMP-2401',
                'legacyEmployeeCode' => 'DEMO-ED',
                'priorEmployeeCodes' => ['NAV-2401'],
                'fullName' => 'Ali Ahmed',
                'email' => 'ali.ahmed@gmail.com',
                'phone' => '0300-5123401',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_ADMIN',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
            ],
            [
                'username' => 'director.general',
                'employeeCode' => 'EMP-2402',
                'legacyEmployeeCode' => 'DEMO-DG',
                'priorEmployeeCodes' => ['NAV-2402'],
                'fullName' => 'Ahmad Khan',
                'email' => 'ahmad.khan@gmail.com',
                'phone' => '0300-5123402',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Stenotypist',
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingPd'],
                    'orgSectionId' => $org['secNsis'],
                ],
            ],
            [
                'username' => 'AD1',
                'employeeCode' => 'EMP-2403',
                'legacyEmployeeCode' => 'DEMO-AD1',
                'priorEmployeeCodes' => ['NAV-2403'],
                'fullName' => 'Hassan Ali',
                'email' => 'hassan.ali@gmail.com',
                'phone' => '0300-5123403',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant Accounts Officer (Accounts)',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_AD_I',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
            ],
            [
                'username' => 'AD2',
                'employeeCode' => 'EMP-2404',
                'legacyEmployeeCode' => 'DEMO-AD2',
                'priorEmployeeCodes' => ['NAV-2404'],
                'fullName' => 'Usman Raza',
                'email' => 'usman.raza@gmail.com',
                'phone' => '0300-5123404',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant Accounts Officer (Finance)',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_AD_II',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
            ],
        ];

        $previousSkip = HrmsEmployee::$skipDesignationPlacementValidation;
        HrmsEmployee::$skipDesignationPlacementValidation = true;
        try {
            $this->seedWireframeDemoAccounts(
                $accounts,
                self::DEMO_PASSWORD,
                'HrmsHierarchyDemoLoginSeeder',
                $employeeTypeId,
            );
            $this->grantNvqfSwitcherRolesForPortalAdmins();
        } finally {
            HrmsEmployee::$skipDesignationPlacementValidation = $previousSkip;
        }

        $this->purgeNonPortalSystemLogins();
        $this->purgeNonPortalEmployees();
    }

    /**
     * Switch System dropdown only lists other NVQF apps the user has active roles on.
     * Demo portal accounts are HRMS-only by default — grant admin roles on sibling systems
     * so local SSO switching works (same pattern as multi-system users in nvqf_main_db).
     */
    private function grantNvqfSwitcherRolesForPortalAdmins(): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles') || ! Schema::hasTable('login')) {
            return;
        }

        $roleMap = [
            1 => 'REG_SUPER_ADMIN',
            2 => 'INST_REG_SUPER_ADMIN',
            3 => 'QDS_NAVTTC_MANAGER',
            4 => 'AMS_ADMIN',
        ];

        $uids = DB::table('login')
            ->whereIn('username', self::PORTAL_USERNAMES)
            ->pluck('loginId');

        foreach ($uids as $uid) {
            foreach ($roleMap as $systemId => $roleCode) {
                $this->assignDemoUserRole((int) $uid, $roleCode, (int) $systemId, 'HrmsHierarchyDemoLoginSeeder:switcher');
            }
        }
    }

    /**
     * Keep only the four portal demo accounts for HRMS systemId.
     */
    private function purgeNonPortalSystemLogins(): void
    {
        $systemId = (int) config('hrms.system_id', 8);
        $keep = self::PORTAL_USERNAMES;

        $extraIds = DB::table('login')
            ->where('systemId', $systemId)
            ->whereNotIn('username', $keep)
            ->pluck('loginId')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($extraIds === []) {
            return;
        }

        if (Schema::hasTable('hrms_employees')) {
            DB::table('hrms_employees')
                ->whereIn('uid', $extraIds)
                ->update(['uid' => null, 'updatedAt' => now()]);
        }

        if (Schema::hasTable('sys_user_roles')) {
            DB::table('sys_user_roles')
                ->where('systemId', $systemId)
                ->whereIn('uid', $extraIds)
                ->delete();
        }

        if (Schema::hasTable('sys_user_permissions')) {
            DB::table('sys_user_permissions')
                ->whereIn('uid', $extraIds)
                ->delete();
        }

        DB::table('login')->whereIn('loginId', $extraIds)->delete();

        $this->command?->info(
            'HrmsHierarchyDemoLoginSeeder: removed '.count($extraIds).' extra systemId '.$systemId.' login(s); kept '.implode(', ', $keep).'.'
        );
    }

    /**
     * Keep only the four portal-linked employees; remove all other employee rows.
     * (Wireframe seed path — same idea as login purge.)
     */
    private function purgeNonPortalEmployees(): void
    {
        $keepEmails = self::PORTAL_EMPLOYEE_EMAILS;
        $keepCodes = self::PORTAL_EMPLOYEE_CODES;

        $keepIds = HrmsEmployee::query()
            ->where(function ($q) use ($keepEmails, $keepCodes): void {
                $q->whereIn('email', $keepEmails)
                    ->orWhereIn('employeeCode', $keepCodes);
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $ids = HrmsEmployee::query()
            ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($ids === []) {
            return;
        }

        $this->deleteEmployeesWithChildren($ids);

        $this->command?->info(
            'HrmsHierarchyDemoLoginSeeder: removed '.count($ids).' extra employee(s); kept '.implode(', ', $keepCodes).'.'
        );
    }

    /**
     * @param  list<int>  $ids
     */
    private function deleteEmployeesWithChildren(array $ids): void
    {
        $childTables = [
            'hrms_employee_postings' => 'employeeId',
            'hrms_employee_service_records' => 'employeeId',
            'hrms_employee_family_members' => 'employeeId',
            'hrms_employee_documents' => 'employeeId',
            'hrms_employee_educations' => 'employeeId',
            'hrms_attendance' => 'employeeId',
            'hrms_leave_balances' => 'employeeId',
            'hrms_leave_requests' => 'employeeId',
            'hrms_employee_appointment_periods' => 'employeeId',
            'hrms_employee_death_cases' => 'employeeId',
            'hrms_employee_disciplinary_actions' => 'employeeId',
            'hrms_employee_house_requisitions' => 'employeeId',
            'hrms_employee_medical_reimbursements' => 'employeeId',
            'hrms_employee_trainings' => 'employeeId',
            'hrms_employee_transfers' => 'employeeId',
            'hrms_deputations' => 'employeeId',
        ];

        DB::transaction(function () use ($ids, $childTables): void {
            if (Schema::hasTable('hrms_leave_request_segments') && Schema::hasTable('hrms_leave_requests')) {
                $requestIds = DB::table('hrms_leave_requests')
                    ->whereIn('employeeId', $ids)
                    ->pluck('id');
                if ($requestIds->isNotEmpty()) {
                    DB::table('hrms_leave_request_segments')->whereIn('leaveRequestId', $requestIds)->delete();
                }
            }

            foreach ($childTables as $table => $column) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                    continue;
                }
                DB::table($table)->whereIn($column, $ids)->delete();
            }

            if (Schema::hasColumn('hrms_employees', 'reportingOfficerId')) {
                DB::table('hrms_employees')
                    ->whereIn('reportingOfficerId', $ids)
                    ->update(['reportingOfficerId' => null]);
            }

            DB::table('hrms_employees')->whereIn('id', $ids)->delete();
        });
    }
}
