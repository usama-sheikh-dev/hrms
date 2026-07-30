@props([
    'label',
    'value',
    'subline' => null,
    'footer' => null,
    'icon' => 'ri-bar-chart-line',
    'palette' => 1,
    /** Optional month-over-month trend percent (positive or negative). */
    'trend' => null,
    /** strip: icon + value + label + accent bar. detail: label + value + icon right + footer. */
    'variant' => 'strip',
    /** Semantic tone: present, absent, late, leave, neutral */
    'tone' => null,
    'colClass' => 'xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12',
])

@php
    $paletteIndex = max(1, min(4, (int) $palette));
    $displayValue = is_numeric($value) ? number_format((float) $value) : (string) $value;
    $hasSubline = filled($subline);
    $hasFooter = filled($footer);
    $trendValue = is_numeric($trend ?? null) ? (float) $trend : null;
    $isStrip = $variant === 'strip';
@endphp

<div {{ $attributes->class([$colClass]) }}>
    @if($isStrip)
        <div
            class="box overflow-hidden hrms-ref-kpi-strip hrms-metric-card w-full"
            data-hrms-palette="{{ $paletteIndex }}"
            @if(filled($tone)) data-hrms-tone="{{ $tone }}" @endif
        >
            <div class="box-body p-0">
                <div class="hrms-ref-kpi-strip__inner">
                    <div class="hrms-ref-kpi-top flex w-full items-start justify-between gap-2">
                        <div class="hrms-ref-kpi-icon-wrap" aria-hidden="true">
                            <i @class([$icon, 'hrms-ref-kpi-icon'])></i>
                        </div>
                        @if($trendValue !== null)
                            <span @class([
                                'kpi-trend-chip shrink-0',
                                $trendValue >= 0 ? 'chip-up' : 'chip-down',
                            ])>
                                {{ $trendValue >= 0 ? '▲' : '▼' }} {{ number_format(abs($trendValue), 1) }}%
                            </span>
                        @endif
                    </div>
                    <h4 class="hrms-ref-kpi-strip__value mb-0 tabular-nums">{{ $displayValue }}</h4>
                    <p class="hrms-ref-kpi-strip__label mb-0">{{ $label }}</p>
                    @if($hasSubline)
                        <p class="hrms-ref-kpi-strip__subline mb-0">{{ $subline }}</p>
                    @endif
                    @if($hasFooter)
                        <div class="hrms-ref-kpi-strip__footer">{!! $footer !!}</div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi hrms-ref-kpi-card hrms-metric-card hrms-metric-card--detail h-full w-full flex flex-col">
            <div class="box-body flex flex-1 flex-col">
                <div class="hrms-kpi-card__main flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1 pe-2 flex flex-col">
                        <span class="hrms-kpi-card__label text-textmuted block leading-snug">{{ $label }}</span>
                        <h4 class="hrms-metric-card__value font-medium mb-0 tabular-nums mt-1">{{ $displayValue }}</h4>
                        @if($hasSubline)
                            <div class="hrms-kpi-card__subline text-xs text-textmuted mt-1 leading-snug">{{ $subline }}</div>
                        @endif
                    </div>
                    <div class="leading-none shrink-0 self-start">
                        <span @class([
                            'hrms-ref-kpi-icon-wrap hrms-ref-kpi-icon-wrap--detail',
                            'hrms-ref-kpi-icon-wrap--palette-'.$paletteIndex,
                        ])>
                            <i @class([$icon, 'hrms-ref-kpi-icon'])></i>
                        </span>
                    </div>
                </div>
                @if($hasFooter)
                    <div class="hrms-kpi-card__footer text-textmuted text-[13px] mt-2 pt-0.5 leading-snug">
                        {!! $footer !!}
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
