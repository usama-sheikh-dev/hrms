<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drops legacy term/extension snapshot columns from hrms_employees.
 * Current end date lives on dateOfRetirement; history in appointment_periods.
 * Safe to re-run.
 */
class HrmsDropEmployeeTermColumnsSeeder extends Seeder
{
    /** @var list<string> */
    public const COLUMNS = [
        'deputationExtensionYears',
        'deputationExtendedFrom',
        'deputationExpiryDate',
        'initialContractPeriodMonths',
        'contractInitialExpiryDate',
        'contractExtensionMonths',
        'contractExtendedFrom',
        'contractExpiryDate',
        'resourcePersonTermDays',
        'resourcePersonExpiryDate',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $this->backfillDateOfRetirement();

        $toDrop = array_values(array_filter(
            self::COLUMNS,
            fn (string $column): bool => Schema::hasColumn('hrms_employees', $column),
        ));

        if ($toDrop === []) {
            $this->command?->info('HrmsDropEmployeeTermColumnsSeeder: term/extension columns already removed.');

            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });

        $this->command?->info('HrmsDropEmployeeTermColumnsSeeder: dropped '.implode(', ', $toDrop).'.');
    }

    /**
     * Prefer type-specific expiry over leaving only superannuation on dateOfRetirement.
     */
    private function backfillDateOfRetirement(): void
    {
        if (! Schema::hasColumn('hrms_employees', 'dateOfRetirement')) {
            return;
        }

        $cases = [];
        $whereParts = ['`dateOfRetirement` IS NULL'];

        foreach ([
            'contractExpiryDate',
            'contractInitialExpiryDate',
            'deputationExpiryDate',
            'deputationCompletionDate',
            'resourcePersonExpiryDate',
        ] as $column) {
            if (! Schema::hasColumn('hrms_employees', $column)) {
                continue;
            }
            $cases[] = 'WHEN `'.$column.'` IS NOT NULL THEN `'.$column.'`';
            if ($column !== 'deputationCompletionDate') {
                $whereParts[] = '`'.$column.'` IS NOT NULL';
            }
        }

        if ($cases === []) {
            return;
        }

        try {
            DB::statement(
                'UPDATE `hrms_employees` SET `dateOfRetirement` = CASE '
                .implode(' ', $cases)
                .' ELSE `dateOfRetirement` END WHERE '.implode(' OR ', $whereParts)
            );
        } catch (\Throwable $e) {
            $this->command?->warn('HrmsDropEmployeeTermColumnsSeeder: backfill skipped ('.$e->getMessage().').');
        }
    }
}
