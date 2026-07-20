<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_house_requisitions')) {
            Schema::create('hrms_employee_house_requisitions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employeeId');
                $table->string('designationSnapshot', 255)->nullable();
                $table->string('payScaleSnapshot', 100)->nullable();
                $table->string('employmentTypeSnapshot', 100)->nullable();
                $table->string('remainingServicePeriod', 100)->nullable();
                $table->string('accommodationType', 30); // government_owned | hired
                // Government owned
                $table->string('allottedBy', 50)->nullable(); // estate_office | ptcl | etc
                $table->string('allottedAddress', 500)->nullable();
                $table->decimal('standardRentRate', 12, 2)->nullable();
                $table->date('paidFrom')->nullable();
                $table->date('paidTo')->nullable();
                $table->string('standardRentPaidPeriod', 100)->nullable();
                // Hired
                $table->string('hiringType', 50)->nullable(); // self | rented
                $table->string('ownerName', 255)->nullable();
                $table->string('hiredAddress', 500)->nullable();
                $table->unsignedTinyInteger('leasePeriodYears')->nullable();
                $table->date('leaseStartDate')->nullable();
                $table->date('leaseEndDate')->nullable();
                $table->decimal('hiringRate', 12, 2)->nullable();
                $table->date('hiringPaidFrom')->nullable();
                $table->date('hiringPaidTo')->nullable();
                $table->decimal('amountPaidForPeriod', 12, 2)->nullable();
                // Budget
                $table->decimal('budgetAllocated', 14, 2)->nullable();
                $table->decimal('reappropriation', 14, 2)->nullable();
                $table->decimal('expenditure', 14, 2)->nullable();
                $table->decimal('balance', 14, 2)->nullable();
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->foreign('employeeId')->references('id')->on('hrms_employees')->cascadeOnDelete();
                $table->index(['employeeId', 'accommodationType'], 'hrms_house_req_emp_type_idx');
            });
        }

        if (! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            Schema::create('hrms_employee_medical_reimbursements', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employeeId');
                $table->string('designationSnapshot', 255)->nullable();
                $table->string('payScaleSnapshot', 100)->nullable();
                $table->string('employmentTypeSnapshot', 100)->nullable();
                $table->decimal('reimbursementAmount', 12, 2);
                $table->date('dateOfSanction')->nullable();
                $table->string('natureOfTreatment', 30)->nullable(); // emergency | normal
                $table->decimal('budgetAllocated', 14, 2)->nullable();
                $table->decimal('reappropriation', 14, 2)->nullable();
                $table->decimal('expenditure', 14, 2)->nullable();
                $table->decimal('balance', 14, 2)->nullable();
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();

                $table->foreign('employeeId')->references('id')->on('hrms_employees')->cascadeOnDelete();
                $table->index(['employeeId', 'dateOfSanction'], 'hrms_med_reimb_emp_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_medical_reimbursements');
        Schema::dropIfExists('hrms_employee_house_requisitions');
    }
};
