<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wing tier: drop sync keys; relations already use hrms_org_wings.id
 * (orgWingId, wingId, from/toOrgWingId).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_wings', 'hrms_org_wings_externalid_unique');
        $this->dropIndexIfExists('hrms_org_wings', 'hrms_org_wings_headid_code_unique');

        Schema::table('hrms_org_wings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_org_wings', 'externalId')) {
                $table->dropColumn('externalId');
            }
            if (Schema::hasColumn('hrms_org_wings', 'code')) {
                $table->dropColumn('code');
            }
        });

        if (! $this->indexExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unique(
                    ['officeScope', 'headId', 'regionalOfficeId', 'subOfficeId', 'name'],
                    'hrms_org_wings_parent_name_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique');

        Schema::table('hrms_org_wings', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_org_wings', 'externalId')) {
                $table->string('externalId', 64)->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_org_wings', 'code')) {
                $table->string('code', 40)->nullable()->after('officeScope');
            }
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropUnique($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
