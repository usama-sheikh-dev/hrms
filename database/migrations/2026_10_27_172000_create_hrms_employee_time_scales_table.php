<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Time Scale: employee keeps designation/seat but is paid on a higher BPS.
 * History in hrms_employee_time_scales; current grant on hrms_employees.timeScalePayScaleId.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_time_scales')) {
            Schema::create('hrms_employee_time_scales', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employeeId');
                $table->date('effectiveDate');
                $table->unsignedBigInteger('designationId')->nullable();
                $table->unsignedBigInteger('oldPayScaleId')->nullable();
                $table->unsignedBigInteger('newPayScaleId');
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('performedBy')->nullable();
                $table->timestamp('performedAt')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['employeeId', 'effectiveDate'], 'hrms_emp_time_scales_employee_date_idx');
                $table->foreign('employeeId', 'hrms_emp_time_scales_employee_fk')
                    ->references('id')
                    ->on('hrms_employees')
                    ->cascadeOnDelete();
                $table->foreign('designationId', 'hrms_emp_time_scales_desig_fk')
                    ->references('id')
                    ->on('hrms_designations')
                    ->nullOnDelete();
                $table->foreign('oldPayScaleId', 'hrms_emp_time_scales_old_ps_fk')
                    ->references('id')
                    ->on('hrms_pay_scales')
                    ->nullOnDelete();
                $table->foreign('newPayScaleId', 'hrms_emp_time_scales_new_ps_fk')
                    ->references('id')
                    ->on('hrms_pay_scales')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('hrms_employees') && ! Schema::hasColumn('hrms_employees', 'timeScalePayScaleId')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->unsignedBigInteger('timeScalePayScaleId')
                    ->nullable()
                    ->after('designationId');

                $table->foreign('timeScalePayScaleId', 'hrms_employees_timescale_ps_fk')
                    ->references('id')
                    ->on('hrms_pay_scales')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'timeScalePayScaleId')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->dropForeign('hrms_employees_timescale_ps_fk');
                $table->dropColumn('timeScalePayScaleId');
            });
        }

        Schema::dropIfExists('hrms_employee_time_scales');
    }
};
