<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Budget settings for Medical Reimbursement / House Requisition.
 * Expenditure and balance are computed live from claim totals — not stored here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_budgets') || Schema::hasTable('hrms_fy_budgets')) {
            return;
        }

        Schema::create('hrms_budgets', function (Blueprint $table): void {
            $table->id();
            $table->enum('category', ['medical', 'house']);
            $table->date('startDate')->nullable();
            $table->date('endDate')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->boolean('isActive')->default(false);
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();

            $table->index(['category', 'isActive'], 'hrms_budgets_category_active_idx');
            $table->index(['category', 'startDate'], 'hrms_budgets_category_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_budgets');
        Schema::dropIfExists('hrms_fy_budgets');
    }
};
