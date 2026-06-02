<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps ams_hr_qualifications (reference / non-HRMS-core) on snake_case index_no.
 * Reverts indexNo only when present from earlier rename or create definitions.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ams_hr_qualifications')) {
            return;
        }

        if (Schema::hasColumn('ams_hr_qualifications', 'indexNo') && ! Schema::hasColumn('ams_hr_qualifications', 'index_no')) {
            Schema::table('ams_hr_qualifications', function (Blueprint $table): void {
                $table->renameColumn('indexNo', 'index_no');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('ams_hr_qualifications')) {
            return;
        }

        if (Schema::hasColumn('ams_hr_qualifications', 'index_no') && ! Schema::hasColumn('ams_hr_qualifications', 'indexNo')) {
            Schema::table('ams_hr_qualifications', function (Blueprint $table): void {
                $table->renameColumn('index_no', 'indexNo');
            });
        }
    }
};
