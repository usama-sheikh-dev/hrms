<?php

declare(strict_types=1);

/**
 * Drop legacy hrms_employees.managerId (reporting manager unused in current HRMS).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'managerId')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            try {
                $table->dropForeign(['managerId']);
            } catch (\Throwable) {
                // Ignore missing / differently named FK.
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'managerId')) {
                $table->dropColumn('managerId');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees') || Schema::hasColumn('hrms_employees', 'managerId')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->foreignId('managerId')
                ->nullable()
                ->after('designationId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }
};
