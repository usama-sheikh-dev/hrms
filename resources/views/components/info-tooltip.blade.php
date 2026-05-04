@props([
    'dataSource' => '', // Data source/table name
    'dateFilter' => '', // Date field used for filtering
    'parameters' => '', // Key parameters/filters
    'notes' => '', // Additional notes
    'placement' => 'top', // Tooltip placement: top, bottom, left, right
    'size' => 'sm', // Icon size: sm, md, lg
])

@php
    // IMPORTANT: Do not generate Tailwind arbitrary property classes dynamically (e.g. setting a CSS variable placement to a runtime value).
    // Tailwind scans Blade files as plain text and will compile that literal string into CSS, producing invalid output.
    // Keep the placement classes explicit so Tailwind can generate valid CSS.
    $placementClass = match ($placement) {
        'right' => '[--placement:right]',
        'bottom' => '[--placement:bottom]',
        'left' => '[--placement:left]',
        default => '', // top (default) or any unsupported value
    };
    $iconSize = match($size) {
        'sm' => 'text-sm',
        'md' => 'text-base',
        'lg' => 'text-lg',
        default => 'text-sm',
    };
@endphp

<div class="hs-tooltip ti-main-tooltip {{ $placementClass }} inline-flex">
    <i class="hs-tooltip-toggle ti ti-info-circle text-textmuted dark:text-textmuted/50 cursor-help {{ $iconSize }}"></i>
    <span class="hs-tooltip-content ti-main-tooltip-content max-w-xs !border-black py-2 px-3 !bg-black !text-xs !font-normal !text-white shadow-lg whitespace-normal !z-[99999]" style="z-index: 99999 !important;" role="tooltip">
        @if($dataSource)
            <div class="font-semibold mb-1">Data Source:</div>
            <div class="mb-2">{{ $dataSource }}</div>
        @endif
        @if($dateFilter)
            <div class="font-semibold mb-1">Date Filter:</div>
            <div class="mb-2">{{ $dateFilter }}</div>
        @endif
        @if($parameters)
            <div class="font-semibold mb-1">Parameters:</div>
            <div class="mb-2">{{ $parameters }}</div>
        @endif
        @if($notes)
            <div class="font-semibold mb-1">Note:</div>
            <div>{{ $notes }}</div>
        @endif
    </span>
</div>

