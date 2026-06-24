<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        Schema::table('hrms_employee_types', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employee_types', 'calculationBasis')) {
                $table->string('calculationBasis', 40)
                    ->nullable()
                    ->after('status')
                    ->comment('dob_retirement_age | joining_duration');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'retirementAgeYears')) {
                $table->unsignedTinyInteger('retirementAgeYears')->nullable()->after('calculationBasis');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'durationDays')) {
                $table->unsignedSmallInteger('durationDays')->nullable()->after('retirementAgeYears');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'durationMonths')) {
                $table->unsignedSmallInteger('durationMonths')->nullable()->after('durationDays');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'durationYears')) {
                $table->unsignedSmallInteger('durationYears')->nullable()->after('durationMonths');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'maxExtensionYears')) {
                $table->unsignedSmallInteger('maxExtensionYears')->nullable()->after('durationYears');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'isExtendable')) {
                $table->boolean('isExtendable')->default(false)->after('maxExtensionYears');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'durationLabel')) {
                $table->string('durationLabel', 255)->nullable()->after('isExtendable');
            }
            if (! Schema::hasColumn('hrms_employee_types', 'employeeTypeNotes')) {
                $table->text('employeeTypeNotes')->nullable()->after('durationLabel');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        Schema::table('hrms_employee_types', function (Blueprint $table) {
            $columns = [
                'calculationBasis',
                'retirementAgeYears',
                'durationDays',
                'durationMonths',
                'durationYears',
                'maxExtensionYears',
                'isExtendable',
                'durationLabel',
                'employeeTypeNotes',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('hrms_employee_types', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
