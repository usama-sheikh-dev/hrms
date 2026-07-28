<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drops legacy hrms_employees.firstName / lastName (app uses fullName only).
 * Safe to re-run — other developers can run after pull:
 *   php artisan db:seed --class=HrmsDropEmployeeFirstLastNameSeeder
 * or via full DatabaseSeeder / migrate (migration also drops these columns).
 */
class HrmsDropEmployeeFirstLastNameSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $hasFirst = Schema::hasColumn('hrms_employees', 'firstName');
        $hasLast = Schema::hasColumn('hrms_employees', 'lastName');

        if (! $hasFirst && ! $hasLast) {
            $this->command?->info('HrmsDropEmployeeFirstLastNameSeeder: firstName/lastName already removed.');

            return;
        }

        if (Schema::hasColumn('hrms_employees', 'fullName') && ($hasFirst || $hasLast)) {
            $backfilled = DB::table('hrms_employees')
                ->where(function ($query): void {
                    $query->whereNull('fullName')->orWhere('fullName', '');
                })
                ->update([
                    'fullName' => DB::raw(
                        "TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, '')))"
                    ),
                ]);

            $this->command?->info("HrmsDropEmployeeFirstLastNameSeeder: backfilled fullName on {$backfilled} row(s).");
        }

        Schema::table('hrms_employees', function (Blueprint $table) use ($hasFirst, $hasLast): void {
            $drop = array_values(array_filter([
                $hasFirst ? 'firstName' : null,
                $hasLast ? 'lastName' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });

        $this->command?->info('HrmsDropEmployeeFirstLastNameSeeder: dropped hrms_employees.firstName / lastName.');
    }
}
