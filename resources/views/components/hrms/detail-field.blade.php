@props([
    'label',
    'value' => null,
    'colSpan' => null,
    'empty' => 'N/A',
])

@php
    // Employee / org view panels use a 12-col grid: half width by default, full when colSpan=2.
    $colClass = match ($colSpan) {
        2, '2', 'full' => 'col-span-12',
        3, '3' => 'col-span-12 md:col-span-4',
        default => 'col-span-12 md:col-span-6',
    };
@endphp

{{-- Label + value; parent must be grid-cols-12 for consistent 2-column panel layout --}}
<div {{ $attributes->class([$colClass, 'min-w-0']) }}>
    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ $label }}</label>
    <p class="mt-1 mb-0 hrms-detail-field__value">
        @if(! $slot->isEmpty())
            {{ $slot }}
        @else
            {{ filled($value) ? $value : $empty }}
        @endif
    </p>
</div>
