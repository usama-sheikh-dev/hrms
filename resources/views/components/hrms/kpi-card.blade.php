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
    $hasSubline = filled($subline);
    $hasFooter = filled($footer);
@endphp

<div {{ $attributes->class([$colClass, 'flex']) }}>
    <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi hrms-ref-kpi-card h-full w-full flex flex-col">
        <div class="box-body flex flex-1 flex-col">
            <div class="hrms-kpi-card__main flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1 pe-2 flex flex-col">
                    <span class="hrms-kpi-card__label text-textmuted dark:text-textmuted/50 block leading-snug">{{ $label }}</span>
                    <h4 class="font-medium mb-0 tabular-nums mt-1">{{ $displayValue }}</h4>
                    @if($hasSubline)
                        <div class="hrms-kpi-card__subline text-xs text-textmuted dark:text-textmuted/50 mt-1 leading-snug">
                            {{ $subline }}
                        </div>
                    @endif
                </div>
                <div class="leading-none shrink-0 self-start">
                    <span @class([
                        'avatar avatar-md avatar-rounded hrms-kpi-palette-bg',
                        'hrms-kpi-palette-bg-'.$paletteIndex,
                    ])>
                        <i @class([$icon, 'text-[1.25rem] text-white'])></i>
                    </span>
                </div>
            </div>
            @if($hasFooter)
                <div class="hrms-kpi-card__footer text-textmuted dark:text-textmuted/50 text-[13px] mt-2 pt-0.5 leading-snug">
                    <span>{{ $footer }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
