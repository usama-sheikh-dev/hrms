<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        if (! Schema::hasColumn('hrms_designations', 'payScaleId')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->unsignedBigInteger('payScaleId')->nullable()->after('name');
            });
        }

        if (! Schema::hasTable('hrms_pay_scales')) {
            return;
        }

        if ($this->foreignKeyExists('hrms_designations', 'payScaleId')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->foreign('payScaleId')
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations') || ! Schema::hasColumn('hrms_designations', 'payScaleId')) {
            return;
        }

        if ($this->foreignKeyExists('hrms_designations', 'payScaleId')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->dropForeign(['payScaleId']);
            });
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            $table->dropColumn('payScaleId');
        });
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
