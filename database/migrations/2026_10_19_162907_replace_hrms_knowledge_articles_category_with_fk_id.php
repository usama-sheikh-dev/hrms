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
        if (! Schema::hasTable('hrms_knowledge_articles') || ! Schema::hasTable('hrms_knowledge_articles_categories')) {
            return;
        }

        Schema::table('hrms_knowledge_articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_knowledge_articles', 'categoryId')) {
                $table->foreignId('categoryId')
                    ->nullable()
                    ->after('title')
                    ->constrained('hrms_knowledge_articles_categories')
                    ->nullOnDelete();
            }
        });

        $this->backfillCategoryIds();

        Schema::table('hrms_knowledge_articles', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_knowledge_articles', 'category')) {
                $table->dropColumn('category');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        Schema::table('hrms_knowledge_articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_knowledge_articles', 'category')) {
                $table->string('category', 64)->default('policy')->after('title');
                $table->index('category');
            }
        });

        if (Schema::hasColumn('hrms_knowledge_articles', 'categoryId') && Schema::hasColumn('hrms_knowledge_articles', 'category')) {
            $rows = DB::table('hrms_knowledge_articles as a')
                ->leftJoin('hrms_knowledge_articles_categories as c', 'c.id', '=', 'a.categoryId')
                ->select('a.id', 'c.name')
                ->get();

            foreach ($rows as $row) {
                DB::table('hrms_knowledge_articles')
                    ->where('id', $row->id)
                    ->update(['category' => filled($row->name) ? (string) $row->name : 'General information']);
            }
        }

        Schema::table('hrms_knowledge_articles', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_knowledge_articles', 'categoryId')) {
                $table->dropConstrainedForeignId('categoryId');
            }
        });
    }

    private function backfillCategoryIds(): void
    {
        if (! Schema::hasColumn('hrms_knowledge_articles', 'category') || ! Schema::hasColumn('hrms_knowledge_articles', 'categoryId')) {
            return;
        }

        $legacySlugToName = [
            'policy' => 'Organizational policy',
            'procedure' => 'Office procedure',
            'guideline' => 'Guideline',
            'hr_notice' => 'HR notice',
            'general' => 'General information',
        ];

        $names = DB::table('hrms_knowledge_articles')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category');

        foreach ($names as $stored) {
            $stored = trim((string) $stored);
            if ($stored === '') {
                continue;
            }

            $name = $legacySlugToName[strtolower($stored)] ?? $stored;

            $id = DB::table('hrms_knowledge_articles_categories')->where('name', $name)->value('id');
            if ($id === null) {
                $id = DB::table('hrms_knowledge_articles_categories')->insertGetId([
                    'name' => $name,
                    'sortOrder' => (int) (DB::table('hrms_knowledge_articles_categories')->max('sortOrder') ?? 0) + 1,
                    'status' => 'active',
                    'createdAt' => now(),
                    'updatedAt' => now(),
                ]);
            }

            DB::table('hrms_knowledge_articles')
                ->where('category', $stored)
                ->whereNull('categoryId')
                ->update(['categoryId' => $id]);
        }
    }
};
