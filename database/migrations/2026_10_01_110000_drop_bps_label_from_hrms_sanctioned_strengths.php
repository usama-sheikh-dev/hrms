<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pay scale is resolved from the designation (payScaleId / payScaleGrade), not stored on SS rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (! Schema::hasColumn('hrms_sanctioned_strengths', 'bpsLabel')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            $table->dropColumn('bpsLabel');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'bpsLabel')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            $table->string('bpsLabel', 20)->nullable()->after('designationId');
        });
    }
};
