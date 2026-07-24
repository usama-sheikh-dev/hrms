{{-- Month-over-month trend for KPI carousel; $key = metric key in $mom, or null for placeholder dash --}}
@php
    $raw = is_string($key ?? null) ? ($mom[$key] ?? null) : null;
@endphp
@if($raw !== null)
    @php $v = (float) $raw; $up = $v >= 0; @endphp
    <span class="kpi-trend-chip shrink-0 {{ $up ? 'chip-up' : 'chip-down' }}" data-carousel-trend="{{ $key }}">{{ $up ? '▲' : '▼' }} {{ number_format(abs($v), 1) }}%</span>
@else
    <span class="kpi-trend-chip chip-neutral nvqf-ref-kpi-trend-muted shrink-0" aria-hidden="true">—</span>
@endif
