<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align parent FK names with director tier naming:
 * - hrms_org_deputy_directors.sectionId → directorId (→ hrms_org_directors)
 * - hrms_org_assistant_directors.section1Id → deputyDirectorId (→ hrms_org_deputy_directors)
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->renameDeputyDirectorParentFk();
        $this->renameAssistantDirectorParentFk();
    }

    public function down(): void
    {
        $this->revertAssistantDirectorParentFk();
        $this->revertDeputyDirectorParentFk();
    }

    private function renameDeputyDirectorParentFk(): void
    {
        if (! Schema::hasTable('hrms_org_deputy_directors')
            || ! Schema::hasColumn('hrms_org_deputy_directors', 'sectionId')
            || Schema::hasColumn('hrms_org_deputy_directors', 'directorId')
        ) {
            return;
        }

        $this->dropForeignOnColumn('hrms_org_deputy_directors', 'sectionId');
        $this->dropIndexIfExists('hrms_org_deputy_directors', 'hrms_org_section_1_sectionid_status_index');

        Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
            $table->renameColumn('sectionId', 'directorId');
        });

        Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
            $table->foreign('directorId', 'hrms_org_deputy_directors_directorid_foreign')
                ->references('id')
                ->on('hrms_org_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->index(['directorId', 'status'], 'hrms_org_deputy_directors_directorid_status_index');
        });
    }

    private function renameAssistantDirectorParentFk(): void
    {
        if (! Schema::hasTable('hrms_org_assistant_directors')
            || ! Schema::hasColumn('hrms_org_assistant_directors', 'section1Id')
            || Schema::hasColumn('hrms_org_assistant_directors', 'deputyDirectorId')
        ) {
            return;
        }

        $this->dropForeignOnColumn('hrms_org_assistant_directors', 'section1Id');
        $this->dropIndexIfExists('hrms_org_assistant_directors', 'hrms_org_section_2_section1id_status_index');

        Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
            $table->renameColumn('section1Id', 'deputyDirectorId');
        });

        Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
            $table->foreign('deputyDirectorId', 'hrms_org_assistant_directors_deputydirectorid_foreign')
                ->references('id')
                ->on('hrms_org_deputy_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->index(['deputyDirectorId', 'status'], 'hrms_org_assistant_directors_deputydirectorid_status_index');
        });
    }

    private function revertDeputyDirectorParentFk(): void
    {
        if (! Schema::hasTable('hrms_org_deputy_directors')
            || ! Schema::hasColumn('hrms_org_deputy_directors', 'directorId')
            || Schema::hasColumn('hrms_org_deputy_directors', 'sectionId')
        ) {
            return;
        }

        $this->dropForeignOnColumn('hrms_org_deputy_directors', 'directorId');
        $this->dropIndexIfExists('hrms_org_deputy_directors', 'hrms_org_deputy_directors_directorid_status_index');

        Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
            $table->renameColumn('directorId', 'sectionId');
        });

        Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
            $table->foreign('sectionId', 'hrms_org_deputy_directors_sectionid_foreign')
                ->references('id')
                ->on('hrms_org_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->index(['sectionId', 'status'], 'hrms_org_section_1_sectionid_status_index');
        });
    }

    private function revertAssistantDirectorParentFk(): void
    {
        if (! Schema::hasTable('hrms_org_assistant_directors')
            || ! Schema::hasColumn('hrms_org_assistant_directors', 'deputyDirectorId')
            || Schema::hasColumn('hrms_org_assistant_directors', 'section1Id')
        ) {
            return;
        }

        $this->dropForeignOnColumn('hrms_org_assistant_directors', 'deputyDirectorId');
        $this->dropIndexIfExists('hrms_org_assistant_directors', 'hrms_org_assistant_directors_deputydirectorid_status_index');

        Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
            $table->renameColumn('deputyDirectorId', 'section1Id');
        });

        Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
            $table->foreign('section1Id', 'hrms_org_assistant_directors_section1id_foreign')
                ->references('id')
                ->on('hrms_org_deputy_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->index(['section1Id', 'status'], 'hrms_org_section_2_section1id_status_index');
        });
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
               AND REFERENCED_TABLE_NAME IS NOT NULL
             GROUP BY CONSTRAINT_NAME',
            [$database, $table, $column],
        );

        foreach ($rows as $row) {
            $constraint = (string) $row->CONSTRAINT_NAME;
            Schema::table($table, function (Blueprint $blueprint) use ($constraint): void {
                $blueprint->dropForeign($constraint);
            });
        }
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        $database = Schema::getConnection()->getDatabaseName();
        $exists = DB::selectOne(
            'SELECT 1 AS ok
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
             LIMIT 1',
            [$database, $table, $indexName],
        );

        if ($exists === null) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }
};
