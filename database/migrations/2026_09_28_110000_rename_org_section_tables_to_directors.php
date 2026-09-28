<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rename organogram tier tables to Director / Deputy Director / Assistant Director.
 *
 * FK column names (orgSectionId, sectionId, section1Id, …) stay unchanged — still PK links.
 */
return new class extends Migration
{
    /** @var list<array{table: string, column: string, on: string, name: string}> */
    private const CHILD_FKS = [
        ['table' => 'hrms_designations', 'column' => 'orgSectionId', 'on' => 'hrms_org_directors', 'name' => 'hrms_designations_orgsectionid_foreign'],
        ['table' => 'hrms_designations', 'column' => 'orgSubSection1Id', 'on' => 'hrms_org_deputy_directors', 'name' => 'hrms_designations_orgsubsection1id_foreign'],
        ['table' => 'hrms_designations', 'column' => 'orgSubSection2Id', 'on' => 'hrms_org_assistant_directors', 'name' => 'hrms_designations_orgsubsection2id_foreign'],
        ['table' => 'hrms_employees', 'column' => 'orgSectionId', 'on' => 'hrms_org_directors', 'name' => 'hrms_employees_orgsectionid_foreign'],
        ['table' => 'hrms_employees', 'column' => 'orgSubSection1Id', 'on' => 'hrms_org_deputy_directors', 'name' => 'hrms_employees_orgsubsection1id_foreign'],
        ['table' => 'hrms_employees', 'column' => 'orgSubSection2Id', 'on' => 'hrms_org_assistant_directors', 'name' => 'hrms_employees_orgsubsection2id_foreign'],
        ['table' => 'hrms_employee_postings', 'column' => 'orgSectionId', 'on' => 'hrms_org_directors', 'name' => 'hrms_employee_postings_orgsectionid_foreign'],
        ['table' => 'hrms_employee_postings', 'column' => 'orgSubSection1Id', 'on' => 'hrms_org_deputy_directors', 'name' => 'hrms_employee_postings_orgsubsection1id_foreign'],
        ['table' => 'hrms_employee_postings', 'column' => 'orgSubSection2Id', 'on' => 'hrms_org_assistant_directors', 'name' => 'hrms_employee_postings_orgsubsection2id_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'fromOrgSectionId', 'on' => 'hrms_org_directors', 'name' => 'hrms_employee_transfers_fromorgsectionid_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'fromOrgSubSection1Id', 'on' => 'hrms_org_deputy_directors', 'name' => 'hrms_employee_transfers_fromorgsubsection1id_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'fromOrgSubSection2Id', 'on' => 'hrms_org_assistant_directors', 'name' => 'hrms_employee_transfers_fromorgsubsection2id_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'toOrgSectionId', 'on' => 'hrms_org_directors', 'name' => 'hrms_employee_transfers_toorgsectionid_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'toOrgSubSection1Id', 'on' => 'hrms_org_deputy_directors', 'name' => 'hrms_employee_transfers_toorgsubsection1id_foreign'],
        ['table' => 'hrms_employee_transfers', 'column' => 'toOrgSubSection2Id', 'on' => 'hrms_org_assistant_directors', 'name' => 'hrms_employee_transfers_toorgsubsection2id_foreign'],
    ];

    public function up(): void
    {
        if (
            ! Schema::hasTable('hrms_org_sections')
            && Schema::hasTable('hrms_org_directors')
        ) {
            return; // already renamed
        }

        if (! Schema::hasTable('hrms_org_sections')) {
            return;
        }

        $this->dropForeignsReferencing([
            'hrms_org_sections',
            'hrms_org_section_1',
            'hrms_org_section_2',
        ]);

        // Child → parent order for internal FKs already dropped above
        Schema::rename('hrms_org_section_2', 'hrms_org_assistant_directors');
        Schema::rename('hrms_org_section_1', 'hrms_org_deputy_directors');
        Schema::rename('hrms_org_sections', 'hrms_org_directors');

        $this->addInternalParentForeigns();
        $this->addChildForeigns();
    }

    public function down(): void
    {
        if (
            ! Schema::hasTable('hrms_org_directors')
            || Schema::hasTable('hrms_org_sections')
        ) {
            return;
        }

        $this->dropForeignsReferencing([
            'hrms_org_directors',
            'hrms_org_deputy_directors',
            'hrms_org_assistant_directors',
        ]);

        Schema::rename('hrms_org_assistant_directors', 'hrms_org_section_2');
        Schema::rename('hrms_org_deputy_directors', 'hrms_org_section_1');
        Schema::rename('hrms_org_directors', 'hrms_org_sections');

        // Restore internal FKs on old names
        Schema::table('hrms_org_section_1', function (Blueprint $table): void {
            $table->foreign('sectionId')
                ->references('id')
                ->on('hrms_org_sections')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
        Schema::table('hrms_org_section_2', function (Blueprint $table): void {
            $table->foreign('section1Id')
                ->references('id')
                ->on('hrms_org_section_1')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        foreach (self::CHILD_FKS as $fk) {
            $oldOn = match ($fk['on']) {
                'hrms_org_directors' => 'hrms_org_sections',
                'hrms_org_deputy_directors' => 'hrms_org_section_1',
                'hrms_org_assistant_directors' => 'hrms_org_section_2',
                default => $fk['on'],
            };
            if (! Schema::hasTable($fk['table']) || ! Schema::hasColumn($fk['table'], $fk['column'])) {
                continue;
            }
            Schema::table($fk['table'], function (Blueprint $table) use ($fk, $oldOn): void {
                $table->foreign($fk['column'], $fk['name'])
                    ->references('id')
                    ->on($oldOn)
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    /**
     * @param  list<string>  $referencedTables
     */
    private function dropForeignsReferencing(array $referencedTables): void
    {
        $database = Schema::getConnection()->getDatabaseName();
        $placeholders = implode(',', array_fill(0, count($referencedTables), '?'));

        $rows = DB::select(
            "SELECT TABLE_NAME, CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND REFERENCED_TABLE_NAME IN ({$placeholders})
               AND REFERENCED_COLUMN_NAME IS NOT NULL
             GROUP BY TABLE_NAME, CONSTRAINT_NAME",
            [$database, ...$referencedTables]
        );

        foreach ($rows as $row) {
            $table = (string) $row->TABLE_NAME;
            $constraint = (string) $row->CONSTRAINT_NAME;
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($constraint): void {
                $blueprint->dropForeign($constraint);
            });
        }
    }

    private function addInternalParentForeigns(): void
    {
        Schema::table('hrms_org_deputy_directors', function (Blueprint $table): void {
            $table->foreign('sectionId')
                ->references('id')
                ->on('hrms_org_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
            $table->foreign('section1Id')
                ->references('id')
                ->on('hrms_org_deputy_directors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    private function addChildForeigns(): void
    {
        foreach (self::CHILD_FKS as $fk) {
            if (! Schema::hasTable($fk['table']) || ! Schema::hasColumn($fk['table'], $fk['column'])) {
                continue;
            }

            Schema::table($fk['table'], function (Blueprint $table) use ($fk): void {
                $table->foreign($fk['column'], $fk['name'])
                    ->references('id')
                    ->on($fk['on'])
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }
};
