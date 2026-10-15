<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restrict hrms_budgets.category to medical | house.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_budgets') || ! Schema::hasColumn('hrms_budgets', 'category')) {
            return;
        }

        // Normalize any unexpected values before tightening the column.
        DB::table('hrms_budgets')
            ->whereNotIn('category', ['medical', 'house'])
            ->update(['category' => 'medical']);

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            $table->enum('category', ['medical', 'house'])->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_budgets') || ! Schema::hasColumn('hrms_budgets', 'category')) {
            return;
        }

        Schema::table('hrms_budgets', function (Blueprint $table): void {
            $table->string('category', 40)->nullable(false)->change();
        });
    }
};
