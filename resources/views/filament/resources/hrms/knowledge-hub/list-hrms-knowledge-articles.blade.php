{{-- Knowledge Hub list — same UI as deputy-directors / employees (box header, filters, search, reset, actions) --}}
@php
    use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;

    $articlesPaginator = $this->getTableRecords();
    $resource = HrmsKnowledgeHubResource::class;
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->categoryFilter)
        || filled($this->sortColumn)
        || ($this->statusFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'published', 'name' => 'Published'],
        ['id' => 'draft', 'name' => 'Draft'],
    ];
@endphp

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    </div>
                @endif
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$categoryOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="categoryFilter"
                                        placeholder="All Categories"
                                        searchPlaceholder="Search category..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search title or content..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-knowledge-hub-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Category') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('title')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Title') }}</span>
                                                    @if ($this->getSortDirection('title') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('title') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if ($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('publishedAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Published') }}</span>
                                                    @if ($this->getSortDirection('publishedAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('publishedAt') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-knowledge-hub-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,categoryFilter,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteArticle"
                                    >
                                        @forelse ($articlesPaginator as $article)
                                            @php
                                                $viewUrl = $resource::getUrl('view', ['record' => $article]);
                                                $editUrl = $resource::canEdit($article)
                                                    ? $resource::getUrl('edit', ['record' => $article])
                                                    : null;
                                                $canDelete = $resource::canDelete($article);
                                            @endphp
                                            <tr
                                                wire:key="hrms-knowledge-article-row-{{ $article->id }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer"
                                                onclick="if (event.target.closest('.hs-dropdown')) return; window.location.href='{{ $viewUrl }}'"
                                                style="cursor: pointer;"
                                            >
                                                <td>
                                                    <span class="badge {{ \App\Support\HrmsKnowledgeHubCatalog::categoryBadgeClass($article->category) }}">{{ $article->categoryLabel() }}</span>
                                                </td>
                                                <td class="text-start">
                                                    <div>{{ $article->title }}</div>
                                                    @if (filled($article->summary))
                                                        <div class="text-xs text-defaulttextcolor/70 dark:text-defaulttextcolor/60 mt-0.5 line-clamp-1">
                                                            {{ $article->summary }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $statusBadgeClass = \App\Support\HrmsKnowledgeHubCatalog::statusBadgeClass($article->status);
                                                        $statusLabel = \App\Support\HrmsKnowledgeHubCatalog::statusOptions()[$article->status]
                                                            ?? ucfirst((string) ($article->status ?: '—'));
                                                    @endphp
                                                    <span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                                </td>
                                                <td class="text-sm">
                                                    {{ $article->publishedAt?->format('d M Y') ?? '—' }}
                                                </td>
                                                <td onclick="event.stopPropagation()">
                                                    <div
                                                        class="hs-dropdown ti-dropdown"
                                                        wire:key="hrms-knowledge-article-dd-{{ $article->id }}"
                                                        data-hs-dropdown-strategy="fixed"
                                                    >
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                            id="dropdownKh{{ $article->id }}"
                                                            aria-expanded="false"
                                                        >
                                                            {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownKh{{ $article->id }}"
                                                        >
                                                            <li>
                                                                <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                </a>
                                                            </li>
                                                            @if ($editUrl)
                                                                <li>
                                                                    <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if ($canDelete)
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-danger text-start w-full"
                                                                        x-data="{ confirmId: 'delete-kh-{{ $article->id }}', articleId: {{ $article->id }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const aid = articleId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.deleteArticle(aid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: @js(__('Delete article')),
                                                                                message: @js(__('Are you sure you want to delete this article? This will permanently remove it.')),
                                                                                acceptText: 'Delete',
                                                                                cancelText: 'Cancel',
                                                                                variant: 'danger',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-delete-bin-6-line me-2"></i>Delete
                                                                    </button>
                                                                </li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No knowledge articles found.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,categoryFilter,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteArticle"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$articlesPaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
