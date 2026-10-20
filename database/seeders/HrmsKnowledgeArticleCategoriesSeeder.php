<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsKnowledgeArticleCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsKnowledgeArticleCategoriesSeeder extends Seeder
{
    /**
     * Canonical categories previously hard-coded in HrmsKnowledgeHubCatalog.
     *
     * @var list<array{name: string, sortOrder: int, legacySlugs: list<string>}>
     */
    public const ROWS = [
        [
            'name' => 'Organizational policy',
            'sortOrder' => 1,
            'legacySlugs' => ['policy'],
        ],
        [
            'name' => 'Office procedure',
            'sortOrder' => 2,
            'legacySlugs' => ['procedure'],
        ],
        [
            'name' => 'Guideline',
            'sortOrder' => 3,
            'legacySlugs' => ['guideline'],
        ],
        [
            'name' => 'HR notice',
            'sortOrder' => 4,
            'legacySlugs' => ['hr_notice'],
        ],
        [
            'name' => 'General information',
            'sortOrder' => 5,
            'legacySlugs' => ['general'],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles_categories')) {
            return;
        }

        foreach (self::ROWS as $row) {
            $this->upsertActive($row['name'], $row['sortOrder']);
            $this->remapArticleCategories($row['name'], $row['legacySlugs']);
        }

        // Preserve any category values already on articles but missing from the catalog.
        if (! Schema::hasTable('hrms_knowledge_articles') || ! Schema::hasColumn('hrms_knowledge_articles', 'category')) {
            return;
        }

        $existing = DB::table('hrms_knowledge_articles')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $nextSort = (int) (HrmsKnowledgeArticleCategory::query()->max('sortOrder') ?? 0);

        foreach ($existing as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            if (HrmsKnowledgeArticleCategory::query()->where('name', $name)->exists()) {
                continue;
            }

            $nextSort++;
            $this->upsertActive($name, $nextSort);
        }
    }

    private function upsertActive(string $name, int $sortOrder): void
    {
        $model = HrmsKnowledgeArticleCategory::query()
            ->where('name', $name)
            ->orderBy('id')
            ->first();

        if ($model) {
            $model->forceFill([
                'name' => $name,
                'sortOrder' => $sortOrder,
                'status' => 'active',
            ])->save();

            return;
        }

        HrmsKnowledgeArticleCategory::query()->create([
            'name' => $name,
            'sortOrder' => $sortOrder,
            'status' => 'active',
        ]);
    }

    /**
     * @param  list<string>  $legacySlugs
     */
    private function remapArticleCategories(string $name, array $legacySlugs): void
    {
        if ($legacySlugs === [] || ! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        if (! Schema::hasColumn('hrms_knowledge_articles', 'category')) {
            return;
        }

        DB::table('hrms_knowledge_articles')
            ->whereIn('category', $legacySlugs)
            ->update(['category' => $name]);
    }
}
