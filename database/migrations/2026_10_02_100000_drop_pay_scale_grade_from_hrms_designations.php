<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Designation pay scale is stored only as payScaleId (FK to hrms_pay_scales).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        if (! Schema::hasColumn('hrms_designations', 'payScaleGrade')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->dropColumn('payScaleGrade');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        if (Schema::hasColumn('hrms_designations', 'payScaleGrade')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->string('payScaleGrade', 50)->nullable()->after('payScaleId');
        });
    }
};
