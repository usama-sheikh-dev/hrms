@php
    $resource = \App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource::class;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$article->title" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if($resource::canEdit($article))
                        <x-reusable-primary-link
                            :href="$resource::getUrl('edit', ['record' => $article])"
                            :text="__('Edit')"
                            icon="ri-pencil-line"
                        />
                    @endif
                    <x-reusable-primary-link
                        :href="$resource::getUrl('index')"
                        :text="__('Back to list')"
                        icon="ri-arrow-left-line"
                    />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white">
                <div class="box-body px-4 py-5 md:px-6 md:py-6">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="badge bg-primary/10 text-primary">{{ $article->categoryLabel() }}</span>
                        @if($article->status === 'published')
                            <span class="badge bg-success/10 text-success">{{ __('Published') }}</span>
                        @else
                            <span class="badge bg-secondary/10 text-secondary">{{ __('Draft') }}</span>
                        @endif
                        @if($article->publishedAt)
                            <span class="text-xs text-muted">{{ __('Published on :date', ['date' => $article->publishedAt->format('d M Y')]) }}</span>
                        @endif
                    </div>

                    <h1 class="text-xl font-semibold text-slate-900 mb-2">{{ $article->title }}</h1>

                    @if(filled($article->summary))
                        <p class="text-sm text-slate-600 mb-4">{{ $article->summary }}</p>
                    @endif

                    <div class="prose prose-sm max-w-none text-slate-800 whitespace-pre-wrap">{{ $article->body }}</div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
