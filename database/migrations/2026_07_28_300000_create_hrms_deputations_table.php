<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated deputation records (unlinked from hrms_employee_appointment_periods).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_deputations')) {
            Schema::create('hrms_deputations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('parentOffice', 255)->nullable();
                $table->string('parentOfficeDesignation', 255)->nullable();
                $table->string('parentOfficePayScale', 100)->nullable();
                $table->string('occupationalGroupCtp', 255)->nullable();
                $table->date('dateOfEntryIntoGovtService')->nullable();
                $table->date('dateOfSuperannuation')->nullable();
                $table->unsignedTinyInteger('initialDeputationPeriodYears')->nullable();
                $table->date('dateOfJoiningInNavttc')->nullable();
                $table->date('dateOfCompletionOfDeputation')->nullable();
                $table->foreignId('deputationAgainstDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('payScaleInNavttc', 100)->nullable();
                $table->string('firstTimePostingInNavttc', 10)->nullable();
                $table->string('deputationTermNumber', 20)->nullable();
                $table->string('deputationFileNo', 100)->nullable();
                $table->unsignedTinyInteger('extensionFurtherPeriodYears')->nullable();
                $table->date('extendedWithEffectFrom')->nullable();
                $table->date('dateOfExpiryOfDeputation')->nullable();
                $table->string('status', 50)->default('active');
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->index(['employeeId', 'status']);
            });
        }

        $this->migrateLegacyAppointmentPeriods();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_deputations');
    }

    private function migrateLegacyAppointmentPeriods(): void
    {
        if (
            ! Schema::hasTable('hrms_employee_appointment_periods')
            || ! Schema::hasTable('hrms_deputations')
            || ! Schema::hasTable('hrms_employee_types')
        ) {
            return;
        }

        $deputationTypeId = DB::table('hrms_employee_types')
            ->where('code', 'deputation')
            ->value('id');

        if (! $deputationTypeId) {
            return;
        }

        $rows = DB::table('hrms_employee_appointment_periods')
            ->where('employeeTypeId', $deputationTypeId)
            ->orderBy('id')
            ->get();

        $now = now();
        $idsToDelete = [];

        foreach ($rows as $row) {
            $context = [];
            if (is_string($row->context ?? null) && $row->context !== '') {
                $decoded = json_decode($row->context, true);
                if (is_array($decoded)) {
                    $context = $decoded;
                }
            } elseif (is_array($row->context ?? null)) {
                $context = $row->context;
            }

            DB::table('hrms_deputations')->insert([
                'employeeId' => (int) $row->employeeId,
                'parentOfficeDesignation' => $context['positionAtDeparture'] ?? null,
                'dateOfJoiningInNavttc' => $row->periodFrom,
                'dateOfCompletionOfDeputation' => $row->periodTo,
                'extendedWithEffectFrom' => $row->extensionFrom,
                'dateOfExpiryOfDeputation' => $row->extensionTo,
                'status' => filled($row->status) ? (string) $row->status : 'active',
                'createdAt' => $row->createdAt ?? $now,
                'updatedAt' => $row->updatedAt ?? $now,
            ]);

            $idsToDelete[] = (int) $row->id;
        }

        if ($idsToDelete !== []) {
            DB::table('hrms_employee_appointment_periods')->whereIn('id', $idsToDelete)->delete();
        }
    }
};
