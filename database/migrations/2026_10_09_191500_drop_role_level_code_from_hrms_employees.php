<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * roleLevelCode is virtual: derived from designation.orgTypeId at runtime.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'roleLevelCode')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->dropColumn('roleLevelCode');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees') || Schema::hasColumn('hrms_employees', 'roleLevelCode')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->string('roleLevelCode', 20)
                ->nullable()
                ->after('profilePhoto');
        });
    }
};
