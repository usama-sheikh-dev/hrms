<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use App\Models\HrmsKnowledgeArticle;
use App\Support\HrmsKnowledgeHubCatalog;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsKnowledgeArticles extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsKnowledgeHubResource::class;

    protected string $view = 'filament.resources.hrms.knowledge-hub.list-hrms-knowledge-articles';

    public string $listSearch = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'all';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        $this->activeTab = null;
        $this->isTableReordering = false;
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsKnowledgeArticle::query();

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter === 'published') {
            $query->where('status', 'published');
        } elseif ($this->statusFilter === 'draft') {
            $query->where('status', 'draft');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'LIKE', $search)
                    ->orWhere('summary', 'LIKE', $search)
                    ->orWhere('body', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'title') {
            $query->orderBy('title', $dir);
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy('status', $dir);
        } elseif ($this->sortColumn === 'publishedAt') {
            $query->orderBy('publishedAt', $dir);
        } else {
            $query->orderBy('sortOrder')->orderByDesc('publishedAt')->orderBy('title');
        }

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        return $this->sortColumn === $column ? $this->sortDirection : null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedCategoryFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->categoryFilter = '';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deleteArticle(int $articleId): void
    {
        $article = HrmsKnowledgeArticle::query()->findOrFail($articleId);
        abort_unless(HrmsKnowledgeHubResource::canDelete($article), 403);

        $article->delete();

        Notification::make()
            ->success()
            ->title(__('Article deleted'))
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => __('Knowledge Hub'),
            'boxTitle' => __('Knowledge Hub'),
            'createLabel' => __('Add article'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'categoryOptions' => array_merge(
                [['id' => '', 'name' => __('All categories')]],
                collect(HrmsKnowledgeHubCatalog::categoryOptions())
                    ->map(fn (string $label, string $id): array => ['id' => $id, 'name' => $label])
                    ->values()
                    ->all(),
            ),
        ];
    }
}
