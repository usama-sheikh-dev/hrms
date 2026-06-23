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
        if (! Schema::hasTable('hrms_employee_appointment_periods')) {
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
                'parentOrgId' => $row->parentOrgId ?? null,
                'borrowingOrgId' => $row->borrowingOrgId ?? null,
                'positionAtDeparture' => $row->positionAtDeparture ?? null,
            ], static fn ($value): bool => $value !== null && $value !== '');

            DB::table('hrms_employee_appointment_periods')->insert([
                'employeeId' => $row->employeeId,
                'employeeTypeId' => $deputationTypeId,
                'periodFrom' => $row->initialPeriodFrom,
                'periodTo' => $row->initialPeriodTo,
                'extensionFrom' => $row->extendedPeriodFrom,
                'extensionTo' => $row->extendedPeriodTo,
                'status' => $row->status,
                'context' => $context === [] ? null : json_encode($context),
                'createdAt' => $row->createdAt ?? now(),
                'updatedAt' => $row->updatedAt ?? now(),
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
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('employeeTypeId')
                ->nullable()
                ->constrained('hrms_employee_types')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->date('periodFrom')->nullable();
            $table->date('periodTo')->nullable();
            $table->date('extensionFrom')->nullable();
            $table->date('extensionTo')->nullable();
            $table->string('status', 50)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });
    }
};
