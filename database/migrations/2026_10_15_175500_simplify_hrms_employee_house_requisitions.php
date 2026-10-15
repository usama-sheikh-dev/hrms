<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * House requisition claims: drop employee snapshot columns.
 * Identity / remaining period live on the employee (shown in the page header).
 */
return new class extends Migration
{
    private const TABLE = 'hrms_employee_house_requisitions';

    /** @var list<string> */
    private const DROP_COLUMNS = [
        'nameOfEmployee',
        'designation',
        'payScaleGrade',
        'employmentType',
    ];

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        $toDrop = array_values(array_filter(
            self::DROP_COLUMNS,
            fn (string $column): bool => Schema::hasColumn(self::TABLE, $column),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($toDrop): void {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table): void {
            if (! Schema::hasColumn(self::TABLE, 'nameOfEmployee')) {
                $table->string('nameOfEmployee', 200)->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn(self::TABLE, 'designation')) {
                $table->string('designation', 255)->nullable()->after('nameOfEmployee');
            }
            if (! Schema::hasColumn(self::TABLE, 'payScaleGrade')) {
                $table->string('payScaleGrade', 100)->nullable()->after('designation');
            }
            if (! Schema::hasColumn(self::TABLE, 'employmentType')) {
                $table->string('employmentType', 100)->nullable()->after('payScaleGrade');
            }
        });
    }
};
