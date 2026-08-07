<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\HrmsDesignationOrgForeignKeys;
use Illuminate\Database\Seeder;

/**
 * Makes designation seeders safe on teammate machines that still have legacy
 * hrms_designations → hrms_org_units foreign keys (pre-repoint migration).
 */
class HrmsEnsureDesignationOrgForeignKeysSeeder extends Seeder
{
    public function run(): void
    {
        if (HrmsDesignationOrgForeignKeys::alreadyPointsToTierTables()) {
            return;
        }

        if (HrmsDesignationOrgForeignKeys::ensureTierForeignKeys()) {
            $this->command?->info('Repointed hrms_designations org FKs to organogram tier tables.');
        }
    }
}
