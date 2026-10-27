<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permanent audit history for the Employee → More → Promotion action.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_promotions')) {
            return;
        }

        Schema::create('hrms_employee_promotions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId');
            $table->date('promotionDate');
            $table->unsignedBigInteger('oldDesignationId')->nullable();
            $table->unsignedBigInteger('newDesignationId');
            $table->string('oldDesignationName', 255)->nullable();
            $table->string('newDesignationName', 255)->nullable();
            $table->unsignedBigInteger('oldPayScaleId')->nullable();
            $table->unsignedBigInteger('newPayScaleId')->nullable();
            $table->string('oldPayScaleName', 100)->nullable();
            $table->string('newPayScaleName', 100)->nullable();
            $table->unsignedBigInteger('closedPostingId')->nullable();
            $table->json('closedPostingSnapshot')->nullable();
            $table->json('closedChargesSnapshot')->nullable();
            $table->unsignedBigInteger('closedExtensionId')->nullable();
            $table->json('closedExtensionSnapshot')->nullable();
            $table->unsignedBigInteger('performedBy')->nullable();
            $table->timestamp('performedAt')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['employeeId', 'promotionDate'], 'hrms_emp_promotions_employee_date_idx');
            $table->foreign('employeeId', 'hrms_emp_promotions_employee_fk')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnDelete();
            $table->foreign('oldDesignationId', 'hrms_emp_promotions_old_desig_fk')
                ->references('id')
                ->on('hrms_designations')
                ->nullOnDelete();
            $table->foreign('newDesignationId', 'hrms_emp_promotions_new_desig_fk')
                ->references('id')
                ->on('hrms_designations')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_promotions');
    }
};
