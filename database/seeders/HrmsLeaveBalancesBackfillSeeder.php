<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Hrms\HrmsLeaveBalanceService;
use Illuminate\Database\Seeder;

/**
 * Ensures every current employee (isActive + status active) has hrms_leave_balances rows for the current calendar year.
 */
class HrmsLeaveBalancesBackfillSeeder extends Seeder
{
    public function run(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('hrms_leave_balances')) {
            return;
        }

        $year = (int) now()->year;
        app(HrmsLeaveBalanceService::class)->ensureBalancesForAllEmployeesYear($year);
    }
}
