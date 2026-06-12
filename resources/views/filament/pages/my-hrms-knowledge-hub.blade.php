@php
    $articles = $this->getArticles();
    $selectedArticle = $this->getSelectedArticle();
@endphp

<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('Knowledge Hub')" class="mb-4 pt-1" />

            <p class="text-sm text-slate-600 mb-4">{{ __('Browse office policies, procedures, and organizational information published by HR.') }}</p>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <x-hrms.list-box-header :title="__('Policies & resources')" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="$this->getCategoryOptions()"
                                        wireModel="categoryFilter"
                                        :placeholder="__('All categories')"
                                        :searchPlaceholder="__('Search category...')"
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search :placeholder="__('Search articles...')" :compact="true" live="true" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>

                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                                @forelse($articles as $article)
                                    <button
                                        type="button"
                                        wire:click="openArticle({{ $article->id }})"
                                        class="text-start rounded-xl border border-slate-200/90 bg-white p-4 shadow-sm transition hover:border-primary/40 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                                    >
                                        <span class="badge bg-primary/10 text-primary mb-2">{{ $article->categoryLabel() }}</span>
                                        <h3 class="text-sm font-semibold text-slate-900 mb-1">{{ $article->title }}</h3>
                                        @if(filled($article->summary))
                                            <p class="text-xs text-slate-600 line-clamp-3 mb-2">{{ $article->summary }}</p>
                                        @endif
                                        @if($article->publishedAt)
                                            <p class="text-[11px] text-muted">{{ $article->publishedAt->format('d M Y') }}</p>
                                        @endif
                                    </button>
                                @empty
                                    <div class="col-span-full text-center py-8">
                                        <p class="text-muted mb-0">{{ __('No published articles yet.') }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($selectedArticle)
        <div
            class="fixed inset-0 z-[200] flex items-center justify-center p-4"
            wire:keydown.escape.window="closeArticle"
        >
            <div class="absolute inset-0 bg-black/50" wire:click="closeArticle"></div>
            <div class="relative z-10 w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-xl bg-white shadow-xl border border-slate-200">
                <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
                    <div>
                        <span class="badge bg-primary/10 text-primary mb-1">{{ $selectedArticle->categoryLabel() }}</span>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $selectedArticle->title }}</h2>
                    </div>
                    <button type="button" wire:click="closeArticle" class="ti-btn ti-btn-sm ti-btn-light" aria-label="{{ __('Close') }}">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
                <div class="px-5 py-4">
                    @if(filled($selectedArticle->summary))
                        <p class="text-sm text-slate-600 mb-4">{{ $selectedArticle->summary }}</p>
                    @endif
                    <div class="prose prose-sm max-w-none text-slate-800 whitespace-pre-wrap">{{ $selectedArticle->body }}</div>
                </div>
            </div>
        </div>
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
