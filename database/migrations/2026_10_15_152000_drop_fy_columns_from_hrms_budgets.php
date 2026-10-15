<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop redundant FY metadata columns. Allocation uses startDate / endDate only.
 * FY label (if shown) is derived from startDate at runtime.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_budgets')) {
            return;
        }

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_budgets', 'fyKey')) {
                $table->dropColumn('fyKey');
            }
        });

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_budgets', 'fyStartDate')) {
                $table->dropColumn('fyStartDate');
            }
        });

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_budgets', 'fyEndDate')) {
                $table->dropColumn('fyEndDate');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_budgets')) {
            return;
        }

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_budgets', 'fyKey')) {
                $table->string('fyKey', 16)->nullable()->after('category');
            }
            if (! Schema::hasColumn('hrms_budgets', 'fyStartDate')) {
                $table->date('fyStartDate')->nullable()->after('fyKey');
            }
            if (! Schema::hasColumn('hrms_budgets', 'fyEndDate')) {
                $table->date('fyEndDate')->nullable()->after('fyStartDate');
            }
        });
    }
};
