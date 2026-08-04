{{-- Match registration_sys view pages: Home crumb, Back, stacked box --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ __('Article details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4 mb-4">
                                <x-hrms.detail-field :label="__('Category')" :value="$article->categoryLabel()" />
                                <x-hrms.detail-field :label="__('Status')">
                                    @if($article->status === 'published')
                                        <span class="badge bg-success/10 text-success">{{ __('Published') }}</span>
                                    @else
                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Draft') }}</span>
                                    @endif
                                </x-hrms.detail-field>
                                @if($article->publishedAt)
                                    <x-hrms.detail-field :label="__('Published on')">
                                        {{ $article->publishedAt->format('d M Y') }}
                                    </x-hrms.detail-field>
                                @endif
                                <x-hrms.detail-field :label="__('Title')" col-span="2" :value="$article->title" />
                                @if(filled($article->summary))
                                    <x-hrms.detail-field :label="__('Summary')" col-span="2">{{ $article->summary }}</x-hrms.detail-field>
                                @endif
                            </div>
                            <div>
                                <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ __('Body') }}</label>
                                <div class="mt-1 whitespace-pre-wrap">{{ $article->body }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
