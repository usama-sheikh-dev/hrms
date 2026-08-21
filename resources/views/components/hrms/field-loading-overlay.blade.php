@props([
    'wireTarget' => '',
    'message' => null,
    'ariaLabel' => null,
])

@php
    $loadingMessage = $message ?? __('Loading…');
    $loadingAria = $ariaLabel ?? __('Loading');
@endphp

{{--
    Compact field-control loader (same visual language as x-hrms.list-tab-loading-overlay).
    Pins to the 38px select button so it does not sit over the label or options menu.
--}}
<div
    wire:loading.flex
    @if (filled($wireTarget))
        wire:target="{{ $wireTarget }}"
    @endif
    {{ $attributes->class([
        'pointer-events-none absolute inset-x-0 bottom-0 z-30 h-[38px] items-center justify-center',
        'rounded-md bg-white/80 dark:bg-bodybg/85 backdrop-blur-[2px]',
    ]) }}
    aria-live="polite"
    aria-busy="true"
>
    <div class="inline-flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-2.5 py-1 shadow-sm border border-defaultborder dark:border-defaultborder/20 text-primary">
        <span
            class="inline-block size-4 shrink-0 rounded-full border-2 border-primary/25 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
            role="status"
            aria-label="{{ $loadingAria }}"
        ></span>
        <span class="text-xs font-semibold leading-none">{{ $loadingMessage }}</span>
    </div>
</div>
