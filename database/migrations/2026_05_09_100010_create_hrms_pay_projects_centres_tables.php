<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            Schema::create('hrms_pay_scales', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('label', 150);
                $table->unsignedTinyInteger('numeric_grade')->nullable();
                $table->string('scale_type', 50)->nullable()->comment('BPS, SPS, etc.');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_appointment_modes')) {
            Schema::create('hrms_appointment_modes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('label', 150);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_leave_paytypes')) {
            Schema::create('hrms_leave_paytypes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('label', 150);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_external_depts')) {
            Schema::create('hrms_external_depts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('abbreviation', 50)->nullable();
                $table->string('org_type', 100)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hrms_centres')) {
            Schema::create('hrms_centres', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('name', 150);
                $table->string('type', 50)->nullable()->comment('HQ, RO, sub-office');
                $table->integer('province_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('province_id')
                    ->references('provinceId')
                    ->on('tbl_ref_province')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_projects')) {
            Schema::create('hrms_projects', function (Blueprint $table) {
                $table->id();
                $table->string('project_code', 50)->nullable();
                $table->string('project_name', 255);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 50)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_projects');
        Schema::dropIfExists('hrms_centres');
        Schema::dropIfExists('hrms_external_depts');
        Schema::dropIfExists('hrms_leave_paytypes');
        Schema::dropIfExists('hrms_appointment_modes');
        Schema::dropIfExists('hrms_pay_scales');
    }
};
