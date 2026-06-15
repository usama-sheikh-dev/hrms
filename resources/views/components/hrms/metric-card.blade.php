@props([
    'label',
    'value',
    'subline' => null,
    'footer' => null,
    'icon' => 'ri-bar-chart-line',
    'palette' => 1,
    /** Semantic tone: present, absent, late, leave, neutral */
    'tone' => null,
    'colClass' => 'xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12',
])

@php
    $paletteIndex = max(1, min(4, (int) $palette));
    $displayValue = is_numeric($value) ? number_format((float) $value) : (string) $value;
    $iconPaletteClass = match ($tone) {
        'present' => 'hrms-dash-icon-bg--present',
        'absent' => 'hrms-dash-icon-bg--absent',
        'late' => 'hrms-dash-icon-bg--late',
        'leave' => 'hrms-dash-icon-bg--leave',
        'neutral' => 'hrms-dash-icon-bg--neutral',
        default => 'hrms-kpi-palette-bg-'.$paletteIndex,
    };
@endphp

<div {{ $attributes->class([$colClass, 'flex']) }}>
    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi border border-slate-200/90 rounded-xl bg-white overflow-hidden h-full w-full">
        <div class="box-body">
            <div class="flex items-start justify-between mb-2">
                <div class="min-w-0 flex-1 pe-3">
                    <div class="mb-1">
                        <span class="hrms-metric-card__label block">{{ $label }}</span>
                    </div>
                    <h4 class="hrms-metric-card__value font-medium mb-0 tabular-nums">{{ $displayValue }}</h4>
                    @if(filled($subline))
                        <div class="hrms-metric-card__subline text-xs mt-1">{{ $subline }}</div>
                    @else
                        <div class="hrms-metric-card__subline hrms-metric-card__subline--spacer text-xs mt-1" aria-hidden="true">&nbsp;</div>
                    @endif
                </div>
                <div class="leading-none shrink-0">
                    <span @class([
                        'avatar avatar-md avatar-rounded hrms-metric-card__icon',
                        $iconPaletteClass => filled($tone),
                        'hrms-kpi-palette-bg-'.$paletteIndex => ! filled($tone),
                    ])>
                        <i @class([$icon, 'text-[1.25rem] text-white'])></i>
                    </span>
                </div>
            </div>
            @if(filled($footer))
                <div class="hrms-metric-card__footer text-[13px]">
                    <span>{{ $footer }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
