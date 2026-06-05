<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureJobsOrgWingColumn();
        $this->backfillJobsOrgWingId();
        $this->dropDepartmentForeignKeysAndColumns();
        $this->dropLegacyDepartmentIdColumns();
        $this->dropPostsSectionDepartmentForeignKey();
        $this->dropDepartmentsTable();
    }

    public function down(): void
    {
        // Irreversible: department data is not restored.
    }

    private function ensureJobsOrgWingColumn(): void
    {
        if (! Schema::hasTable('hrms_jobs') || Schema::hasColumn('hrms_jobs', 'orgWingId')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            $table->unsignedBigInteger('orgWingId')->nullable()->after('bps');
        });

        if (Schema::hasTable('hrms_org_wings')) {
            Schema::table('hrms_jobs', function (Blueprint $table): void {
                $table->foreign('orgWingId')
                    ->references('id')
                    ->on('hrms_org_wings')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    private function backfillJobsOrgWingId(): void
    {
        if (! Schema::hasTable('hrms_jobs') || ! Schema::hasColumn('hrms_jobs', 'orgWingId')) {
            return;
        }

        $firstWingId = Schema::hasTable('hrms_org_wings')
            ? DB::table('hrms_org_wings')
                ->where('status', 'active')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->value('id')
            : null;

        $hasLegacyWingMap = Schema::hasTable('hrms_org_wings')
            && Schema::hasColumn('hrms_org_wings', 'legacyDepartmentId');

        $hasJobDepartment = Schema::hasColumn('hrms_jobs', 'departmentId');

        DB::table('hrms_jobs')->orderBy('id')->each(function (object $job) use ($firstWingId, $hasLegacyWingMap, $hasJobDepartment): void {
            if (filled($job->orgWingId ?? null)) {
                return;
            }

            $wingId = null;

            if ($hasJobDepartment && filled($job->departmentId ?? null) && $hasLegacyWingMap) {
                $wingId = DB::table('hrms_org_wings')
                    ->where('legacyDepartmentId', (int) $job->departmentId)
                    ->value('id');
            }

            if (! $wingId) {
                $wingId = $firstWingId;
            }

            if ($wingId) {
                DB::table('hrms_jobs')->where('id', $job->id)->update(['orgWingId' => (int) $wingId]);
            }
        });
    }

    private function dropDepartmentForeignKeysAndColumns(): void
    {
        foreach (['hrms_employees', 'hrms_designations', 'hrms_jobs'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'departmentId')) {
                continue;
            }

            $this->dropForeignKeysReferencingColumn($table, 'departmentId');

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('departmentId');
            });
        }
    }

    private function dropLegacyDepartmentIdColumns(): void
    {
        foreach (['hrms_org_units', 'hrms_org_wings'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'legacyDepartmentId')) {
                continue;
            }

            $this->dropForeignKeysReferencingColumn($table, 'legacyDepartmentId');

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('legacyDepartmentId');
            });
        }
    }

    private function dropPostsSectionDepartmentForeignKey(): void
    {
        if (! Schema::hasTable('hrms_posts') || ! Schema::hasColumn('hrms_posts', 'sectionId')) {
            return;
        }

        $this->dropForeignKeysReferencingColumn('hrms_posts', 'sectionId');

        if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', 'sectionId')) {
            $this->dropForeignKeysReferencingColumn('hrms_employee_postings', 'sectionId');
        }
    }

    private function dropDepartmentsTable(): void
    {
        if (! Schema::hasTable('hrms_departments')) {
            return;
        }

        $this->dropAllForeignKeysOnTable('hrms_departments');
        Schema::dropIfExists('hrms_departments');
    }

    private function dropForeignKeysReferencingColumn(string $table, string $column): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, $table, $column]
        );

        foreach ($rows as $row) {
            $name = $row->CONSTRAINT_NAME ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }

            try {
                DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$name.'`');
            } catch (\Throwable) {
            }
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->dropForeign([$column]);
            });
        } catch (\Throwable) {
        }
    }

    private function dropAllForeignKeysOnTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, 'FOREIGN KEY']
        );

        foreach ($rows as $row) {
            $name = $row->CONSTRAINT_NAME ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }

            try {
                DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$name.'`');
            } catch (\Throwable) {
            }
        }
    }
};
