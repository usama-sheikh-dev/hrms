<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use App\Models\HrmsKnowledgeArticle;
use App\Support\HrmsKnowledgeHubCatalog;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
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

    public string $alertType = '';

    public string $alertMessage = '';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function getTitle(): string|Htmlable
    {
        return __('Knowledge Hub');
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

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }

        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('error');
            session()->forget('error');
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function content(Schema $schema): Schema
    {
        return $schema;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsKnowledgeArticle::query();

        if ($this->categoryFilter !== '') {
            $query->where('categoryId', (int) $this->categoryFilter);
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

        return $query
            ->with(['category'])
            ->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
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
        $this->tableSearch = '';
        $this->categoryFilter = '';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deleteArticle(int $articleId): void
    {
        $article = HrmsKnowledgeArticle::query()->find($articleId);

        if (! $article) {
            $this->alertType = 'error';
            $this->alertMessage = 'Knowledge article not found.';

            return;
        }

        if (! HrmsKnowledgeHubResource::canDelete($article)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to delete this article.';

            return;
        }

        $title = $article->title;
        $article->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($title)
            ? $title.' was deleted successfully.'
            : 'Knowledge article was deleted successfully.';
        $this->page = 1;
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
                [['id' => '', 'name' => __('All Categories')]],
                collect(HrmsKnowledgeHubCatalog::categoryOptions())
                    ->map(fn (string $label, string $id): array => ['id' => $id, 'name' => $label])
                    ->values()
                    ->all(),
            ),
        ];
    }
}
