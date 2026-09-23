@php
    /** @var \App\Models\HrmsKnowledgeArticle $article */
    use App\Support\HrmsKnowledgeHubCatalog;

    $categoryBadgeClass = HrmsKnowledgeHubCatalog::categoryBadgeClass($article->category);
    $statusBadgeClass = HrmsKnowledgeHubCatalog::statusBadgeClass($article->status);
    $statusLabel = HrmsKnowledgeHubCatalog::statusOptions()[$article->status]
        ?? ucfirst((string) ($article->status ?: '—'));
@endphp

{{-- Match leave/employee view pages: Dashboard crumb + Back/Edit, stacked boxes with mt-0 --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">{{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('View') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box mt-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Article details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Category')">
                                    <span class="badge {{ $categoryBadgeClass }}">{{ $article->categoryLabel() }}</span>
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Status')">
                                    <span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Published on')">
                                    {{ $article->publishedAt?->format('d M Y') ?? '—' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Last updated')">
                                    {{ $article->updatedAt?->format('d M Y h:i A') ?? '—' }}
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>

                    <div class="box mt-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Content') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="mb-4">
                                <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ __('Title') }}</label>
                                <p class="mt-1 mb-0 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                    {{ $article->title ?: '—' }}
                                </p>
                            </div>

                            @if(filled($article->summary))
                                <div class="mb-4">
                                    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ __('Summary') }}</label>
                                    <p class="mt-1 mb-0 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                        {{ $article->summary }}
                                    </p>
                                </div>
                            @endif

                            <div>
                                <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ __('Body') }}</label>
                                {{-- Keep text flush to the tag: whitespace-pre-* preserves Blade indent as a fake first-line indent --}}
                                <div class="mt-2 rounded-lg border border-slate-200/90 dark:border-defaultborder/20 bg-slate-50/70 dark:bg-bodybg/40 px-4 py-4 text-sm text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-wrap">{{ filled($article->body) ? $article->body : '—' }}</div>
                            </div>
                        </div>
                    </div>

                    @php
                        $articleFiles = $article->relationLoaded('files')
                            ? $article->files
                            : $article->files()->orderBy('sortOrder')->orderBy('id')->get();
                    @endphp
                    @if($articleFiles->isNotEmpty())
                        <div class="box mt-0">
                            <div class="box-header">
                                <div class="box-title">{{ __('Attachments') }}</div>
                            </div>
                            <div class="box-body">
                                <ul class="space-y-2 mb-0">
                                    @foreach($articleFiles as $file)
                                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/90 bg-white px-3 py-2.5">
                                            <span class="inline-flex items-center gap-2 text-sm text-slate-800 min-w-0">
                                                <i class="ri-file-pdf-2-line text-danger shrink-0"></i>
                                                <span class="truncate" title="{{ $file->fileName }}">{{ $file->fileName }}</span>
                                            </span>
                                            <span class="inline-flex items-center gap-2 shrink-0">
                                                <a
                                                    href="{{ route('file.view', ['path' => $file->filePath]) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="ti-btn ti-btn-xs ti-btn-light"
                                                >{{ __('View') }}</a>
                                                <a
                                                    href="{{ route('file.download', ['path' => $file->filePath]) }}"
                                                    class="ti-btn ti-btn-xs ti-btn-outline-primary"
                                                >{{ __('Download') }}</a>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
