<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Director tier: drop externalId sync key; relations already use hrms_org_directors.id
 * (orgSectionId, wingId children, from/toOrgSectionId). Org-unit mirrors keep their own
 * externalId (legacy seed keys or synthetic org-dir-{id}).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_directors')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_directors', 'hrms_org_sections_externalid_unique');
        $this->dropIndexIfExists('hrms_org_directors', 'hrms_org_directors_externalid_unique');

        if (Schema::hasColumn('hrms_org_directors', 'externalId')) {
            Schema::table('hrms_org_directors', function (Blueprint $table): void {
                $table->dropColumn('externalId');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_directors')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_directors', 'externalId')) {
            Schema::table('hrms_org_directors', function (Blueprint $table): void {
                $table->string('externalId', 64)->nullable()->after('id');
            });
        }

        if (! $this->indexExists('hrms_org_directors', 'hrms_org_sections_externalid_unique')) {
            Schema::table('hrms_org_directors', function (Blueprint $table): void {
                $table->unique('externalId', 'hrms_org_sections_externalid_unique');
            });
        }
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
