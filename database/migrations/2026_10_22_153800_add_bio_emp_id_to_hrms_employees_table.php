<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biometric / bio attendance employee id (Employ ID (Bio)), stored after File Number in Personal Info.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (Schema::hasColumn('hrms_employees', 'bioEmpId')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->string('bioEmpId', 50)
                ->nullable()
                ->after('empNumber')
                ->comment('Biometric / bio system employee id');

            $table->unique('bioEmpId', 'hrms_employees_bioempid_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'bioEmpId')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->dropUnique('hrms_employees_bioempid_unique');
            $table->dropColumn('bioEmpId');
        });
    }
};
