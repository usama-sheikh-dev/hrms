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
                $table->unsignedTinyInteger('numericGrade')->nullable();
                $table->string('scaleType', 50)->nullable()->comment('BPS, SPS, etc.');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_appointment_modes')) {
            Schema::create('hrms_appointment_modes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('label', 150);
                $table->boolean('isActive')->default(true);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_leave_paytypes')) {
            Schema::create('hrms_leave_paytypes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('label', 150);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_external_depts')) {
            Schema::create('hrms_external_depts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('abbreviation', 50)->nullable();
                $table->string('orgType', 100)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_centres')) {
            Schema::create('hrms_centres', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('name', 150);
                $table->string('type', 50)->nullable()->comment('HQ, RO, sub-office');
                $table->integer('provinceId')->nullable();
                $table->boolean('isActive')->default(true);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('provinceId')
                    ->references('provinceId')
                    ->on('tbl_ref_province')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_projects')) {
            Schema::create('hrms_projects', function (Blueprint $table) {
                $table->id();
                $table->string('projectCode', 50)->nullable();
                $table->string('projectName', 255);
                $table->date('startDate')->nullable();
                $table->date('endDate')->nullable();
                $table->string('status', 50)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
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
