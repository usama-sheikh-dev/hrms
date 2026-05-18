<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_posts')) {
            Schema::create('hrms_posts', function (Blueprint $table) {
                $table->id();
                $table->string('postCode', 50)->nullable();
                $table->foreignId('designationId')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('payScaleId')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centreId')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('sectionId')
                    ->nullable()
                    ->constrained('hrms_departments')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('status', 50)->nullable();
                $table->string('quotaType', 50)->nullable();
                $table->date('sanctionedDate')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_employee_postings')) {
            Schema::create('hrms_employee_postings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('postId')
                    ->nullable()
                    ->constrained('hrms_posts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centreId')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('sectionId')
                    ->nullable()
                    ->constrained('hrms_departments')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('appointmentModeId')
                    ->nullable()
                    ->constrained('hrms_appointment_modes')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('actualPayScaleId')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('parentOrgId')
                    ->nullable()
                    ->constrained('hrms_external_depts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('sanctionedDesignation', 255)->nullable();
                $table->string('workingAsDesignation', 255)->nullable();
                $table->date('dateFrom')->nullable();
                $table->date('dateTo')->nullable();
                $table->boolean('isCurrent')->default(false);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_postings');
        Schema::dropIfExists('hrms_posts');
    }
};
