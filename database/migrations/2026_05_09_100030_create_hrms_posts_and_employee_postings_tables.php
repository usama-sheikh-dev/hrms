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
                $table->string('post_code', 50)->nullable();
                $table->foreignId('designation_id')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('pay_scale_id')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centre_id')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('section_id')
                    ->nullable()
                    ->constrained('hrms_departments')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('status', 50)->nullable();
                $table->string('quota_type', 50)->nullable();
                $table->date('sanctioned_date')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_employee_postings')) {
            Schema::create('hrms_employee_postings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('post_id')
                    ->nullable()
                    ->constrained('hrms_posts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('centre_id')
                    ->nullable()
                    ->constrained('hrms_centres')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('section_id')
                    ->nullable()
                    ->constrained('hrms_departments')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('appointment_mode_id')
                    ->nullable()
                    ->constrained('hrms_appointment_modes')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('actual_pay_scale_id')
                    ->nullable()
                    ->constrained('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('parent_org_id')
                    ->nullable()
                    ->constrained('hrms_external_depts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('sanctioned_designation', 255)->nullable();
                $table->string('working_as_designation', 255)->nullable();
                $table->date('date_from')->nullable();
                $table->date('date_to')->nullable();
                $table->boolean('is_current')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_postings');
        Schema::dropIfExists('hrms_posts');
    }
};
