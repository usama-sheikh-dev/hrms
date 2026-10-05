@props([
    'stepKey',
    'index' => null,
    'title',
    'icon' => null,
    /** fields | records */
    'mode' => 'fields',
    'provided' => 0,
    'total' => 0,
    'recordCount' => null,
])

@php
    $provided = (int) $provided;
    $total = (int) $total;
    $records = $recordCount !== null ? (int) $recordCount : $total;
    $pct = $total > 0 ? (int) round(($provided / $total) * 100) : 0;
    $pillClass = (! $total || $provided === 0) ? 'zero' : ($provided >= $total ? 'full' : 'partial');
    if ($mode === 'records') {
        $pillLabel = $records.' '.($records === 1 ? __('record') : __('records'));
        $subLabel = $pillLabel;
    } else {
        $pillLabel = $provided.'/'.$total.' '.__('provided');
        $subLabel = $total.' '.($total === 1 ? __('field') : __('fields'));
    }
@endphp

<div
    class="ad-step hover:shadow-md transition-shadow duration-200"
    :class="isOpen(@js($stepKey)) ? 'is-open' : ''"
    wire:key="ad-step-{{ $stepKey }}"
>
    <button
        type="button"
        class="ad-step-head hover:bg-defaultbackground/60 dark:hover:bg-bodybg transition-colors duration-150"
        @click="toggle(@js($stepKey))"
        :aria-expanded="isOpen(@js($stepKey))"
    >
        <div class="ad-step-num" aria-hidden="true">
            @if(filled($icon))
                <i class="{{ $icon }} text-sm leading-none"></i>
            @else
                {{ $index }}
            @endif
        </div>
        <div class="ad-step-title-wrap">
            <div class="ad-step-title">{{ $title }}</div>
            <div class="ad-step-sub">
                <span class="ad-mini-bar">
                    <span class="ad-mini-bar-fill" style="width: {{ $pct }}%"></span>
                </span>
                <span>{{ $subLabel }}</span>
            </div>
        </div>
        <span class="ad-progress-pill {{ $pillClass }}">{{ $pillLabel }}</span>
        <svg class="ad-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>

    <div x-show="isOpen(@js($stepKey))" x-cloak class="ad-step-panel">
        <div class="ad-step-body-inner">
            {{ $slot }}
        </div>
    </div>
</div>
