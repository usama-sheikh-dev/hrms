<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regional / Sub office tier tables: drop sync keys; keep PK + parent FK + name.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->stripRegionalOffices();
        $this->stripSubOffices();
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_org_regional_offices')) {
            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_headid_name_unique');
                if (! Schema::hasColumn('hrms_org_regional_offices', 'externalId')) {
                    $table->string('externalId', 64)->nullable()->after('id');
                }
                if (! Schema::hasColumn('hrms_org_regional_offices', 'code')) {
                    $table->string('code', 40)->nullable()->after('headId');
                }
            });
        }

        if (Schema::hasTable('hrms_org_sub_offices')) {
            Schema::table('hrms_org_sub_offices', function (Blueprint $table): void {
                $this->dropIndexIfExists('hrms_org_sub_offices', 'hrms_org_sub_offices_regionalofficeid_name_unique');
                if (! Schema::hasColumn('hrms_org_sub_offices', 'externalId')) {
                    $table->string('externalId', 64)->nullable()->after('id');
                }
                if (! Schema::hasColumn('hrms_org_sub_offices', 'code')) {
                    $table->string('code', 40)->nullable()->after('regionalOfficeId');
                }
            });
        }
    }

    private function stripRegionalOffices(): void
    {
        if (! Schema::hasTable('hrms_org_regional_offices')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_externalid_unique');
        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_headid_code_unique');

        Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_org_regional_offices', 'externalId')) {
                $table->dropColumn('externalId');
            }
            if (Schema::hasColumn('hrms_org_regional_offices', 'code')) {
                $table->dropColumn('code');
            }
        });

        if (! $this->indexExists('hrms_org_regional_offices', 'hrms_org_regional_offices_headid_name_unique')) {
            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $table->unique(['headId', 'name'], 'hrms_org_regional_offices_headid_name_unique');
            });
        }
    }

    private function stripSubOffices(): void
    {
        if (! Schema::hasTable('hrms_org_sub_offices')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_sub_offices', 'hrms_org_sub_offices_externalid_unique');
        $this->dropIndexIfExists('hrms_org_sub_offices', 'hrms_org_sub_offices_regionalofficeid_code_unique');

        Schema::table('hrms_org_sub_offices', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_org_sub_offices', 'externalId')) {
                $table->dropColumn('externalId');
            }
            if (Schema::hasColumn('hrms_org_sub_offices', 'code')) {
                $table->dropColumn('code');
            }
        });

        if (! $this->indexExists('hrms_org_sub_offices', 'hrms_org_sub_offices_regionalofficeid_name_unique')) {
            Schema::table('hrms_org_sub_offices', function (Blueprint $table): void {
                $table->unique(['regionalOfficeId', 'name'], 'hrms_org_sub_offices_regionalofficeid_name_unique');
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
        $database = Schema::getConnection()->getDatabaseName();
        $row = DB::selectOne(
            'SELECT 1 AS ok FROM information_schema.statistics
             WHERE table_schema = ? AND table_name = ? AND index_name = ?
             LIMIT 1',
            [$database, $table, $indexName]
        );

        return $row !== null;
    }
};
