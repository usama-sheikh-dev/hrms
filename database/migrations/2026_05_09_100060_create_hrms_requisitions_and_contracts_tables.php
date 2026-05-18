<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_requisitions')) {
            Schema::create('hrms_requisitions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->nullable()
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('candidateName', 255)->nullable();
                $table->foreignId('currentPayScaleId')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('parentOrgId')
                    ->nullable()
                    ->constrained('hrms_external_depts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('offeredPostId')
                    ->nullable()
                    ->constrained('hrms_posts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->date('dateOfRequisition')->nullable();
                $table->date('dateOfJoining')->nullable();
                $table->string('status', 50)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_contracts')) {
            Schema::create('hrms_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('projectId')
                    ->nullable()
                    ->constrained('hrms_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centreId')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('appointmentModeId')
                    ->nullable()
                    ->constrained('hrms_appointment_modes')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('designationId')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->date('contractFrom')->nullable();
                $table->date('contractTo')->nullable();
                $table->decimal('remunerationRate', 12, 2)->nullable();
                $table->string('remunerationType', 50)->nullable();
                $table->unsignedInteger('totalDays')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_contracts');
        Schema::dropIfExists('hrms_requisitions');
    }
};
