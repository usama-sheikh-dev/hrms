<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            \Database\Seeders\SysRolesSeeder::class,
            \Database\Seeders\HrmsPermissionsSeeder::class,
            \Database\Seeders\HrmsOrgUnitsSeeder::class,
            \Database\Seeders\HrmsPortalRbacCleanupSeeder::class,
            \Database\Seeders\HrmsRbacIdMigrationSeeder::class,
            \Database\Seeders\HrmsEmployeeTypesSeeder::class,
            \Database\Seeders\HrmsQuotasSeeder::class,
            \Database\Seeders\PakistanDistrictsSeeder::class,
            \Database\Seeders\HrmsAccommodationTypesSeeder::class,
            \Database\Seeders\HrmsRegularDeputationDesignationsSeeder::class,
            \Database\Seeders\HrmsContractPsdpDesignationsSeeder::class,
            \Database\Seeders\HrmsContractSppsDesignationsSeeder::class,
            \Database\Seeders\HrmsResourcePersonDesignationSeeder::class,
            \Database\Seeders\HrmsLeaveTypesSeeder::class,
            \Database\Seeders\HrmsLeaveBalancesBackfillSeeder::class,
            \Database\Seeders\HrmsSanctionedStrengthSeeder::class,
        ] as $seeder) {
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
