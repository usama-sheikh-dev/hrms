<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lookup: Head / Wings / Directors / Deputy Directors / Assistant Directors.
 * Designations (BPS-17+) store orgTypeId immediately before status.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_types')) {
            Schema::create('hrms_org_types', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique('name', 'hrms_org_types_name_unique');
                $table->index(['status', 'sortOrder'], 'hrms_org_types_status_sort_idx');
            });
        }

        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        if (! Schema::hasColumn('hrms_designations', 'orgTypeId')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->unsignedBigInteger('orgTypeId')->nullable()->after('projectId');
            });
        }

        if (! $this->foreignKeyExists('hrms_designations', 'orgTypeId')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->foreign('orgTypeId')
                    ->references('id')
                    ->on('hrms_org_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'orgTypeId')) {
            if ($this->foreignKeyExists('hrms_designations', 'orgTypeId')) {
                Schema::table('hrms_designations', function (Blueprint $table): void {
                    $table->dropForeign(['orgTypeId']);
                });
            }

            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->dropColumn('orgTypeId');
            });
        }

        Schema::dropIfExists('hrms_org_types');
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
