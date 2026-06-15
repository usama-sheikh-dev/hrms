<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            \Database\Seeders\LegalEntityTypeSeeder::class,
            \Database\Seeders\OwnershipStatusSeeder::class,
            \Database\Seeders\IssuingAuthoritySeeder::class,
            \Database\Seeders\ApplicationTypeSeeder::class,
            \Database\Seeders\EvaluationRubricSeeder::class,
            \Database\Seeders\JobSeeder::class,
            \Database\Seeders\SysRolesSeeder::class,
            \Database\Seeders\AmsLoginUsersSeeder::class,
            \Database\Seeders\AmsPermissionsSeeder::class,
            \Database\Seeders\AmsRolePermissionsSeeder::class,
            \Database\Seeders\AmsUserRolesSeeder::class,
            \Database\Seeders\HrmsRolesSeeder::class,
            \Database\Seeders\HrmsPermissionsSeeder::class,
            \Database\Seeders\HrmsNavttcMasterDesignationsSeeder::class,
            \Database\Seeders\HrmsOrgUnitsSeeder::class,
            \Database\Seeders\HrmsRolePermissionsSeeder::class,
            \Database\Seeders\HrmsRbacIdMigrationSeeder::class,
            \Database\Seeders\HrmsEmployeeTypesSeeder::class,
            \Database\Seeders\HrmsLeaveTypesSeeder::class,
            \Database\Seeders\HrmsLeaveBalancesBackfillSeeder::class,
            \Database\Seeders\HrmsDemoLeaveRequestsSeeder::class,
            \Database\Seeders\HrmsHrLoginUserSeeder::class,
            \Database\Seeders\HrmsOnboardingTasksSeeder::class,
            \Database\Seeders\HrmsRecruitmentDemoSeeder::class,
            \Database\Seeders\HrmsTrainingDemoSeeder::class,
            \Database\Seeders\HrmsHierarchyDemoLoginSeeder::class,
            \Database\Seeders\HrmsEmployeeDemoLoginSeeder::class,
            \Database\Seeders\HrmsEssDemoDataSeeder::class,
            \Database\Seeders\HrmsEmployeeProfileDemoDataSeeder::class,
            \Database\Seeders\HrmsEssTrainingCatalogueSeeder::class,
            \Database\Seeders\HrmsKnowledgeHubDemoSeeder::class,
            \Database\Seeders\HrmsSanctionedStrengthSeeder::class,
            \Database\Seeders\HrmsMasterListEmployeesSeeder::class,
        ] as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
