@props([
    'value' => null,
    'fallback' => '—',
])

@php
    $carbon = function_exists('parse_display_datetime')
        ? parse_display_datetime($value)
        : null;
@endphp

@if($carbon)
    <div {{ $attributes->class(['leading-snug']) }}>
        <div class="text-sm leading-snug">{{ display_date($carbon) }}</div>
        <div class="text-xs text-muted leading-snug">{{ display_time($carbon) }}</div>
    </div>
@else
    <span {{ $attributes->class(['text-muted']) }}>{{ $fallback }}</span>
@endif
