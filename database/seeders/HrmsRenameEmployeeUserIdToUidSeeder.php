<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Renames hrms_employees.userId → uid (FK to login.loginId).
 * Safe to re-run — other developers can run after pull:
 *   php artisan db:seed --class=HrmsRenameEmployeeUserIdToUidSeeder
 * or via migrate / full DatabaseSeeder.
 */
class HrmsRenameEmployeeUserIdToUidSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employees', 'userId')) {
            $this->command?->info('HrmsRenameEmployeeUserIdToUidSeeder: uid column already in place (userId absent).');

            return;
        }

        if (Schema::hasColumn('hrms_employees', 'uid')) {
            $this->command?->warn('HrmsRenameEmployeeUserIdToUidSeeder: both userId and uid exist — skipping rename.');

            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            try {
                $table->dropForeign(['userId']);
            } catch (\Throwable) {
                // FK name may differ across environments.
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->renameColumn('userId', 'uid');
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->foreign('uid')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        $this->command?->info('HrmsRenameEmployeeUserIdToUidSeeder: renamed hrms_employees.userId → uid.');
    }
}
