<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Head tier: drop sync keys; relations already use hrms_org_heads.id
 * (orgHeadId, headId, from/toOrgHeadId).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_heads')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_heads', 'hrms_org_heads_externalid_unique');
        $this->dropIndexIfExists('hrms_org_heads', 'hrms_org_heads_code_unique');

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_org_heads', 'externalId')) {
                $table->dropColumn('externalId');
            }
            if (Schema::hasColumn('hrms_org_heads', 'code')) {
                $table->dropColumn('code');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_heads')) {
            return;
        }

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_org_heads', 'externalId')) {
                $table->string('externalId', 64)->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_org_heads', 'code')) {
                $table->string('code', 40)->nullable()->after('externalId');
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
        return collect(\Illuminate\Support\Facades\DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
