@props([
    'label',
    'value' => null,
    'colSpan' => null,
])

@php
    // Match registration_sys view pages: 12-col grid, half-width by default, full width when colSpan=2.
    $colClass = match ($colSpan) {
        2, '2', 'full' => 'col-span-12',
        3, '3' => 'col-span-12 md:col-span-4',
        default => 'col-span-12 md:col-span-6',
    };
@endphp

{{-- registration_sys pattern: ti-form-label + <p class="mt-1"> --}}
<div {{ $attributes->class([$colClass]) }}>
    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ $label }}</label>
    <p class="mt-1 mb-0 hrms-detail-field__value">
        @if(! $slot->isEmpty())
            {{ $slot }}
        @else
            {{ filled($value) ? $value : '—' }}
        @endif
    </p>
</div>
