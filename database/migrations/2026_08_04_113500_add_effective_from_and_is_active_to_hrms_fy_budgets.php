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

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            // Newer installs already have startDate; only add legacy effectiveFrom when needed.
            if (
                ! Schema::hasColumn($tableName, 'startDate')
                && ! Schema::hasColumn($tableName, 'effectiveFrom')
            ) {
                $after = Schema::hasColumn($tableName, 'fyEndDate') ? 'fyEndDate' : 'category';
                $table->date('effectiveFrom')->nullable()->after($after);
            }
            if (! Schema::hasColumn($tableName, 'isActive')) {
                $after = Schema::hasColumn($tableName, 'reappropriation')
                    ? 'reappropriation'
                    : (Schema::hasColumn($tableName, 'amount') ? 'amount' : 'category');
                $table->boolean('isActive')->default(false)->after($after);
            }
        });

        // Drop unique category+fyKey so we can keep budget history / switch active rows.
        foreach (['hrms_budgets_category_fy_uq', 'hrms_fy_budgets_category_fy_uq'] as $unique) {
            try {
                Schema::table($tableName, function (Blueprint $table) use ($unique): void {
                    $table->dropUnique($unique);
                });
            } catch (\Throwable) {
                // Index may already be gone or named differently.
            }
        }

        try {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->index(['category', 'isActive'], $tableName.'_category_active_idx');
                $table->index(['category', 'effectiveFrom'], $tableName.'_category_effective_idx');
            });
        } catch (\Throwable) {
            // Indexes may already exist.
        }

        // Backfill existing rows: one active per category (latest id).
        $rows = DB::table($tableName)->orderBy('id')->get();
        $latestByCategory = [];
        $hasEffectiveFrom = Schema::hasColumn($tableName, 'effectiveFrom');
        $hasFyStart = Schema::hasColumn($tableName, 'fyStartDate');
        foreach ($rows as $row) {
            if (
                $hasEffectiveFrom
                && $hasFyStart
                && ($row->effectiveFrom ?? null) === null
                && ($row->fyStartDate ?? null) !== null
            ) {
                DB::table($tableName)->where('id', $row->id)->update([
                    'effectiveFrom' => $row->fyStartDate,
                ]);
            }
            $latestByCategory[$row->category] = (int) $row->id;
        }

        DB::table($tableName)->update(['isActive' => false]);
        foreach ($latestByCategory as $id) {
            DB::table($tableName)->where('id', $id)->update(['isActive' => true]);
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
                $table->dropIndex($tableName.'_category_active_idx');
                $table->dropIndex($tableName.'_category_effective_idx');
            });
        } catch (\Throwable) {
            // ignore
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            if (Schema::hasColumn($tableName, 'isActive')) {
                $table->dropColumn('isActive');
            }
            if (Schema::hasColumn($tableName, 'effectiveFrom')) {
                $table->dropColumn('effectiveFrom');
            }
        });
    }
};
