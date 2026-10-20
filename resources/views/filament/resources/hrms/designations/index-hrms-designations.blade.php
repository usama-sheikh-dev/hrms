@php
    use App\Filament\Resources\Dashboard\Pages\Dashboard;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="{{ Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                    </ol>
                </nav>
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 pb-2">
                @forelse ($cards as $card)
                    <div class="min-w-0">
                        <a href="{{ $card['url'] }}" class="hrms-report-card-link h-full">
                            <div @class([
                                'hrms-reports-index-card hrms-reports-index-card--'.$card['variant'],
                                'box bg-white',
                            ])>
                                <div class="hrms-reports-index-card__body">
                                    <div class="flex items-start gap-3 mb-1">
                                        <div class="hrms-reports-index-card__icon">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <h2 class="text-[1.05rem] font-semibold tracking-tight leading-snug mb-1 text-slate-800">
                                                {{ $card['title'] }}
                                            </h2>
                                            <p class="text-[0.8125rem] leading-relaxed text-textmuted m-0 line-clamp-2">
                                                {{ $card['description'] }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="hrms-reports-index-card__cta border-t border-slate-100">
                                        <span>{{ __('View designations') }}</span>
                                        <i class="ti ti-arrow-right"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-span-full">
                        <div class="box bg-white">
                            <div class="box-body text-center text-textmuted py-10">
                                {{ __('No employment types found.') }}
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
