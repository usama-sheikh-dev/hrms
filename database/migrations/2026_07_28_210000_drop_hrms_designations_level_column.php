<?php

declare(strict_types=1);

/**
 * Drop legacy hrms_designations.level (use payScaleGrade only).
 * Prefer running HrmsDropDesignationLevelColumnSeeder; this keeps migrate path in sync.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations') || ! Schema::hasColumn('hrms_designations', 'level')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->dropColumn('level');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations') || Schema::hasColumn('hrms_designations', 'level')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->string('level', 50)->nullable()->after('roleLevelCode');
        });
    }
};
