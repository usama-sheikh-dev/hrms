<?php

declare(strict_types=1);

/**
 * Drop legacy term/extension snapshot columns from hrms_employees.
 * Use dateOfRetirement + hrms_employee_appointment_periods instead.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const COLUMNS = [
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

    public function up(): void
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
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'deputationExtensionYears')) {
                $table->unsignedTinyInteger('deputationExtensionYears')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationExtendedFrom')) {
                $table->date('deputationExtendedFrom')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'deputationExpiryDate')) {
                $table->date('deputationExpiryDate')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'initialContractPeriodMonths')) {
                $table->unsignedSmallInteger('initialContractPeriodMonths')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'contractInitialExpiryDate')) {
                $table->date('contractInitialExpiryDate')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExtensionMonths')) {
                $table->unsignedSmallInteger('contractExtensionMonths')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExtendedFrom')) {
                $table->date('contractExtendedFrom')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'contractExpiryDate')) {
                $table->date('contractExpiryDate')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'resourcePersonTermDays')) {
                $table->unsignedSmallInteger('resourcePersonTermDays')->nullable();
            }
            if (! Schema::hasColumn('hrms_employees', 'resourcePersonExpiryDate')) {
                $table->date('resourcePersonExpiryDate')->nullable();
            }
        });
    }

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
        } catch (\Throwable) {
            // Column set may differ mid-migration; drop still proceeds.
        }
    }
};
