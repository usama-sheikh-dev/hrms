<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Support\HrmsEmployeeDemoProfileData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill CNIC, DOB, address, and other profile fields for demo employees.
 */
class HrmsEmployeeProfileDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $updated = 0;

        HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('id')
            ->each(function (HrmsEmployee $employee) use (&$updated): void {
                $fields = HrmsEmployeeDemoProfileData::applyMissing($employee);
                if ($fields !== []) {
                    $updated++;
                }
            });

        if ($this->command) {
            $this->command->info("HrmsEmployeeProfileDemoDataSeeder: updated {$updated} employee profile(s).");
        }
    }
}
