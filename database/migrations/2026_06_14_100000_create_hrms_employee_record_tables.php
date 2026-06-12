<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_training_records')) {
            Schema::create('hrms_employee_training_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('title', 255);
                $table->string('provider', 255)->nullable();
                $table->string('trainingType', 100)->nullable();
                $table->date('startDate')->nullable();
                $table->date('endDate')->nullable();
                $table->string('duration', 100)->nullable();
                $table->string('certificatePath', 500)->nullable();
                $table->string('status', 50)->default('completed');
                $table->text('notes')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            Schema::create('hrms_employee_disciplinary_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('actionType', 100);
                $table->date('incidentDate')->nullable();
                $table->date('actionDate')->nullable();
                $table->string('orderReference', 150)->nullable();
                $table->string('severity', 50)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 50)->default('active');
                $table->text('remarks')->nullable();
                $table->string('documentPath', 500)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_employee_inter_transfers')) {
            Schema::create('hrms_employee_inter_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('fromRegionalOfficeId')->nullable();
                $table->unsignedBigInteger('toRegionalOfficeId')->nullable();
                $table->foreignId('fromDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('toDesignationId')
                    ->nullable()
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('orderNumber', 100)->nullable();
                $table->date('orderDate')->nullable();
                $table->date('effectiveDate')->nullable();
                $table->text('reason')->nullable();
                $table->string('status', 50)->default('pending');
                $table->text('remarks')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_inter_transfers');
        Schema::dropIfExists('hrms_employee_disciplinary_actions');
        Schema::dropIfExists('hrms_employee_training_records');
    }
};
