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
     *
     * Schema changes belong in migrations — not Drop*/Rename* seeders.
     */
    public function run(): void
    {
        foreach ([
            // --- Platform / RBAC foundation ---
            SysRolesSeeder::class,
            HrmsPermissionsSeeder::class, // stable permissionId 8001+
            HrmsOrgUnitsSeeder::class,
            HrmsPurgeTestOrgSectionsSeeder::class,
            HrmsPortalRbacCleanupSeeder::class, // includes HrmsRolesSeeder + HrmsRolePermissionsSeeder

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
            HrmsLeaveTypesSeeder::class,
            HrmsSanctionedStrengthSeeder::class,

            // --- Employees (demo purge, then wireframe logins) ---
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
