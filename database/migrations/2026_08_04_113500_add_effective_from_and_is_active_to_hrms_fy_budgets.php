<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single active budget per category (medical|house) with effective-from date.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_fy_budgets')) {
            return;
        }

        Schema::table('hrms_fy_budgets', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $table->date('effectiveFrom')->nullable()->after('fyEndDate');
            }
            if (! Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
                $table->boolean('isActive')->default(false)->after('reappropriation');
            }
        });

        // Drop unique category+fyKey so we can keep budget history / switch active rows.
        try {
            Schema::table('hrms_fy_budgets', function (Blueprint $table): void {
                $table->dropUnique('hrms_fy_budgets_category_fy_uq');
            });
        } catch (\Throwable) {
            // Index may already be gone or named differently.
        }

        try {
            Schema::table('hrms_fy_budgets', function (Blueprint $table): void {
                $table->index(['category', 'isActive'], 'hrms_fy_budgets_category_active_idx');
                $table->index(['category', 'effectiveFrom'], 'hrms_fy_budgets_category_effective_idx');
            });
        } catch (\Throwable) {
            // Indexes may already exist.
        }

        // Backfill existing rows: one active per category (latest id), effectiveFrom = fyStartDate.
        $rows = DB::table('hrms_fy_budgets')->orderBy('id')->get();
        $latestByCategory = [];
        foreach ($rows as $row) {
            if ($row->effectiveFrom === null && $row->fyStartDate !== null) {
                DB::table('hrms_fy_budgets')->where('id', $row->id)->update([
                    'effectiveFrom' => $row->fyStartDate,
                ]);
            }
            $latestByCategory[$row->category] = (int) $row->id;
        }

        DB::table('hrms_fy_budgets')->update(['isActive' => false]);
        foreach ($latestByCategory as $id) {
            DB::table('hrms_fy_budgets')->where('id', $id)->update(['isActive' => true]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_fy_budgets')) {
            return;
        }

        try {
            Schema::table('hrms_fy_budgets', function (Blueprint $table): void {
                $table->dropIndex('hrms_fy_budgets_category_active_idx');
                $table->dropIndex('hrms_fy_budgets_category_effective_idx');
            });
        } catch (\Throwable) {
            // ignore
        }

        Schema::table('hrms_fy_budgets', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
                $table->dropColumn('isActive');
            }
            if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $table->dropColumn('effectiveFrom');
            }
        });
    }
};
