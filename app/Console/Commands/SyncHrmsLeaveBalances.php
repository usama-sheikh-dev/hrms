<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveType;
use App\Services\Hrms\HrmsLeaveBalanceService;
use Database\Seeders\HrmsLeaveTypesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Creates / refreshes hrms_leave_balances for all current employees (active + isActive) for a calendar year.
 */
class SyncHrmsLeaveBalances extends Command
{
    protected $signature = 'hrms:leave:sync-balances
                            {--year= : Calendar year (default: current year)}
                            {--seed-types : Run HrmsLeaveTypesSeeder if leave types table is empty}';

    protected $description = 'Sync leave balance rows for all current HRMS employees (per leave type / year)';

    public function handle(HrmsLeaveBalanceService $balances): int
    {
        if (! Schema::hasTable('hrms_leave_balances') || ! Schema::hasTable('hrms_leave_types')) {
            $this->error('Leave tables are missing. Run migrations first.');

            return self::FAILURE;
        }

        if ($this->option('seed-types') || HrmsLeaveType::query()->doesntExist()) {
            $this->info('Seeding default leave types…');
            $this->call(HrmsLeaveTypesSeeder::class);
        }

        if (HrmsLeaveType::query()->where('status', 'active')->doesntExist()) {
            $this->error('No active leave types found. Run: php artisan db:seed --class=HrmsLeaveTypesSeeder');

            return self::FAILURE;
        }

        $year = (int) ($this->option('year') ?: now()->year);
        if ($year < 2000 || $year > 2100) {
            $this->error('Invalid year.');

            return self::FAILURE;
        }

        $count = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->count();

        $this->info("Syncing leave balances for {$count} current employee(s), year {$year}…");

        $balances->ensureBalancesForAllEmployeesYear($year);

        $this->info('Done. Each employee has one balance row per active leave type for that year.');

        return self::SUCCESS;
    }
}
