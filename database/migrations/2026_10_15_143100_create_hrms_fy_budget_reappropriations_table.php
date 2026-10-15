<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Positive-only re-appropriation top-ups linked to a Medical / House budget allocation.
 * Parent hrms_budgets.reappropriation is kept as a cached SUM of these rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('hrms_budget_reappropriations')
            || Schema::hasTable('hrms_fy_budget_reappropriations')
        ) {
            return;
        }

        $budgetTable = Schema::hasTable('hrms_budgets')
            ? 'hrms_budgets'
            : (Schema::hasTable('hrms_fy_budgets') ? 'hrms_fy_budgets' : null);

        if ($budgetTable === null) {
            return;
        }

        Schema::create('hrms_budget_reappropriations', function (Blueprint $table) use ($budgetTable): void {
            $table->id();
            $table->unsignedBigInteger('hrmsBudgetId');
            $table->decimal('amount', 14, 2);
            $table->date('startDate')->nullable();
            $table->string('remarks', 500)->nullable();
            $table->unsignedBigInteger('createdByUserId')->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();

            $table->foreign('hrmsBudgetId', 'hrms_budget_reapp_budget_fk')
                ->references('id')
                ->on($budgetTable)
                ->cascadeOnDelete();

            $table->index(['hrmsBudgetId'], 'hrms_budget_reapp_budget_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_budget_reappropriations');
        Schema::dropIfExists('hrms_fy_budget_reappropriations');
    }
};
