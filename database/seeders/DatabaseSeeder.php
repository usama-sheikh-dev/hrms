<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Full HRMS seed path for `php artisan db:seed` / `migrate:fresh --seed`.
     *
     * Seeds RBAC, organogram, and reference catalogs only.
     */
    public function run(): void
    {
        $this->callSeeders([
            // --- Platform / RBAC foundation ---
            HrmsPermissionsSeeder::class, // stable permissionId 8001+
            HrmsOrgUnitsSeeder::class,
            HrmsPortalRbacCleanupSeeder::class, // includes HrmsRolesSeeder + HrmsRolePermissionsSeeder
            HrmsPortalUsersSeeder::class, // portal logins + sys_user_roles (2× Admin + Director/AD-I/AD-II/Employee)

            // --- Reference catalogs ---
            HrmsOfficesSeeder::class,
            HrmsEmployeeTypesSeeder::class,
            HrmsPayScalesSeeder::class,
            HrmsOrgTypesSeeder::class,
            HrmsOrgDepartmentsSeeder::class,
            HrmsQuotasSeeder::class,
            HrmsInactiveReasonsSeeder::class,
            HrmsQualificationsSeeder::class,
            PakistanDistrictsSeeder::class,
            GilgitBaltistanDistrictsSeeder::class,
            HrmsAccommodationTypesSeeder::class,
            HrmsChargeTypesSeeder::class,
            HrmsAttendanceTypesSeeder::class,
            HrmsProjectsSeeder::class,
            HrmsRegularDeputationDesignationsSeeder::class,
            HrmsShortTermDesignationsSeeder::class,
            HrmsContractProjectDesignationsSeeder::class,
            HrmsResourcePersonDesignationSeeder::class,
            HrmsLeaveTypesSeeder::class,
            HrmsSanctionedStrengthCatalogSeeder::class,
            HrmsSanctionedStrengthSeeder::class,
            HrmsLeaveBalancesBackfillSeeder::class,

            // Normalize display codes to PREFIX-#### (skips semantic catalogs).
            HrmsStandardizeCodesSeeder::class,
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
