<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Prefer {@see HrmsHierarchyDemoLoginSeeder} (`AD1` = AD-I).
 * Kept for manual legacy use only — not called from DatabaseSeeder.
 */
class HrmsHrLoginUserSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->command) {
            $this->command->warn(
                'HrmsHrLoginUserSeeder skipped: portal logins are limited to 4 accounts via HrmsHierarchyDemoLoginSeeder (AD1 / AD2).'
            );
        }
    }
}
