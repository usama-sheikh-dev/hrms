@props([
    'wireTarget' => 'setActiveTab',
    'message' => null,
    'ariaLabel' => null,
])

@php
    $loadingMessage = $message ?? __('Loading list…');
    $loadingAria = $ariaLabel ?? __('Loading list');
@endphp

{{-- delay.none: show immediately on click (Livewire's default ~200ms delay feels like a stuck UI). --}}
<div
    wire:loading.delay.none.flex
    wire:target="{{ $wireTarget }}"
    {{ $attributes->class([
        'absolute inset-0 z-[1105] hidden items-center justify-center',
        'bg-white/70 dark:bg-black/65 backdrop-blur-md pointer-events-auto rounded-sm',
    ]) }}
    aria-live="polite"
    aria-busy="true"
>
    <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
        <span
            class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
            role="status"
            aria-label="{{ $loadingAria }}"
        ></span>
        <span class="text-sm font-semibold">{{ $loadingMessage }}</span>
    </div>
</div>
