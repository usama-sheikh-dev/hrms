<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Assistant Directors: store designationId + departmentId; drop free-text name (display = department).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_assistant_directors')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_assistant_directors', 'designationId')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->unsignedBigInteger('designationId')->nullable()->after('officeId');
            });
        }

        if (! Schema::hasColumn('hrms_org_assistant_directors', 'departmentId')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->unsignedBigInteger('departmentId')->nullable()->after('designationId');
            });
        }

        if (Schema::hasTable('hrms_designations') && ! $this->foreignKeyExists('hrms_org_assistant_directors', 'designationId')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->foreign('designationId')
                    ->references('id')
                    ->on('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('hrms_org_departements') && ! $this->foreignKeyExists('hrms_org_assistant_directors', 'departmentId')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->foreign('departmentId')
                    ->references('id')
                    ->on('hrms_org_departements')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        $this->backfillLinks();

        if (Schema::hasColumn('hrms_org_assistant_directors', 'name')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->dropColumn('name');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_assistant_directors')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_assistant_directors', 'name')) {
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->string('name', 150)->nullable()->after('section1Id');
            });
        }

        if (Schema::hasColumn('hrms_org_assistant_directors', 'departmentId')) {
            if ($this->foreignKeyExists('hrms_org_assistant_directors', 'departmentId')) {
                Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                    $table->dropForeign(['departmentId']);
                });
            }
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->dropColumn('departmentId');
            });
        }

        if (Schema::hasColumn('hrms_org_assistant_directors', 'designationId')) {
            if ($this->foreignKeyExists('hrms_org_assistant_directors', 'designationId')) {
                Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                    $table->dropForeign(['designationId']);
                });
            }
            Schema::table('hrms_org_assistant_directors', function (Blueprint $table): void {
                $table->dropColumn('designationId');
            });
        }
    }

    private function backfillLinks(): void
    {
        $orgTypeId = Schema::hasTable('hrms_org_types')
            ? DB::table('hrms_org_types')->where('name', 'Assistant Director')->value('id')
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
            ? DB::table('hrms_org_departements')->where('name', 'AD')->where('status', 'active')->value('id')
            : null;

        if (! $designationId || ! $departmentId) {
            return;
        }

        DB::table('hrms_org_assistant_directors')->orderBy('id')->pluck('id')->each(function ($id) use (
            $designationId,
            $departmentId,
        ): void {
            DB::table('hrms_org_assistant_directors')->where('id', $id)->update([
                'designationId' => $designationId,
                'departmentId' => $departmentId,
            ]);
        });

        if (Schema::hasTable('hrms_org_units') && Schema::hasTable('hrms_org_unit_tier_map')) {
            $deptName = (string) DB::table('hrms_org_departements')->where('id', $departmentId)->value('name');
            $orgUnitIds = DB::table('hrms_org_unit_tier_map')
                ->where('level', 'sub_section_2')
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
};
