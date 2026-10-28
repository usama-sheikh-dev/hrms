@php
    $articles = $this->getArticles();
    $selectedArticle = $this->getSelectedArticle();

    $categoryIcon = static function (?string $categoryName): string {
        $key = strtolower(trim((string) $categoryName));

        return match ($key) {
            'policy', 'organizational policy' => 'ri-government-line',
            'procedure', 'office procedure' => 'ri-flow-chart',
            'guideline' => 'ri-compass-3-line',
            'hr_notice', 'hr notice' => 'ri-megaphone-line',
            'general', 'general information' => 'ri-information-line',
            default => 'ri-book-open-line',
        };
    };
@endphp

{{-- Employee ESS Knowledge Hub — readable article cards --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="__('Knowledge Hub')" />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box">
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

                        <div class="box-body">
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                                @forelse($articles as $article)
                                    @php
                                        $badgeClass = \App\Support\HrmsKnowledgeHubCatalog::categoryBadgeClass($article->categoryName());
                                        $icon = $categoryIcon($article->categoryName());
                                        $fileCount = $article->files->count();
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="openArticle({{ $article->id }})"
                                        wire:key="ess-kh-card-{{ $article->id }}"
                                        class="group flex h-full min-h-[11.5rem] flex-col overflow-hidden rounded-xl border border-defaultborder/80 bg-white text-start shadow-sm transition duration-200 hover:border-primary/35 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                                    >
                                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                                            <div class="mb-3 flex items-start justify-between gap-3">
                                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $badgeClass }}">
                                                    <i class="{{ $icon }} text-lg"></i>
                                                </span>
                                                <span class="badge {{ $badgeClass }} shrink-0">{{ $article->categoryLabel() }}</span>
                                            </div>

                                            <h3 class="mb-2 text-[0.95rem] font-semibold leading-snug text-defaulttextcolor line-clamp-2 group-hover:text-primary">
                                                {{ $article->title }}
                                            </h3>

                                            @if(filled($article->summary))
                                                <p class="mb-0 flex-1 text-sm leading-relaxed text-textmuted line-clamp-3">
                                                    {{ $article->summary }}
                                                </p>
                                            @else
                                                <p class="mb-0 flex-1 text-sm italic text-textmuted/80">
                                                    {{ __('Open to read the full article.') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="mt-auto flex items-center justify-between gap-2 border-t border-defaultborder/70 bg-light/40 px-4 py-2.5 sm:px-5">
                                            <div class="flex min-w-0 items-center gap-3 text-xs text-textmuted">
                                                @if($article->publishedAt)
                                                    <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                                        <i class="ri-calendar-line"></i>
                                                        {{ $article->publishedAt->format('d M Y') }}
                                                    </span>
                                                @endif
                                                @if($fileCount > 0)
                                                    <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                                        <i class="ri-attachment-2"></i>
                                                        {{ trans_choice(':count file|:count files', $fileCount, ['count' => $fileCount]) }}
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-primary">
                                                {{ __('Read') }}
                                                <i class="ri-arrow-right-s-line text-base transition group-hover:translate-x-0.5"></i>
                                            </span>
                                        </div>
                                    </button>
                                @empty
                                    <div class="col-span-full rounded-xl border border-dashed border-defaultborder bg-light/30 px-6 py-12 text-center">
                                        <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                                            <i class="ri-book-open-line text-xl"></i>
                                        </span>
                                        <p class="mb-1 font-medium text-defaulttextcolor">{{ __('No published articles yet.') }}</p>
                                        <p class="mb-0 text-sm text-textmuted">{{ __('Try another category or clear your search.') }}</p>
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
            <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-defaultborder bg-white shadow-xl">
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-defaultborder bg-white px-5 py-4">
                    <div class="min-w-0">
                        <span class="badge {{ \App\Support\HrmsKnowledgeHubCatalog::categoryBadgeClass($selectedArticle->categoryName()) }} mb-2">
                            {{ $selectedArticle->categoryLabel() }}
                        </span>
                        <h2 class="text-lg font-semibold leading-snug text-defaulttextcolor">{{ $selectedArticle->title }}</h2>
                        @if($selectedArticle->publishedAt)
                            <p class="mt-1 mb-0 text-xs text-textmuted">
                                <i class="ri-calendar-line me-1"></i>{{ $selectedArticle->publishedAt->format('d M Y') }}
                            </p>
                        @endif
                    </div>
                    <button type="button" wire:click="closeArticle" class="ti-btn ti-btn-sm ti-btn-light shrink-0" aria-label="{{ __('Close') }}">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
                <div class="overflow-y-auto px-5 py-4">
                    @if(filled($selectedArticle->summary))
                        <p class="mb-4 rounded-lg border border-defaultborder/80 bg-light/50 px-3 py-2.5 text-sm text-defaulttextcolor/90">
                            {{ $selectedArticle->summary }}
                        </p>
                    @endif
                    <div class="prose prose-sm max-w-none whitespace-pre-wrap text-defaulttextcolor">{{ $selectedArticle->body }}</div>

                    @if($selectedArticle->files->isNotEmpty())
                        <div class="mt-5 border-t border-defaultborder pt-4">
                            <h3 class="mb-3 text-sm font-semibold text-defaulttextcolor">{{ __('Attachments') }}</h3>
                            <div class="space-y-3">
                                @foreach($selectedArticle->files as $file)
                                    @php
                                        $displayName = pathinfo((string) $file->fileName, PATHINFO_FILENAME);
                                        if ($displayName === '') {
                                            $displayName = (string) $file->fileName;
                                        }
                                    @endphp
                                    <div class="rounded-lg border border-defaultborder bg-light/40 px-3 py-2.5">
                                        <p class="mb-2 truncate text-sm text-defaulttextcolor" title="{{ $displayName }}">
                                            <i class="ri-file-pdf-2-line text-danger me-1"></i>{{ $displayName }}
                                        </p>
                                        @if(filled($file->filePath))
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button
                                                    type="button"
                                                    class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave"
                                                    onclick="window.openMediaPreview && window.openMediaPreview(@js($displayName), @js($file->filePath))"
                                                >
                                                    <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
