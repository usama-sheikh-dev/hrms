<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($createUrl ?? null))
                        <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="$categoryOptions"
                                        wireModel="categoryFilter"
                                        :placeholder="__('All categories')"
                                        :searchPlaceholder="__('Search category...')"
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-dropdown
                                        :options="[
                                            ['id' => 'all', 'name' => __('All statuses')],
                                            ['id' => 'published', 'name' => __('Published')],
                                            ['id' => 'draft', 'name' => __('Draft')],
                                        ]"
                                        wireModel="statusFilter"
                                        :placeholder="__('All statuses')"
                                        :searchPlaceholder="__('Search status...')"
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search :placeholder="__('Search title or content...')" :compact="true" />
                                    <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->categoryFilter) || filled($this->sortColumn) || ($this->statusFilter ?? 'all') !== 'all'" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $articlesPaginator = $this->getTableRecords();
                                $resource = \App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource::class;
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Category') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('title')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Title') }}</span>
                                                    @if($this->getSortDirection('title') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('title') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('publishedAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Published') }}</span>
                                                    @if($this->getSortDirection('publishedAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('publishedAt') === 'desc')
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
                                        @forelse($articlesPaginator as $article)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td>
                                                    <span class="badge bg-primary/10 text-primary">{{ $article->categoryLabel() }}</span>
                                                </td>
                                                <td>
                                                    <div class="font-medium">{{ $article->title }}</div>
                                                    @if(filled($article->summary))
                                                        <div class="text-xs text-muted mt-0.5 line-clamp-1">{{ $article->summary }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($article->status === 'published')
                                                        <span class="badge bg-success/10 text-success">{{ __('Published') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Draft') }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-sm">
                                                    {{ $article->publishedAt?->format('d M Y') ?? '—' }}
                                                </td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownKh'.$article->id">
                                                        <li>
                                                            <a href="{{ $resource::getUrl('view', ['record' => $article]) }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                            </a>
                                                        </li>
                                                        @if($resource::canEdit($article))
                                                            <li>
                                                                <a href="{{ $resource::getUrl('edit', ['record' => $article]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if($resource::canDelete($article))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-danger"
                                                                    x-data="{ id: 'delete-kh-{{ $article->id }}', articleId: {{ $article->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const aid = articleId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteArticle(aid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: @js(__('Delete article')),
                                                                            message: @js(__('This will permanently remove this knowledge article.')),
                                                                            acceptText: @js(__('Delete')),
                                                                            cancelText: @js(__('Cancel')),
                                                                            variant: 'danger',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-delete-bin-line me-2"></i>{{ __('Delete') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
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
                                class="hrms-ref-table-pagination"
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
