<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Allocation end date for Medical / House budgets.
 * Expenditure is computed within effectiveFrom–effectiveTo (not full FY alone).
 */
return new class extends Migration
{
    private function tableName(): ?string
    {
        if (Schema::hasTable('hrms_budgets')) {
            return 'hrms_budgets';
        }

        if (Schema::hasTable('hrms_fy_budgets')) {
            return 'hrms_fy_budgets';
        }

        return null;
    }

    public function up(): void
    {
        $tableName = $this->tableName();
        if ($tableName === null) {
            return;
        }

        // Newer installs already have endDate; only add legacy effectiveTo when needed.
        if (
            ! Schema::hasColumn($tableName, 'endDate')
            && ! Schema::hasColumn($tableName, 'effectiveTo')
        ) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $after = Schema::hasColumn($tableName, 'effectiveFrom')
                    ? 'effectiveFrom'
                    : (Schema::hasColumn($tableName, 'startDate') ? 'startDate' : 'category');
                $table->date('effectiveTo')->nullable()->after($after);
            });
        }

        try {
            if (Schema::hasColumn($tableName, 'effectiveTo')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->index(['category', 'effectiveTo'], $tableName.'_category_effective_to_idx');
                });
            }
        } catch (\Throwable) {
            // Index may already exist.
        }

        // Backfill: use Pakistan FY end when allocation end was never set.
        if (
            Schema::hasColumn($tableName, 'effectiveTo')
            && Schema::hasColumn($tableName, 'fyEndDate')
        ) {
            DB::table($tableName)
                ->whereNull('effectiveTo')
                ->whereNotNull('fyEndDate')
                ->update([
                    'effectiveTo' => DB::raw('fyEndDate'),
                ]);
        }
    }

    public function down(): void
    {
        $tableName = $this->tableName();
        if ($tableName === null) {
            return;
        }

        try {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropIndex($tableName.'_category_effective_to_idx');
            });
        } catch (\Throwable) {
            // ignore
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            if (Schema::hasColumn($tableName, 'effectiveTo')) {
                $table->dropColumn('effectiveTo');
            }
        });
    }
};
