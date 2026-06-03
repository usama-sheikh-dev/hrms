@props([
    'label',
    'value',
    'subline' => null,
    'footer' => null,
    'icon' => 'ri-bar-chart-line',
    'palette' => 1,
    'colClass' => 'xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12',
])

@php
    $paletteIndex = max(1, min(4, (int) $palette));
    $displayValue = is_numeric($value) ? number_format((float) $value) : (string) $value;
@endphp

<div {{ $attributes->class([$colClass]) }}>
    <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi hrms-ref-kpi-card">
        <div class="box-body">
            <div class="flex items-start justify-between mb-2">
                <div class="min-w-0 flex-1 pe-2">
                    <div class="mb-1">
                        <span class="text-textmuted dark:text-textmuted/50 block">{{ $label }}</span>
                    </div>
                    <h4 class="font-medium mb-0 tabular-nums">{{ $displayValue }}</h4>
                    @if(filled($subline))
                        <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">{{ $subline }}</div>
                    @endif
                </div>
                <div class="leading-none shrink-0">
                    <span @class([
                        'avatar avatar-md avatar-rounded hrms-kpi-palette-bg',
                        'hrms-kpi-palette-bg-'.$paletteIndex,
                    ])>
                        <i @class([$icon, 'text-[1.25rem] text-white'])></i>
                    </span>
                </div>
            </div>
            @if(filled($footer))
                <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                    <span>{{ $footer }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
