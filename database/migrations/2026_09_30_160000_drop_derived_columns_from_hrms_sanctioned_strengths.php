<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop derived / redundant catalog columns from hrms_sanctioned_strengths.
 *
 * donor + cadreGroup are computed from serial at runtime.
 * payScaleId is resolved via designation / bpsLabel.
 * asOf is the catalog snapshot date (HrmsSanctionedStrengthDataCheck::CATALOG_AS_OF).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DROP_COLUMNS = [
        'payScaleId',
        'cadreGroup',
        'donor',
        'asOf',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        if ($this->indexExists('hrms_sanctioned_strengths', 'hrms_ss_cadre_sort_idx')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->dropIndex('hrms_ss_cadre_sort_idx');
            });
        }

        if ($this->foreignKeyExists('hrms_sanctioned_strengths', 'hrms_ss_pay_scale_fk')) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->dropForeign('hrms_ss_pay_scale_fk');
            });
        }

        $existing = array_values(array_filter(
            self::DROP_COLUMNS,
            static fn (string $col): bool => Schema::hasColumn('hrms_sanctioned_strengths', $col),
        ));

        if ($existing === []) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table) use ($existing): void {
            $table->dropColumn($existing);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'payScaleId')) {
                $table->unsignedBigInteger('payScaleId')->nullable()->after('designationId');
            }
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'cadreGroup')) {
                $table->string('cadreGroup', 30)->default('support')->after('remarks');
            }
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'donor')) {
                $table->string('donor', 100)->nullable()->after('cadreGroup');
            }
            if (! Schema::hasColumn('hrms_sanctioned_strengths', 'asOf')) {
                $table->date('asOf')->nullable()->after('status');
            }
        });

        if (! $this->foreignKeyExists('hrms_sanctioned_strengths', 'hrms_ss_pay_scale_fk')
            && Schema::hasColumn('hrms_sanctioned_strengths', 'payScaleId')
        ) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->foreign('payScaleId', 'hrms_ss_pay_scale_fk')
                    ->references('id')
                    ->on('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (! $this->indexExists('hrms_sanctioned_strengths', 'hrms_ss_cadre_sort_idx')
            && Schema::hasColumn('hrms_sanctioned_strengths', 'cadreGroup')
        ) {
            Schema::table('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->index(['cadreGroup', 'sortOrder'], 'hrms_ss_cadre_sort_idx');
            });
        }
    }

    private function foreignKeyExists(string $table, string $foreignName): bool
    {
        $database = Schema::getConnection()->getDatabaseName();
        $row = DB::selectOne(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ?
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = ?',
            [$database, $table, $foreignName, 'FOREIGN KEY'],
        );

        return $row !== null;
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
