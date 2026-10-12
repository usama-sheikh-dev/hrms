<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wings: store designationId + departmentId; drop free-text name (display = department).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_wings', 'designationId')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unsignedBigInteger('designationId')->nullable()->after('officeId');
            });
        }

        if (! Schema::hasColumn('hrms_org_wings', 'departmentId')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unsignedBigInteger('departmentId')->nullable()->after('designationId');
            });
        }

        if (Schema::hasTable('hrms_designations') && ! $this->foreignKeyExists('hrms_org_wings', 'designationId')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->foreign('designationId')
                    ->references('id')
                    ->on('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('hrms_org_departements') && ! $this->foreignKeyExists('hrms_org_wings', 'departmentId')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->foreign('departmentId')
                    ->references('id')
                    ->on('hrms_org_departements')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        $this->backfillWingLinks();

        // Unique key includes `name` and also backs officeId FK — add a plain
        // officeId index first, then drop the unique, then drop the column.
        if (! $this->indexExists('hrms_org_wings', 'hrms_org_wings_officeid_index')
            && Schema::hasColumn('hrms_org_wings', 'officeId')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->index('officeId', 'hrms_org_wings_officeid_index');
            });
        }

        $this->dropIndexIfExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique');

        if (Schema::hasColumn('hrms_org_wings', 'name')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->dropColumn('name');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_wings', 'name')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->string('name', 150)->nullable()->after('officeId');
            });
        }

        if (! $this->indexExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique')
            && Schema::hasColumn('hrms_org_wings', 'name')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unique(
                    ['officeId', 'headId', 'regionalOfficeId', 'subOfficeId', 'name'],
                    'hrms_org_wings_parent_name_unique',
                );
            });
        }

        if (Schema::hasColumn('hrms_org_wings', 'departmentId')) {
            if ($this->foreignKeyExists('hrms_org_wings', 'departmentId')) {
                Schema::table('hrms_org_wings', function (Blueprint $table): void {
                    $table->dropForeign(['departmentId']);
                });
            }
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->dropColumn('departmentId');
            });
        }

        if (Schema::hasColumn('hrms_org_wings', 'designationId')) {
            if ($this->foreignKeyExists('hrms_org_wings', 'designationId')) {
                Schema::table('hrms_org_wings', function (Blueprint $table): void {
                    $table->dropForeign(['designationId']);
                });
            }
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->dropColumn('designationId');
            });
        }
    }

    private function backfillWingLinks(): void
    {
        $orgTypeId = Schema::hasTable('hrms_org_types')
            ? DB::table('hrms_org_types')->where('name', 'Director General (Wing)')->value('id')
            : null;
        $regularTypeId = Schema::hasTable('hrms_employee_types')
            ? DB::table('hrms_employee_types')->where('code', 'regular')->value('id')
            : null;
        $designationId = ($orgTypeId && $regularTypeId)
            ? DB::table('hrms_designations')
                ->where('orgTypeId', $orgTypeId)
                ->where('employeeTypeId', $regularTypeId)
                ->where('status', 'active')
                ->orderBy('id')
                ->value('id')
            : null;
        $departmentId = Schema::hasTable('hrms_org_departements')
            ? DB::table('hrms_org_departements')->where('name', 'DG')->where('status', 'active')->value('id')
            : null;

        if (! $designationId || ! $departmentId) {
            return;
        }

        $canonicalNames = [
            'Admin & Finance',
            'Director General (P&D)',
            'Director General (S&C)',
            'Accreditation & Certification',
        ];

        $hasName = Schema::hasColumn('hrms_org_wings', 'name');
        $columns = $hasName ? ['id', 'name', 'isFixed'] : ['id', 'isFixed'];

        DB::table('hrms_org_wings')->orderBy('id')->get($columns)->each(function ($wing) use (
            $designationId,
            $departmentId,
            $canonicalNames,
            $hasName,
        ): void {
            $isFixed = $hasName
                ? in_array((string) ($wing->name ?? ''), $canonicalNames, true)
                : (bool) ($wing->isFixed ?? false);

            DB::table('hrms_org_wings')->where('id', $wing->id)->update([
                'designationId' => $designationId,
                'departmentId' => $departmentId,
                'isFixed' => $isFixed ? 1 : 0,
            ]);
        });

        if (Schema::hasTable('hrms_org_units') && Schema::hasTable('hrms_org_unit_tier_map')) {
            $deptName = (string) DB::table('hrms_org_departements')->where('id', $departmentId)->value('name');
            $orgUnitIds = DB::table('hrms_org_unit_tier_map')
                ->where('level', 'wing')
                ->pluck('orgUnitId');

            if ($orgUnitIds->isNotEmpty() && filled($deptName)) {
                DB::table('hrms_org_units')
                    ->whereIn('id', $orgUnitIds)
                    ->update(['name' => $deptName]);
            }
        }
    }

    private function foreignKeyExists(string $table, string $column): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $row = DB::selectOne(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
             LIMIT 1',
            [$database, $table, $column],
        );

        return $row !== null;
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
