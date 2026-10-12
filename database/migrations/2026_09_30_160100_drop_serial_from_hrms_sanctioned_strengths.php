<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop serial from hrms_sanctioned_strengths.
 * Sheet order lives in sortOrder; UI "serial" is derived from sortOrder at runtime.
 * Posts match catalog rows via sanctionedStrengthId.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if ($this->indexExists('hrms_sanctioned_strengths', 'hrms_ss_serial_unique')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->dropUnique('hrms_ss_serial_unique');
            });
        }

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'serial')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->dropColumn('serial');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if (! Schema::hasColumn('hrms_sanctioned_strengths', 'serial')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->unsignedSmallInteger('serial')->default(0)->after('id');
            });

            DB::table('hrms_sanctioned_strengths')->orderBy('id')->update([
                'serial' => DB::raw('sortOrder'),
            ]);
        }

        if (! $this->indexExists('hrms_sanctioned_strengths', 'hrms_ss_serial_unique')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->unique('serial', 'hrms_ss_serial_unique');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = Schema::getConnection()->getDatabaseName();
        $row = DB::selectOne(
            'SELECT INDEX_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
             LIMIT 1',
            [$database, $table, $indexName],
        );

        return $row !== null;
    }
};
