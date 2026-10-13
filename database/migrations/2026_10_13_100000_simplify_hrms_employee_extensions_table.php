<?php

declare(strict_types=1);

/**
 * Extension history only: keep extensionFrom / extensionTo, add extensionMonths,
 * drop periodFrom / periodTo / context. Remove non-extension (initial-term) rows.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_extensions')) {
            return;
        }

        // Initial-term rows used period* + empty extension*; table is extensions-only now.
        DB::table('hrms_employee_extensions')
            ->whereNull('extensionFrom')
            ->whereNull('extensionTo')
            ->delete();

        Schema::table('hrms_employee_extensions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_extensions', 'extensionMonths')) {
                $table->unsignedSmallInteger('extensionMonths')->nullable()->after('extensionTo');
            }
        });

        $toDrop = array_values(array_filter(
            ['periodFrom', 'periodTo', 'context'],
            fn (string $column): bool => Schema::hasColumn('hrms_employee_extensions', $column),
        ));

        if ($toDrop !== []) {
            Schema::table('hrms_employee_extensions', function (Blueprint $table) use ($toDrop): void {
                $table->dropColumn($toDrop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_extensions')) {
            return;
        }

        Schema::table('hrms_employee_extensions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_extensions', 'periodFrom')) {
                $table->date('periodFrom')->nullable()->after('employeeTypeId');
            }
            if (! Schema::hasColumn('hrms_employee_extensions', 'periodTo')) {
                $table->date('periodTo')->nullable()->after('periodFrom');
            }
            if (! Schema::hasColumn('hrms_employee_extensions', 'context')) {
                $table->json('context')->nullable()->after('status');
            }
        });

        if (Schema::hasColumn('hrms_employee_extensions', 'extensionMonths')) {
            Schema::table('hrms_employee_extensions', function (Blueprint $table): void {
                $table->dropColumn('extensionMonths');
            });
        }
    }
};
