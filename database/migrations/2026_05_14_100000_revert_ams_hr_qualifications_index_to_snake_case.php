<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps hrms_qualifications on snake_case index_no.
 * Reverts indexNo only when present from earlier rename or create definitions.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_qualifications')) {
            return;
        }

        if (Schema::hasColumn('hrms_qualifications', 'indexNo') && ! Schema::hasColumn('hrms_qualifications', 'index_no')) {
            Schema::table('hrms_qualifications', function (Blueprint $table): void {
                $table->renameColumn('indexNo', 'index_no');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_qualifications')) {
            return;
        }

        if (Schema::hasColumn('hrms_qualifications', 'index_no') && ! Schema::hasColumn('hrms_qualifications', 'indexNo')) {
            Schema::table('hrms_qualifications', function (Blueprint $table): void {
                $table->renameColumn('index_no', 'indexNo');
            });
        }
    }
};
