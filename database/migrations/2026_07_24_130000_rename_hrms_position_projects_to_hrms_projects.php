<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rename legacy hrms_position_projects → hrms_projects.
 * Align employee FK: positionProjectId → projectId (same as designations.projectId).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'positionProjectId')
        ) {
            $this->dropForeignKeyIfExists('hrms_employees', 'positionProjectId');
        }

        if (Schema::hasTable('hrms_position_projects') && ! Schema::hasTable('hrms_projects')) {
            Schema::rename('hrms_position_projects', 'hrms_projects');
        }

        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'positionProjectId')
            && ! Schema::hasColumn('hrms_employees', 'projectId')
        ) {
            DB::statement('ALTER TABLE `hrms_employees` CHANGE `positionProjectId` `projectId` BIGINT UNSIGNED NULL');
        }

        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'projectId')
            && Schema::hasTable('hrms_projects')
            && ! $this->foreignKeyExists('hrms_employees', 'projectId')
        ) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->foreign('projectId')
                    ->references('id')
                    ->on('hrms_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'projectId')
        ) {
            $this->dropForeignKeyIfExists('hrms_employees', 'projectId');
        }

        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'projectId')
            && ! Schema::hasColumn('hrms_employees', 'positionProjectId')
        ) {
            DB::statement('ALTER TABLE `hrms_employees` CHANGE `projectId` `positionProjectId` BIGINT UNSIGNED NULL');
        }

        if (Schema::hasTable('hrms_projects') && ! Schema::hasTable('hrms_position_projects')) {
            Schema::rename('hrms_projects', 'hrms_position_projects');
        }

        if (
            Schema::hasTable('hrms_employees')
            && Schema::hasColumn('hrms_employees', 'positionProjectId')
            && Schema::hasTable('hrms_position_projects')
            && ! $this->foreignKeyExists('hrms_employees', 'positionProjectId')
        ) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->foreign('positionProjectId')
                    ->references('id')
                    ->on('hrms_position_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        $constraint = $this->foreignKeyName($table, $column);
        if (! filled($constraint)) {
            return;
        }

        DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$constraint.'`');
    }

    private function foreignKeyExists(string $table, string $column): bool
    {
        return filled($this->foreignKeyName($table, $column));
    }

    private function foreignKeyName(string $table, string $column): ?string
    {
        $database = Schema::getConnection()->getDatabaseName();

        $constraint = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->value('CONSTRAINT_NAME');

        return filled($constraint) ? (string) $constraint : null;
    }
};
