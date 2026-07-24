{{-- Key Metrics: Total chip = MoM on new visit rows (createdAt). In Progress / Completed chips = % of current workload (snapshot). --}}
@php
    $visitMom = $visitCarouselMom ?? [];
@endphp
@if($userRole === 'INST_REG_CONVENOR')
    @php
        $cvActive = (int) ($visitStats['active_visits'] ?? 0);
        $cvCompleted = (int) ($visitStats['completed_visits'] ?? 0);
        $cvTotal = $cvActive + $cvCompleted;
        $cvActivePct = $cvTotal > 0 ? round(($cvActive / $cvTotal) * 100, 1) : 0.0;
        $cvCompletionPct = $cvTotal > 0 ? round(($cvCompleted / $cvTotal) * 100, 1) : 0.0;
    @endphp

    <div class="dashboard-section nvqf-ref-section mb-0" data-section="overview" style="padding-bottom: 0px !important;">
        <div class="dashboard-section-header mb-4">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                    <i class="ri-dashboard-3-line text-primary"></i>
                    Key Metrics
                </h3>
                <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
            </div>
        </div>
        <div class="dashboard-section-content">
    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="1" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-calendar'])</div>
                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'visitTotal', 'mom' => $visitMom])
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-convenor-total">{{ number_format($cvTotal) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Total Visits</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="4" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-progress'])</div>
                            @if($cvTotal > 0)
                                <span class="kpi-trend-chip shrink-0 chip-up">▲ {{ number_format($cvActivePct, 1) }}%</span>
                            @else
                                @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => null, 'mom' => []])
                            @endif
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-convenor-active">{{ number_format($cvActive) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">In Progress</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="3" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-completed'])</div>
                            @if($cvTotal > 0)
                                <span class="kpi-trend-chip shrink-0 chip-up">▲ {{ number_format($cvCompletionPct, 1) }}%</span>
                            @else
                                @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => null, 'mom' => []])
                            @endif
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-convenor-completed">{{ number_format($cvCompleted) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Completed</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
        </div>
    </div>
@elseif($userRole === 'INST_REG_ASSESSOR')
    @php
        $asActive = (int) ($assessorVisitStats['active_visits'] ?? 0);
        $asCompleted = (int) ($assessorVisitStats['completed_visits'] ?? 0);
        $asTotal = $asActive + $asCompleted;
        $asActivePct = $asTotal > 0 ? round(($asActive / $asTotal) * 100, 1) : 0.0;
        $asCompletionPct = $asTotal > 0 ? round(($asCompleted / $asTotal) * 100, 1) : 0.0;
    @endphp

    <div class="dashboard-section nvqf-ref-section mb-0" data-section="overview" style="padding-bottom: 0px !important;">
        <div class="dashboard-section-header mb-4">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                    <i class="ri-dashboard-3-line text-primary"></i>
                    Key Metrics
                </h3>
                <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
            </div>
        </div>
        <div class="dashboard-section-content">
    <div class="grid grid-cols-12 gap-x-6 mb-6">
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="1" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-calendar'])</div>
                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'visitTotal', 'mom' => $visitMom])
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-assessor-total">{{ number_format($asTotal) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Total Visits</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="4" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-progress'])</div>
                            @if($asTotal > 0)
                                <span class="kpi-trend-chip shrink-0 chip-up">▲ {{ number_format($asActivePct, 1) }}%</span>
                            @else
                                @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => null, 'mom' => []])
                            @endif
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-assessor-active">{{ number_format($asActive) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">In Progress</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 col-span-12">
            <div class="box overflow-hidden">
                <div class="box-body p-0">
                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="3" data-palette-tint="true">
                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'visit-completed'])</div>
                            @if($asTotal > 0)
                                <span class="kpi-trend-chip shrink-0 chip-up">▲ {{ number_format($asCompletionPct, 1) }}%</span>
                            @else
                                @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => null, 'mom' => []])
                            @endif
                        </div>
                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="visit-stat-assessor-completed">{{ number_format($asCompleted) }}</h4>
                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Completed</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
        </div>
    </div>
@endif
