<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_charges')) {
            return;
        }

        Schema::create('hrms_employee_charges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId');
            $table->unsignedBigInteger('chargeTypeId');
            $table->unsignedBigInteger('designationId')->nullable();
            $table->string('officeScope', 40)->nullable();
            $table->unsignedBigInteger('placeOfPostingId')->nullable();
            $table->unsignedBigInteger('orgHeadId')->nullable();
            $table->unsignedBigInteger('orgRegionalOfficeId')->nullable();
            $table->unsignedBigInteger('orgSubOfficeId')->nullable();
            $table->unsignedBigInteger('orgWingId')->nullable();
            $table->unsignedBigInteger('directorId')->nullable();
            $table->unsignedBigInteger('deputyDirectorId')->nullable();
            $table->unsignedBigInteger('assistantDirectorId')->nullable();
            $table->date('startDate');
            $table->date('endDate')->nullable();
            $table->unsignedInteger('durationDays')->nullable();
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('employeeId')->references('id')->on('hrms_employees')->cascadeOnDelete();
            $table->foreign('chargeTypeId')->references('id')->on('hrms_charge_types')->restrictOnDelete();
            $table->foreign('designationId')->references('id')->on('hrms_designations')->nullOnDelete();
            $table->index(['employeeId', 'status']);
            $table->index(['employeeId', 'endDate']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_charges');
    }
};
