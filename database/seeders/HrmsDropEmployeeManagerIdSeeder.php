<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Drops legacy hrms_employees.managerId (reporting-manager concept not used in current HRMS).
 * Safe to re-run.
 */
class HrmsDropEmployeeManagerIdSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employees', 'managerId')) {
            $this->command?->info('HrmsDropEmployeeManagerIdSeeder: managerId column already removed.');

            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            try {
                $table->dropForeign(['managerId']);
            } catch (\Throwable) {
                // FK name may differ across environments; drop column next.
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'managerId')) {
                $table->dropColumn('managerId');
            }
        });

        $this->command?->info('HrmsDropEmployeeManagerIdSeeder: dropped hrms_employees.managerId.');
    }
}
