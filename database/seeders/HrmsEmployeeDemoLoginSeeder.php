<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgHead;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * @deprecated Portal access is limited to 4 logins via {@see HrmsHierarchyDemoLoginSeeder}.
 * Kept as a no-op so old `db:seed --class=` calls do not recreate emp.* accounts.
 */
class HrmsEmployeeDemoLoginSeeder extends Seeder
{
    public const DEMO_PASSWORD = '11223344';

    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! HrmsOrgHead::query()->where('externalId', 'org-head')->exists()) {
            return;
        }

        // Ensure employee types exist for other demos; do not create emp.* logins.
        HrmsEmployeeType::query()->where('code', 'regular')->value('id');

        $this->command?->warn(
            'HrmsEmployeeDemoLoginSeeder skipped: HRMS systemId logins are limited to executive.director, director.general, AD1, AD2.'
        );
    }
}
