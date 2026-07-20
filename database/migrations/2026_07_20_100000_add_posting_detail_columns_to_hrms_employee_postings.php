<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employee_postings', 'officeScope')) {
                $table->string('officeScope', 50)->nullable()->after('postingSlotId');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'designationId')) {
                $table->foreignId('designationId')
                    ->nullable()
                    ->after('officeScope')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'orgSectionId')) {
                $table->foreignId('orgSectionId')
                    ->nullable()
                    ->after('designationId')
                    ->constrained('hrms_org_sections')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'duration')) {
                $table->string('duration', 100)->nullable()->after('dateTo');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargeType')) {
                $table->string('chargeType', 50)->nullable()->after('duration');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargeDesignationId')) {
                $table->foreignId('chargeDesignationId')
                    ->nullable()
                    ->after('chargeType')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriod')) {
                $table->string('chargePeriod', 50)->nullable()->after('chargeDesignationId');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriodFrom')) {
                $table->date('chargePeriodFrom')->nullable()->after('chargePeriod');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargePeriodTo')) {
                $table->date('chargePeriodTo')->nullable()->after('chargePeriodFrom');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'chargeDuration')) {
                $table->string('chargeDuration', 100)->nullable()->after('chargePeriodTo');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'remarks')) {
                $table->text('remarks')->nullable()->after('chargeDuration');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            $dropForeign = [];
            foreach (['designationId', 'orgSectionId', 'chargeDesignationId'] as $column) {
                if (Schema::hasColumn('hrms_employee_postings', $column)) {
                    $dropForeign[] = $column;
                }
            }
            if ($dropForeign !== []) {
                $table->dropForeign($dropForeign);
            }

            $dropColumns = array_values(array_filter([
                Schema::hasColumn('hrms_employee_postings', 'officeScope') ? 'officeScope' : null,
                Schema::hasColumn('hrms_employee_postings', 'designationId') ? 'designationId' : null,
                Schema::hasColumn('hrms_employee_postings', 'orgSectionId') ? 'orgSectionId' : null,
                Schema::hasColumn('hrms_employee_postings', 'duration') ? 'duration' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargeType') ? 'chargeType' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargeDesignationId') ? 'chargeDesignationId' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargePeriod') ? 'chargePeriod' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargePeriodFrom') ? 'chargePeriodFrom' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargePeriodTo') ? 'chargePeriodTo' : null,
                Schema::hasColumn('hrms_employee_postings', 'chargeDuration') ? 'chargeDuration' : null,
                Schema::hasColumn('hrms_employee_postings', 'remarks') ? 'remarks' : null,
            ]));

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
