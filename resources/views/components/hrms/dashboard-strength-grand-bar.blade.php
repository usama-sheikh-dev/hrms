{{-- Blue grand-total strip: Sanctioned / Regular / Deputation / Filled / Vacant --}}
@props([
    'grandTotal' => [],
    'dataset' => null,
    'title' => null,
    'showTitle' => true,
])

@php
    if (($grandTotal === [] || $grandTotal === null) && is_array($dataset)) {
        $grandTotal = collect($dataset['rows'] ?? [])->firstWhere('rowType', 'grand_total') ?? [];
    }

    $sectionTitle = $title ?? __('Sanctioned Statistics');

    $formatNum = static fn (mixed $v): string => ($v === null || $v === '')
        ? '—'
        : (is_numeric($v) ? number_format((int) $v) : (string) $v);
@endphp

@if(is_array($grandTotal) && $grandTotal !== [])
    <div {{ $attributes->class(['hrms-strength-grand-bar-wrap']) }}>
        @if($showTitle)
            <div class="dashboard-section-header mb-3">
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                        <i class="ri-bar-chart-grouped-line text-primary"></i>
                        {{ $sectionTitle }}
                    </h3>
                </div>
            </div>
        @endif
        <style>
            .hrms-strength-grand-bar-wrap .strength-grand-bar {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1rem 1.25rem;
                padding: 1.125rem 1.375rem;
                border-radius: 14px;
                background: linear-gradient(135deg, #0f4d8c 0%, #185fa5 48%, #1e6bb8 100%);
                box-shadow: 0 4px 20px rgba(24, 95, 165, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.12);
            }
            @media (min-width: 640px) {
                .hrms-strength-grand-bar-wrap .strength-grand-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            }
            @media (min-width: 992px) {
                .hrms-strength-grand-bar-wrap .strength-grand-bar { grid-template-columns: repeat(5, minmax(0, 1fr)); }
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item {
                display: flex;
                flex-direction: column;
                gap: 0.25rem;
                min-width: 0;
                padding-left: 0.75rem;
                border-left: 1px solid rgba(255, 255, 255, 0.15);
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item:first-child {
                padding-left: 0;
                border-left: none;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__label {
                font-size: 10px;
                font-weight: 600;
                letter-spacing: 0.07em;
                text-transform: uppercase;
                color: #a8d4f5;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__value {
                font-family: 'Outfit', system-ui, sans-serif;
                font-size: 20px;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
                color: #fff;
                line-height: 1.15;
                letter-spacing: -0.02em;
            }
            @media (max-width: 639px) {
                .hrms-strength-grand-bar-wrap .strength-grand-bar__item {
                    padding-left: 0;
                    border-left: none;
                }
            }
        </style>
        <div class="strength-grand-bar" role="region" aria-label="{{ $sectionTitle }}">
            <div class="strength-grand-bar__item">
                <span class="strength-grand-bar__label">{{ __('Sanctioned') }}</span>
                <span class="strength-grand-bar__value">{{ $formatNum($grandTotal['sanctioned'] ?? null) }}</span>
            </div>
            <div class="strength-grand-bar__item">
                <span class="strength-grand-bar__label">{{ __('Regular') }}</span>
                <span class="strength-grand-bar__value">{{ $formatNum($grandTotal['regular'] ?? null) }}</span>
            </div>
            <div class="strength-grand-bar__item">
                <span class="strength-grand-bar__label">{{ __('Deputation') }}</span>
                <span class="strength-grand-bar__value">{{ $formatNum($grandTotal['deputation'] ?? null) }}</span>
            </div>
            <div class="strength-grand-bar__item">
                <span class="strength-grand-bar__label">{{ __('Filled') }}</span>
                <span class="strength-grand-bar__value">{{ $formatNum($grandTotal['filled'] ?? null) }}</span>
            </div>
            <div class="strength-grand-bar__item">
                <span class="strength-grand-bar__label">{{ __('Vacant') }}</span>
                <span class="strength-grand-bar__value">{{ $formatNum($grandTotal['vacant'] ?? null) }}</span>
            </div>
        </div>
    </div>
@endif
