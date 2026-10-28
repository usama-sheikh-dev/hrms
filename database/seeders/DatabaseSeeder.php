<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Final HRMS seed path for `php artisan db:seed` / `migrate:fresh --seed`.
     *
     * RBAC bootstrap + lookup catalogs only.
     * Settings-creatable data (pay scales, designations, departments, projects,
     * quotas, organogram, sanctioned strengths) is created via Settings UI.
     */
    public function run(): void
    {
        $this->callSeeders([
            // --- RBAC / portal access ---
            HrmsPermissionsSeeder::class,
            HrmsRolesSeeder::class,
            HrmsRolePermissionsSeeder::class,
            HrmsPortalUsersSeeder::class,
            HrmsPortalAccessSeeder::class,

            // --- Lookup catalogs ---
            HrmsOfficesSeeder::class,
            HrmsEmployeeTypesSeeder::class,
            HrmsOrgTypesSeeder::class,
            HrmsInactiveReasonsSeeder::class,
            HrmsQualificationsSeeder::class,
            HrmsRelationshipsSeeder::class,
            HrmsAccommodationTypesSeeder::class,
            HrmsAccommodationAllottedBySeeder::class,
            HrmsHiringTypesSeeder::class,
            HrmsJobAppointmentModesSeeder::class,
            HrmsJobExperienceLevelsSeeder::class,
            HrmsKnowledgeArticleCategoriesSeeder::class,
            HrmsChargeTypesSeeder::class,
            HrmsPenaltyCatalogSeeder::class,
            HrmsDeathCauseSeeder::class,
            HrmsAttendanceTypesSeeder::class,
            HrmsLeaveTypesSeeder::class,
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
