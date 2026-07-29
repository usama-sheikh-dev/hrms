<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove Budget Status fields from house requisitions (no longer on the UI).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DROP_COLUMNS = [
        'budgetAllocatedForTheFy',
        'reappropriation',
        'expenditure',
        'balance',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        $toDrop = array_values(array_filter(
            self::DROP_COLUMNS,
            fn (string $column): bool => Schema::hasColumn('hrms_employee_house_requisitions', $column),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table('hrms_employee_house_requisitions', function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        Schema::table('hrms_employee_house_requisitions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_house_requisitions', 'budgetAllocatedForTheFy')) {
                $table->decimal('budgetAllocatedForTheFy', 14, 2)->nullable()->after('amountPaidForThePeriod');
            }
            if (! Schema::hasColumn('hrms_employee_house_requisitions', 'reappropriation')) {
                $table->decimal('reappropriation', 14, 2)->nullable()->after('budgetAllocatedForTheFy');
            }
            if (! Schema::hasColumn('hrms_employee_house_requisitions', 'expenditure')) {
                $table->decimal('expenditure', 14, 2)->nullable()->after('reappropriation');
            }
            if (! Schema::hasColumn('hrms_employee_house_requisitions', 'balance')) {
                $table->decimal('balance', 14, 2)->nullable()->after('expenditure');
            }
        });
    }
};
