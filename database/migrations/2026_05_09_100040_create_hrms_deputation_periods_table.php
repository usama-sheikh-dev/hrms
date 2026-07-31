<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates legacy hrms_deputation_periods.
 *
 * Important: do NOT create hrms_employee_appointment_periods here.
 * That table FKs to hrms_employee_types (created 2026_05_19) and is built in
 * 2026_06_18_140000_create_hrms_employee_appointment_periods_table.
 *
 * Older copies of this migration wrongly created appointment_periods too early,
 * which fails with errno 150 on any DB where employee_types does not exist yet
 * (including team dump imports). MySQL DDL auto-commits, so a failed run can
 * leave a half-created appointment_periods table — cleaned up below / in June 18.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropIncompleteAppointmentPeriodsLeftover();

        if (Schema::hasTable('hrms_deputation_periods')) {
            return;
        }

        Schema::create('hrms_deputation_periods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('direction', 50)->nullable();
            $table->unsignedBigInteger('parent_org_id')->nullable();
            $table->unsignedBigInteger('borrowing_org_id')->nullable();
            $table->string('position_at_departure', 255)->nullable();
            $table->date('initial_period_from')->nullable();
            $table->date('initial_period_to')->nullable();
            $table->date('extended_period_from')->nullable();
            $table->date('extended_period_to')->nullable();
            $table->string('status', 50)->nullable();
            $table->timestamps();

            $table->foreign('employee_id', 'hrms_deputation_periods_employee_fk')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_deputation_periods');
    }

    /**
     * Remove half-created appointment_periods from the buggy earlier version of this file.
     * (Table exists, employeeId FK ok, but employeeTypeId FK never applied.)
     */
    private function dropIncompleteAppointmentPeriodsLeftover(): void
    {
        if (! Schema::hasTable('hrms_employee_appointment_periods')) {
            return;
        }

        $database = Schema::getConnection()->getDatabaseName();
        $hasTypeFk = DB::selectOne(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ?
               AND TABLE_NAME = ?
               AND CONSTRAINT_TYPE = ?
               AND CONSTRAINT_NAME IN (?, ?)
             LIMIT 1',
            [
                $database,
                'hrms_employee_appointment_periods',
                'FOREIGN KEY',
                'hrms_employee_appointment_periods_employeetypeid_foreign',
                'hrms_emp_appt_periods_emptype_fk',
            ]
        );

        if ($hasTypeFk) {
            return;
        }

        // Only drop if employee_types is missing or the emptype FK was never created.
        Schema::drop('hrms_employee_appointment_periods');
    }
};
