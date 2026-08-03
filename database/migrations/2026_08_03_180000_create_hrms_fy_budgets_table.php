<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FY-level budget settings for Medical Reimbursement / House Requisition.
 * Expenditure and balance are computed live from claim totals — not stored here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_fy_budgets')) {
            return;
        }

        Schema::create('hrms_fy_budgets', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40); // medical | house
            $table->string('fyKey', 16); // e.g. 2025-26
            $table->date('fyStartDate');
            $table->date('fyEndDate');
            $table->decimal('budgetAllocatedForTheFy', 14, 2)->default(0);
            $table->decimal('reappropriation', 14, 2)->default(0);
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();

            $table->unique(['category', 'fyKey'], 'hrms_fy_budgets_category_fy_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_fy_budgets');
    }
};
