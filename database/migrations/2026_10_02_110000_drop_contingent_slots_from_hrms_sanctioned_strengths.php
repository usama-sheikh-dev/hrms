<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contingent/DPL counts come from hrms_posts.quotaType at runtime, not a catalog column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (! Schema::hasColumn('hrms_sanctioned_strengths', 'contingentSlots')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            $table->dropColumn('contingentSlots');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'contingentSlots')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            $table->unsignedInteger('contingentSlots')->default(0)->after('sanctioned');
        });
    }
};
