{{-- Seat distribution: report filters + summary cards + allocation matrix --}}
@php
    use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;

    $summary = $summary ?? [
        'sanctioned' => 0,
        'filled' => 0,
        'vacant' => 0,
        'fillRate' => 0.0,
    ];
    $hasActiveFilters = (bool) ($hasActiveFilters ?? false);
    $filterWireTarget = 'searchInput,postFilters,postFilter,bpsFilters,bpsFilter,occupancyFilter,officeTypeFilter,orgRegionalOfficeFilter,orgSubOfficeFilter,resetFilters';

    $ssSummaryCards = [
        [
            'key' => 'sanctioned',
            'label' => __('Sanctioned'),
            'value' => number_format((int) ($summary['sanctioned'] ?? 0)),
            'icon' => 'ri-building-4-line',
            'tone' => 'slate',
            'hint' => __('Approved posts'),
        ],
        [
            'key' => 'filled',
            'label' => __('Filled'),
            'value' => number_format((int) ($summary['filled'] ?? 0)),
            'icon' => 'ri-user-follow-line',
            'tone' => 'success',
            'hint' => __('Posts occupied'),
        ],
        [
            'key' => 'vacant',
            'label' => __('Vacant'),
            'value' => number_format((int) ($summary['vacant'] ?? 0)),
            'icon' => 'ri-user-unfollow-line',
            'tone' => 'warning',
            'hint' => __('Posts available'),
        ],
        [
            'key' => 'fillRate',
            'label' => __('Fill rate'),
            'value' => number_format((float) ($summary['fillRate'] ?? 0), 1).'%',
            'icon' => 'ri-pie-chart-2-line',
            'tone' => 'primary',
            'hint' => __('Filled ÷ sanctioned'),
        ],
    ];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-sanctioned-strength-seat-distribution'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ $hubUrl ?? HrmsSanctionedStrengthResource::getUrl('index') }}">{{ $breadcrumbLabel }}</a>
                            </li>
                            @if (filled($filteredTypeLabel ?? null))
                                <li class="breadcrumb-item">
                                    <a href="{{ $listUrl }}">{{ $filteredTypeLabel }}</a>
                                </li>
                            @endif
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Seat distribution') }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a
                        href="{{ $listUrl }}"
                        class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light"
                    >
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        @include('filament.pages.hrms-reports.partials.sanctioned-strength-list-filters', [
                            'boxTitle' => $boxTitle,
                            'employeeTypeOptions' => [],
                            'officeTypeOptions' => $this->officeTypeOptions(),
                            'regionalOfficeOptions' => $this->orgRegionalOfficeOptions(),
                            'subOfficeOptions' => $this->orgSubOfficeOptions(),
                            'postOptions' => $this->postOptions(),
                            'bpsOptions' => $this->bpsOptions(),
                            'quotaOptions' => $this->quotaOptions(),
                            'occupancyOptions' => $this->occupancyOptions(),
                            'showQuotaFilter' => false,
                            'showEmployeeTypeFilter' => false,
                            'enableOfficeHierarchyFilters' => true,
                            'showRegionalOffice' => true,
                            'showSubOffice' => true,
                            'showReset' => $hasActiveFilters,
                            'regionalWireKey' => 'on',
                            'subWireKey' => 'on-'.($this->orgRegionalOfficeFilter ?: 'all'),
                            'isExporting' => (bool) ($this->isExporting ?? false),
                        ])

                        <div class="box-body" id="hrms-sanctioned-strength-seat-distribution-box-body">
                            <div
                                class="hrms-ss-summary-cards mb-5"
                                role="group"
                                aria-label="{{ __('Sanctioned strength summary') }}"
                                wire:loading.class="opacity-60"
                                wire:target="{{ $filterWireTarget }}"
                            >
                                @foreach ($ssSummaryCards as $card)
                                    <div class="hrms-ss-summary-card hrms-ss-summary-card--{{ $card['tone'] }}">
                                        <div class="hrms-ss-summary-card__icon" aria-hidden="true">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="hrms-ss-summary-card__body">
                                            <span class="hrms-ss-summary-card__label">{{ $card['label'] }}</span>
                                            <span class="hrms-ss-summary-card__value">{{ $card['value'] }}</span>
                                            <span class="hrms-ss-summary-card__hint">{{ $card['hint'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div
                                class="relative"
                                wire:loading.class="opacity-60"
                                wire:target="{{ $filterWireTarget }}"
                            >
                                @include('filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-matrix', [
                                    'matrix' => $seatDistributionMatrix ?? [],
                                ])

                                <div
                                    wire:loading.flex
                                    wire:target="{{ $filterWireTarget }}"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading…') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
