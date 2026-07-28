<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Drops legacy hrms_designations.level (duplicate of payScaleGrade).
 * Safe to re-run.
 */
class HrmsDropDesignationLevelColumnSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        if (! Schema::hasColumn('hrms_designations', 'level')) {
            $this->command?->info('HrmsDropDesignationLevelColumnSeeder: level column already removed.');

            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->dropColumn('level');
        });

        $this->command?->info('HrmsDropDesignationLevelColumnSeeder: dropped hrms_designations.level.');
    }
}
