<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leftover from a failed early create (MySQL DDL auto-commit): table exists but
        // employeeTypeId FK was never added because hrms_employee_types was missing.
        if (Schema::hasTable('hrms_employee_appointment_periods')
            && ! $this->hasEmployeeTypeForeignKey()
        ) {
            Schema::drop('hrms_employee_appointment_periods');
        }

        if (! Schema::hasTable('hrms_employee_appointment_periods')) {
            if (! Schema::hasTable('hrms_employee_types')) {
                throw new RuntimeException(
                    'hrms_employee_appointment_periods requires hrms_employee_types. '
                    .'Ensure 2026_05_19_100000_create_hrms_employee_types_table has run first.'
                );
            }

            $this->createAppointmentPeriodsTable();
        }

        if (! Schema::hasTable('hrms_deputation_periods')) {
            return;
        }

        $deputationTypeId = DB::table('hrms_employee_types')
            ->where('code', 'deputation')
            ->value('id');

        $rows = DB::table('hrms_deputation_periods')->orderBy('id')->get();

        foreach ($rows as $row) {
            $context = array_filter([
                'direction' => $row->direction ?? null,
                'parentOrgId' => $row->parentOrgId ?? $row->parent_org_id ?? null,
                'borrowingOrgId' => $row->borrowingOrgId ?? $row->borrowing_org_id ?? null,
                'positionAtDeparture' => $row->positionAtDeparture ?? $row->position_at_departure ?? null,
            ], static fn ($value): bool => $value !== null && $value !== '');

            DB::table('hrms_employee_appointment_periods')->insert([
                'employeeId' => $row->employeeId ?? $row->employee_id,
                'employeeTypeId' => $deputationTypeId,
                'periodFrom' => $row->periodFrom ?? $row->initialPeriodFrom ?? $row->initial_period_from ?? null,
                'periodTo' => $row->periodTo ?? $row->initialPeriodTo ?? $row->initial_period_to ?? null,
                'extensionFrom' => $row->extensionFrom ?? $row->extendedPeriodFrom ?? $row->extended_period_from ?? null,
                'extensionTo' => $row->extensionTo ?? $row->extendedPeriodTo ?? $row->extended_period_to ?? null,
                'status' => $row->status,
                'context' => $context === [] ? null : json_encode($context),
                'createdAt' => $row->createdAt ?? $row->created_at ?? now(),
                'updatedAt' => $row->updatedAt ?? $row->updated_at ?? now(),
            ]);
        }

        Schema::dropIfExists('hrms_deputation_periods');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_appointment_periods');
    }

    private function createAppointmentPeriodsTable(): void
    {
        Schema::create('hrms_employee_appointment_periods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId');
            $table->unsignedBigInteger('employeeTypeId')->nullable();
            $table->date('periodFrom')->nullable();
            $table->date('periodTo')->nullable();
            $table->date('extensionFrom')->nullable();
            $table->date('extensionTo')->nullable();
            $table->string('status', 50)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('employeeId', 'hrms_emp_appt_periods_employee_fk')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('employeeTypeId', 'hrms_emp_appt_periods_emptype_fk')
                ->references('id')
                ->on('hrms_employee_types')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    private function hasEmployeeTypeForeignKey(): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $row = DB::selectOne(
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

        return $row !== null;
    }
};
