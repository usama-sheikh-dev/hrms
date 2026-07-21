<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            \Database\Seeders\SysRolesSeeder::class,
            \Database\Seeders\HrmsRolesSeeder::class,
            \Database\Seeders\HrmsPermissionsSeeder::class,
            \Database\Seeders\HrmsNavttcMasterDesignationsSeeder::class,
            \Database\Seeders\HrmsOrgUnitsSeeder::class,
            \Database\Seeders\HrmsRolePermissionsSeeder::class,
            \Database\Seeders\HrmsRbacIdMigrationSeeder::class,
            \Database\Seeders\HrmsEmployeeTypesSeeder::class,
            \Database\Seeders\HrmsPayScalesSeeder::class,
            \Database\Seeders\HrmsQuotasSeeder::class,
            \Database\Seeders\HrmsAccommodationTypesSeeder::class,
            \Database\Seeders\HrmsPositionsCatalogSeeder::class,
            \Database\Seeders\HrmsRegularDeputationDesignationsSeeder::class,
            \Database\Seeders\HrmsContractPsdpDesignationsSeeder::class,
            \Database\Seeders\HrmsContractSppsDesignationsSeeder::class,
            \Database\Seeders\HrmsResourcePersonDesignationSeeder::class,
            \Database\Seeders\HrmsLeaveTypesSeeder::class,
            \Database\Seeders\HrmsLeaveBalancesBackfillSeeder::class,
            \Database\Seeders\HrmsDemoLeaveRequestsSeeder::class,
            \Database\Seeders\HrmsHrLoginUserSeeder::class,
            \Database\Seeders\HrmsRecruitmentDemoSeeder::class,
            \Database\Seeders\HrmsHierarchyDemoLoginSeeder::class,
            \Database\Seeders\HrmsEmployeeDemoLoginSeeder::class,
            \Database\Seeders\HrmsEssDemoDataSeeder::class,
            \Database\Seeders\HrmsEmployeeProfileDemoDataSeeder::class,
            \Database\Seeders\HrmsEmployeeRecordDemoSeeder::class,
            \Database\Seeders\HrmsKnowledgeHubDemoSeeder::class,
            \Database\Seeders\HrmsSanctionedStrengthSeeder::class,
            \Database\Seeders\HrmsMasterListEmployeesSeeder::class,
            \Database\Seeders\HrmsEmploymentTypeDemoEmployeesSeeder::class,
        ] as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
