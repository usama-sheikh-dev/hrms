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
                $table->foreignId('employee_id')
                    ->nullable()
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('candidate_name', 255)->nullable();
                $table->foreignId('current_pay_scale_id')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('parent_org_id')
                    ->nullable()
                    ->constrained('hrms_external_depts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('offered_post_id')
                    ->nullable()
                    ->constrained('hrms_posts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->date('date_of_requisition')->nullable();
                $table->date('date_of_joining')->nullable();
                $table->string('status', 50)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_contracts')) {
            Schema::create('hrms_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('project_id')
                    ->nullable()
                    ->constrained('hrms_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centre_id')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('appointment_mode_id')
                    ->nullable()
                    ->constrained('hrms_appointment_modes')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('designation_id')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->date('contract_from')->nullable();
                $table->date('contract_to')->nullable();
                $table->decimal('remuneration_rate', 12, 2)->nullable();
                $table->string('remuneration_type', 50)->nullable();
                $table->unsignedInteger('total_days')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_contracts');
        Schema::dropIfExists('hrms_requisitions');
    }
};
