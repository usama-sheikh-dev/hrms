@props([
    'text' => '', // The help text to display in the tooltip
    'placement' => 'top', // Tooltip placement: top, bottom, left, right
    'size' => 'sm', // Icon size: sm, md, lg
])

@php
    // IMPORTANT: Do not generate Tailwind arbitrary property classes dynamically.
    // Keep the placement classes explicit so Tailwind can generate valid CSS.
    $placementClass = match ($placement) {
        'right' => '[--placement:right]',
        'bottom' => '[--placement:bottom]',
        'left' => '[--placement:left]',
        default => '', // top (default)
    };
    $iconSize = match($size) {
        'sm' => 'text-sm',
        'md' => 'text-base',
        'lg' => 'text-lg',
        default => 'text-sm',
    };
@endphp

@if(!empty($text))
    <div
        class="relative inline-flex ml-1 align-middle"
        x-data="{ open: false }"
        @mouseenter="open = true"
        @mouseleave="open = false"
    >
        <i class="ri-information-line text-textmuted dark:text-textmuted/50 cursor-help {{ $iconSize }} hover:text-primary transition-colors" aria-hidden="true"></i>
        <span
            x-show="open"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-cloak
            class="absolute left-1/2 -translate-x-1/2 bottom-full mb-1.5 px-3 py-2 w-max max-w-xs text-xs font-normal text-white bg-black border border-black shadow-lg whitespace-normal rounded z-[99999] pointer-events-none"
            style="display: none;"
            role="tooltip"
        >
            {{ $text }}
        </span>
    </div>
@endif
