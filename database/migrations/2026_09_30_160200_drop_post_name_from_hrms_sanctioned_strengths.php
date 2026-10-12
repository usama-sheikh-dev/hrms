<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop redundant postName from hrms_sanctioned_strengths.
 * Display name comes from designationId → hrms_designations.name.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'postName')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->dropColumn('postName');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (! Schema::hasColumn('hrms_sanctioned_strengths', 'postName')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->string('postName', 150)->default('')->after('id');
            });

            // Backfill from designation name where possible.
            if (Schema::hasTable('hrms_designations')) {
                DB::statement(
                    'UPDATE hrms_sanctioned_strengths ss
                     INNER JOIN hrms_designations d ON d.id = ss.designationId
                     SET ss.postName = LEFT(d.name, 150)'
                );
            }
        }
    }
};
