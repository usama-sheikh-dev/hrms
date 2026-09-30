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
        if (! Schema::hasTable('hrms_posts')) {
            return;
        }

        if (! Schema::hasColumn('hrms_posts', 'sanctionedStrengthId')) {
            Schema::table('hrms_posts', function (Blueprint $table): void {
                $table->unsignedBigInteger('sanctionedStrengthId')->nullable()->after('designationId');
                $table->index('sanctionedStrengthId', 'hrms_posts_ss_id_idx');
            });
        }

        if (! $this->foreignKeyExists('hrms_posts', 'sanctionedStrengthId')
            && Schema::hasTable('hrms_sanctioned_strengths')
        ) {
            Schema::table('hrms_posts', function (Blueprint $table): void {
                $table->foreign('sanctionedStrengthId', 'hrms_posts_ss_fk')
                    ->references('id')
                    ->on('hrms_sanctioned_strengths')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_posts') || ! Schema::hasColumn('hrms_posts', 'sanctionedStrengthId')) {
            return;
        }

        if ($this->foreignKeyExists('hrms_posts', 'sanctionedStrengthId')) {
            Schema::table('hrms_posts', function (Blueprint $table): void {
                $table->dropForeign('hrms_posts_ss_fk');
            });
        }

        Schema::table('hrms_posts', function (Blueprint $table): void {
            $table->dropIndex('hrms_posts_ss_id_idx');
            $table->dropColumn('sanctionedStrengthId');
        });
    }

    private function foreignKeyExists(string $table, string $column): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $row = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->first();

        return $row !== null;
    }
};
