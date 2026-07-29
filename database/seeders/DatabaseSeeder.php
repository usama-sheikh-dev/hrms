<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Full HRMS seed path for `php artisan db:seed` / `migrate:fresh --seed`.
     *
     * Order matters:
     * 1) RBAC + reference data
     * 2) Designations / leave / posts
     * 3) Employment-type demo employees (purges non-demo employee rows)
     * 4) Wireframe login employees (re-created after that purge)
     * 5) Related demo modules (records, jobs, leave, ESS, knowledge hub)
     */
    public function run(): void
    {
        foreach ([
            // --- Platform / RBAC foundation ---
            SysRolesSeeder::class,
            HrmsPermissionsSeeder::class,
            HrmsOrgUnitsSeeder::class,
            HrmsPurgeTestOrgSectionsSeeder::class, // drop manual test sections (SEC-TEST*)
            HrmsPortalRbacCleanupSeeder::class, // includes HrmsRolesSeeder + HrmsRolePermissionsSeeder
            HrmsRbacIdMigrationSeeder::class,
            // HrmsHrLoginUserSeeder omitted — portal AD-I login is AD1 (hierarchy seeder)

            // --- Reference catalogs ---
            HrmsEmployeeTypesSeeder::class,
            HrmsQuotasSeeder::class,
            PakistanDistrictsSeeder::class,
            HrmsAccommodationTypesSeeder::class,
            HrmsChargeTypesSeeder::class,
            HrmsAttendanceTypesSeeder::class,
            HrmsRegularDeputationDesignationsSeeder::class,
            HrmsContractPsdpDesignationsSeeder::class,
            HrmsContractSppsDesignationsSeeder::class,
            HrmsResourcePersonDesignationSeeder::class,
            HrmsNavttcMasterDesignationsSeeder::class,
            HrmsDropDesignationLevelColumnSeeder::class, // drop legacy level (use payScaleGrade)
            HrmsDropEmployeeManagerIdSeeder::class, // drop legacy managerId (no reporting-manager concept)
            HrmsDropEmployeeTermColumnsSeeder::class, // drop term/extension snapshots (use dateOfRetirement + appointment_periods)
            HrmsDropEmployeeFirstLastNameSeeder::class, // drop firstName/lastName (use fullName only)
            HrmsRenameEmployeeUserIdToUidSeeder::class, // rename userId → uid (login.loginId)
            HrmsEmployeeServiceRecordsTableSeeder::class, // service records table (split from postings)
            HrmsLeaveTypesSeeder::class,
            HrmsSanctionedStrengthSeeder::class,

            // --- Employees (demo purge, then wireframe logins) ---
            // EmploymentTypeDemo removes employees not in its demo set; hierarchy/ESS logins must run after.
            HrmsEmploymentTypeDemoEmployeesSeeder::class,
            HrmsHierarchyDemoLoginSeeder::class,
            HrmsEmployeeDemoLoginSeeder::class,
            HrmsSampleEmployeesSeeder::class,
            HrmsMasterListEmployeesSeeder::class,
            HrmsEmployeeProfileDemoDataSeeder::class,
            HrmsEmployeeRecordDemoSeeder::class,

            // --- Module demos (need employees / org) ---
            HrmsRecruitmentDemoSeeder::class,
            HrmsKnowledgeHubDemoSeeder::class,
            HrmsLeaveBalancesBackfillSeeder::class,
            HrmsDemoLeaveRequestsSeeder::class,
            HrmsEssDemoDataSeeder::class,
        ] as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
