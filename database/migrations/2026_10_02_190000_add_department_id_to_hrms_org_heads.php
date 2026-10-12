<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Head rows select a Department (hrms_org_departements) instead of free-text name.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_heads')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_heads', 'departmentId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->unsignedBigInteger('departmentId')->nullable()->after('designationId');
            });
        }

        if (Schema::hasTable('hrms_org_departements')
            && ! $this->foreignKeyExists('hrms_org_heads', 'departmentId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->foreign('departmentId')
                    ->references('id')
                    ->on('hrms_org_departements')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        $this->backfillDepartmentIds();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_heads') || ! Schema::hasColumn('hrms_org_heads', 'departmentId')) {
            return;
        }

        if ($this->foreignKeyExists('hrms_org_heads', 'departmentId')) {
            Schema::table('hrms_org_heads', function (Blueprint $table): void {
                $table->dropForeign(['departmentId']);
            });
        }

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            $table->dropColumn('departmentId');
        });
    }

    private function backfillDepartmentIds(): void
    {
        if (! Schema::hasTable('hrms_org_departements')) {
            return;
        }

        $ed = DB::table('hrms_org_departements')
            ->where('name', 'ED')
            ->where('status', 'active')
            ->first(['id', 'name']);

        if (! $ed) {
            return;
        }

        $headIds = DB::table('hrms_org_heads')
            ->whereNull('departmentId')
            ->where(function ($q): void {
                $q->where('name', 'like', '%Executive Director%')
                    ->orWhere('name', 'ED');
            })
            ->pluck('id');

        if ($headIds->isEmpty()) {
            return;
        }

        DB::table('hrms_org_heads')
            ->whereIn('id', $headIds)
            ->update([
                'departmentId' => $ed->id,
                'name' => $ed->name,
            ]);

        if (Schema::hasTable('hrms_org_units')) {
            DB::table('hrms_org_units')
                ->where('level', 'head')
                ->where(function ($q): void {
                    $q->where('name', 'like', '%Executive Director%')
                        ->orWhere('name', 'ED');
                })
                ->update(['name' => $ed->name]);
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
