<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsKnowledgeArticle;
use App\Support\Hrms;
use App\Support\HrmsKnowledgeHubCatalog;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;

class MyHrmsKnowledgeHub extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Knowledge Hub';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_KNOWLEDGE_HUB;

    protected static ?string $slug = HrmsRouting::PAGE_MY_KNOWLEDGE_HUB;

    protected string $view = 'filament.pages.my-hrms-knowledge-hub';

    public string $listSearch = '';

    public string $categoryFilter = '';

    public ?int $selectedArticleId = null;

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_KNOWLEDGE_HUB', 'read');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function openArticle(int $articleId): void
    {
        $exists = HrmsKnowledgeArticle::query()
            ->published()
            ->whereKey($articleId)
            ->exists();

        $this->selectedArticleId = $exists ? $articleId : null;
    }

    public function closeArticle(): void
    {
        $this->selectedArticleId = null;
    }

    /**
     * @return Collection<int, HrmsKnowledgeArticle>
     */
    public function getArticles(): Collection
    {
        $query = HrmsKnowledgeArticle::query()->published();

        if ($this->categoryFilter !== '') {
            $query->where('categoryId', (int) $this->categoryFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'LIKE', $search)
                    ->orWhere('summary', 'LIKE', $search)
                    ->orWhere('body', 'LIKE', $search);
            });
        }

        return $query
            ->with(['category'])
            ->orderBy('sortOrder')
            ->orderByDesc('publishedAt')
            ->orderBy('title')
            ->get();
    }

    public function getSelectedArticle(): ?HrmsKnowledgeArticle
    {
        if ($this->selectedArticleId === null) {
            return null;
        }

        return HrmsKnowledgeArticle::query()
            ->published()
            ->with(['category'])
            ->whereKey($this->selectedArticleId)
            ->first();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function getCategoryOptions(): array
    {
        return array_merge(
            [['id' => '', 'name' => __('All categories')]],
            collect(HrmsKnowledgeHubCatalog::categoryOptions())
                ->map(fn (string $label, string $id): array => ['id' => $id, 'name' => $label])
                ->values()
                ->all(),
        );
    }
}
