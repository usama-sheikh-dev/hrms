<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regional offices are top-level org catalogue rows — no parent head FK.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_regional_offices')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_regional_offices', 'headId')) {
            return;
        }

        // FK first — MySQL may use the headId index for the foreign key.
        $this->dropForeignOnColumn('hrms_org_regional_offices', 'headId');
        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_headid_name_unique');
        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_headid_status_index');

        Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_org_regional_offices', 'headId')) {
                $table->dropColumn('headId');
            }
        });

        if (! $this->indexExists('hrms_org_regional_offices', 'hrms_org_regional_offices_name_unique')) {
            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $table->unique('name', 'hrms_org_regional_offices_name_unique');
            });
        }

        if (! $this->indexExists('hrms_org_regional_offices', 'hrms_org_regional_offices_status_index')) {
            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $table->index('status', 'hrms_org_regional_offices_status_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_regional_offices')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_name_unique');
        $this->dropIndexIfExists('hrms_org_regional_offices', 'hrms_org_regional_offices_status_index');

        if (! Schema::hasColumn('hrms_org_regional_offices', 'headId')) {
            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $table->unsignedBigInteger('headId')->nullable()->after('id');
            });

            $headId = DB::table('hrms_org_heads')->orderBy('id')->value('id');
            if ($headId) {
                DB::table('hrms_org_regional_offices')->whereNull('headId')->update(['headId' => $headId]);
            }

            Schema::table('hrms_org_regional_offices', function (Blueprint $table): void {
                $table->foreign('headId')
                    ->references('id')
                    ->on('hrms_org_heads')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->unique(['headId', 'name'], 'hrms_org_regional_offices_headid_name_unique');
                $table->index(['headId', 'status'], 'hrms_org_regional_offices_headid_status_index');
            });
        }
    }

    private function dropForeignOnColumn(string $table, string $column): void
    {
        $database = Schema::getConnection()->getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, $table, $column]
        );

        foreach ($rows as $row) {
            $name = (string) $row->CONSTRAINT_NAME;
            Schema::table($table, function (Blueprint $blueprint) use ($name): void {
                $blueprint->dropForeign($name);
            });
        }
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        // Prefer dropIndex — works for both unique and non-unique MySQL indexes by name.
        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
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
