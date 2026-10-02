<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Link Head org-tier rows to Regular designations (org type Head).
 * Capacity for creating Heads is driven by Sanctioned Strength for that designation.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_heads')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_heads', 'designationId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->unsignedBigInteger('designationId')->nullable()->after('name');
            });
        }

        if (Schema::hasTable('hrms_designations') && ! $this->foreignKeyExists('hrms_org_heads', 'designationId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->foreign('designationId')
                    ->references('id')
                    ->on('hrms_designations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        $this->backfillDesignationIds();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_heads') || ! Schema::hasColumn('hrms_org_heads', 'designationId')) {
            return;
        }

        if ($this->foreignKeyExists('hrms_org_heads', 'designationId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->dropForeign(['designationId']);
            });
        }

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            $table->dropColumn('designationId');
        });
    }

    private function backfillDesignationIds(): void
    {
        if (! Schema::hasTable('hrms_designations')
            || ! Schema::hasTable('hrms_org_types')
            || ! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $orgTypeId = DB::table('hrms_org_types')->where('name', 'Head')->value('id');
        $regularTypeId = DB::table('hrms_employee_types')->where('code', 'regular')->value('id');

        if (! $orgTypeId || ! $regularTypeId) {
            return;
        }

        $heads = DB::table('hrms_org_heads')
            ->whereNull('designationId')
            ->orderBy('id')
            ->get(['id', 'name']);

        foreach ($heads as $head) {
            $designationId = DB::table('hrms_designations')
                ->where('orgTypeId', $orgTypeId)
                ->where('employeeTypeId', $regularTypeId)
                ->where('status', 'active')
                ->where('name', $head->name)
                ->orderBy('id')
                ->value('id');

            if (! $designationId) {
                continue;
            }

            DB::table('hrms_org_heads')
                ->where('id', $head->id)
                ->update(['designationId' => $designationId]);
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
