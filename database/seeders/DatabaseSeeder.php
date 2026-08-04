<?php

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Full HRMS seed path for `php artisan db:seed` / `migrate:fresh --seed`.
     *
     * Order matters:
     * 1) RBAC + reference catalogs
     * 2) Exactly 4 portal logins + linked employees (ED, DG, AD1, AD2)
     * 3) Light module samples attached to those accounts
     *
     * Extra employee demo seeders (employment-type, sample, master-list, etc.)
     * are intentionally excluded — run them manually only if needed.
     */
    public function run(): void
    {
        $this->callSeeders([
            // --- Platform / RBAC foundation ---
            SysRolesSeeder::class,
            HrmsPermissionsSeeder::class, // stable permissionId 8001+
            HrmsOrgUnitsSeeder::class,
            HrmsPurgeTestOrgSectionsSeeder::class,
            HrmsPortalRbacCleanupSeeder::class, // includes HrmsRolesSeeder + HrmsRolePermissionsSeeder

            // --- Reference catalogs ---
            HrmsEmployeeTypesSeeder::class,
            HrmsQuotasSeeder::class,
            HrmsInactiveReasonsSeeder::class,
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
        ]);

        // Only 4 portal employees — purges other demo employee/login rows.
        HrmsEmployee::$skipDesignationPlacementValidation = true;
        try {
            $this->callSeeders([
                HrmsHierarchyDemoLoginSeeder::class,
            ]);
        } finally {
            HrmsEmployee::$skipDesignationPlacementValidation = false;
        }

        $this->callSeeders([
            HrmsRecruitmentDemoSeeder::class,
            HrmsKnowledgeHubDemoSeeder::class,
            HrmsLeaveBalancesBackfillSeeder::class,
            HrmsEssDemoDataSeeder::class, // sample leave/attendance for AD1 only
        ]);
    }

    /**
     * @param  list<class-string<Seeder>>  $seeders
     */
    private function callSeeders(array $seeders): void
    {
        foreach ($seeders as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
