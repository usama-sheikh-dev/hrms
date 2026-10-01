<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Projects module no longer uses display code or PSDP/short-term category.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_projects')) {
            return;
        }

        $this->dropIndexIfExists('hrms_projects', 'hrms_projects_code_unique', unique: true);
        $this->dropIndexIfExists('hrms_projects', 'hrms_projects_category_index', unique: false);

        Schema::table('hrms_projects', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_projects', 'code')) {
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('hrms_projects', 'category')) {
                $table->dropColumn('category');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_projects')) {
            return;
        }

        Schema::table('hrms_projects', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_projects', 'code')) {
                $table->string('code', 80)->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_projects', 'category')) {
                $table->string('category', 30)->default('psdp')->after('name');
            }
        });

        if (Schema::hasColumn('hrms_projects', 'code') && ! $this->indexExists('hrms_projects', 'hrms_projects_code_unique')) {
            Schema::table('hrms_projects', function (Blueprint $table): void {
                $table->unique('code', 'hrms_projects_code_unique');
            });
        }

        if (Schema::hasColumn('hrms_projects', 'category') && ! $this->indexExists('hrms_projects', 'hrms_projects_category_index')) {
            Schema::table('hrms_projects', function (Blueprint $table): void {
                $table->index('category', 'hrms_projects_category_index');
            });
        }
    }

    private function dropIndexIfExists(string $table, string $indexName, bool $unique): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName, $unique): void {
            if ($unique) {
                $blueprint->dropUnique($indexName);
            } else {
                $blueprint->dropIndex($indexName);
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
