@props([
    'label',
    'value' => null,
    'colSpan' => null,
])

@php
    $colClass = match ($colSpan) {
        2, '2', 'full' => 'md:col-span-2',
        default => '',
    };
@endphp

<div {{ $attributes->class(['min-w-0', $colClass]) }}>
    <dt class="hrms-detail-field__label">{{ $label }}</dt>
    <dd class="hrms-detail-field__value">
        @if(! $slot->isEmpty())
            {{ $slot }}
        @else
            {{ filled($value) ? $value : '—' }}
        @endif
    </dd>
</div>
