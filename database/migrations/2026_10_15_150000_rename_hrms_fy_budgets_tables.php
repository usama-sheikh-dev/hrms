<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename hrms_fy_budgets → hrms_budgets and
 * hrms_fy_budget_reappropriations → hrms_budget_reappropriations.
 * Also renames FK column hrmsFyBudgetId → hrmsBudgetId when present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_fy_budgets') && ! Schema::hasTable('hrms_budgets')) {
            Schema::rename('hrms_fy_budgets', 'hrms_budgets');
        }

        if (Schema::hasTable('hrms_fy_budget_reappropriations') && ! Schema::hasTable('hrms_budget_reappropriations')) {
            Schema::rename('hrms_fy_budget_reappropriations', 'hrms_budget_reappropriations');
        }

        if (
            Schema::hasTable('hrms_budget_reappropriations')
            && Schema::hasColumn('hrms_budget_reappropriations', 'hrmsFyBudgetId')
            && ! Schema::hasColumn('hrms_budget_reappropriations', 'hrmsBudgetId')
        ) {
            try {
                Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                    $table->dropForeign('hrms_fy_budget_reapp_budget_fk');
                });
            } catch (\Throwable) {
                // FK may already be gone or named differently.
            }

            Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                $table->renameColumn('hrmsFyBudgetId', 'hrmsBudgetId');
            });

            try {
                Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                    $table->foreign('hrmsBudgetId', 'hrms_budget_reapp_budget_fk')
                        ->references('id')
                        ->on('hrms_budgets')
                        ->cascadeOnDelete();
                });
            } catch (\Throwable) {
                // ignore if already present
            }
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('hrms_budget_reappropriations')
            && Schema::hasColumn('hrms_budget_reappropriations', 'hrmsBudgetId')
            && ! Schema::hasColumn('hrms_budget_reappropriations', 'hrmsFyBudgetId')
        ) {
            try {
                Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                    $table->dropForeign('hrms_budget_reapp_budget_fk');
                });
            } catch (\Throwable) {
                // ignore
            }

            Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                $table->renameColumn('hrmsBudgetId', 'hrmsFyBudgetId');
            });

            try {
                Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                    $table->foreign('hrmsFyBudgetId', 'hrms_fy_budget_reapp_budget_fk')
                        ->references('id')
                        ->on(Schema::hasTable('hrms_budgets') ? 'hrms_budgets' : 'hrms_fy_budgets')
                        ->cascadeOnDelete();
                });
            } catch (\Throwable) {
                // ignore
            }
        }

        if (Schema::hasTable('hrms_budget_reappropriations') && ! Schema::hasTable('hrms_fy_budget_reappropriations')) {
            Schema::rename('hrms_budget_reappropriations', 'hrms_fy_budget_reappropriations');
        }

        if (Schema::hasTable('hrms_budgets') && ! Schema::hasTable('hrms_fy_budgets')) {
            Schema::rename('hrms_budgets', 'hrms_fy_budgets');
        }
    }
};
