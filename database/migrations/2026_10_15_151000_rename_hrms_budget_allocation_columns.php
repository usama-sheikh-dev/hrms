<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Normalize allocation columns on hrms_budgets:
 * - budgetAllocatedForTheFy → amount
 * - effectiveFrom → startDate
 * - effectiveTo → endDate
 * - drop cached reappropriation (use hrms_budget_reappropriations only)
 *
 * Also rename reappropriation.effectiveFrom → startDate for consistency.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_budgets')) {
            Schema::table('hrms_budgets', function (Blueprint $table): void {
                if (
                    Schema::hasColumn('hrms_budgets', 'budgetAllocatedForTheFy')
                    && ! Schema::hasColumn('hrms_budgets', 'amount')
                ) {
                    $table->renameColumn('budgetAllocatedForTheFy', 'amount');
                }
            });

            if (
                Schema::hasColumn('hrms_budgets', 'effectiveFrom')
                && ! Schema::hasColumn('hrms_budgets', 'startDate')
            ) {
                Schema::table('hrms_budgets', function (Blueprint $table): void {
                    $table->renameColumn('effectiveFrom', 'startDate');
                });
            } elseif (
                Schema::hasColumn('hrms_budgets', 'effectiveFrom')
                && Schema::hasColumn('hrms_budgets', 'startDate')
            ) {
                Schema::table('hrms_budgets', function (Blueprint $table): void {
                    $table->dropColumn('effectiveFrom');
                });
            }

            if (
                Schema::hasColumn('hrms_budgets', 'effectiveTo')
                && ! Schema::hasColumn('hrms_budgets', 'endDate')
            ) {
                Schema::table('hrms_budgets', function (Blueprint $table): void {
                    $table->renameColumn('effectiveTo', 'endDate');
                });
            } elseif (
                Schema::hasColumn('hrms_budgets', 'effectiveTo')
                && Schema::hasColumn('hrms_budgets', 'endDate')
            ) {
                Schema::table('hrms_budgets', function (Blueprint $table): void {
                    $table->dropColumn('effectiveTo');
                });
            }

            if (Schema::hasColumn('hrms_budgets', 'reappropriation')) {
                Schema::table('hrms_budgets', function (Blueprint $table): void {
                    $table->dropColumn('reappropriation');
                });
            }
        }

        if (Schema::hasTable('hrms_budget_reappropriations')) {
            Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                if (
                    Schema::hasColumn('hrms_budget_reappropriations', 'effectiveFrom')
                    && ! Schema::hasColumn('hrms_budget_reappropriations', 'startDate')
                ) {
                    $table->renameColumn('effectiveFrom', 'startDate');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_budget_reappropriations')) {
            Schema::table('hrms_budget_reappropriations', function (Blueprint $table): void {
                if (
                    Schema::hasColumn('hrms_budget_reappropriations', 'startDate')
                    && ! Schema::hasColumn('hrms_budget_reappropriations', 'effectiveFrom')
                ) {
                    $table->renameColumn('startDate', 'effectiveFrom');
                }
            });
        }

        if (! Schema::hasTable('hrms_budgets')) {
            return;
        }

        if (! Schema::hasColumn('hrms_budgets', 'reappropriation')) {
            Schema::table('hrms_budgets', function (Blueprint $table): void {
                $table->decimal('reappropriation', 14, 2)->default(0)->after('amount');
            });
        }

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (
                Schema::hasColumn('hrms_budgets', 'endDate')
                && ! Schema::hasColumn('hrms_budgets', 'effectiveTo')
            ) {
                $table->renameColumn('endDate', 'effectiveTo');
            }
        });

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (
                Schema::hasColumn('hrms_budgets', 'startDate')
                && ! Schema::hasColumn('hrms_budgets', 'effectiveFrom')
            ) {
                $table->renameColumn('startDate', 'effectiveFrom');
            }
        });

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (
                Schema::hasColumn('hrms_budgets', 'amount')
                && ! Schema::hasColumn('hrms_budgets', 'budgetAllocatedForTheFy')
            ) {
                $table->renameColumn('amount', 'budgetAllocatedForTheFy');
            }
        });
    }
};
