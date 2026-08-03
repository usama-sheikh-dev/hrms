@php
    use App\Support\HrmsReportCatalog;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-4 pt-1">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="{{ \App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">{{ __('Reports') }}</li>
                    </ol>
                </nav>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 pb-2">
                @foreach(HrmsReportCatalog::cards() as $card)
                    <div class="min-w-0">
                        <a href="{{ $card['pageClass']::getUrl() }}" class="hrms-report-card-link h-full">
                            <div @class([
                                'hrms-reports-index-card hrms-reports-index-card--'.$card['variant'],
                                'box hrms-ref-panel border border-slate-200/90 bg-white',
                            ])>
                                <div class="hrms-reports-index-card__body">
                                    <div class="flex items-start gap-3 mb-1">
                                        <div class="hrms-reports-index-card__icon">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <h2 class="text-[1.05rem] font-semibold tracking-tight leading-snug mb-1 text-slate-800">{{ __($card['title']) }}</h2>
                                            <p class="text-[0.8125rem] leading-relaxed text-textmuted m-0 line-clamp-2">{{ __($card['description']) }}</p>
                                        </div>
                                    </div>
                                    <div class="hrms-reports-index-card__cta border-t border-slate-100">
                                        <span>{{ __('Open report') }}</span>
                                        <i class="ti ti-arrow-right"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
