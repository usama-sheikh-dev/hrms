{{-- Sanctioned Statistics KPI strip: Sanctioned / Regular / Deputation / Filled / Vacant --}}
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

    $sanctioned = (int) ($grandTotal['sanctioned'] ?? 0);
    $filled = (int) ($grandTotal['filled'] ?? 0);
    $fillPct = $sanctioned > 0 ? (int) round(($filled / $sanctioned) * 100) : 0;

    $items = [
        [
            'key' => 'sanctioned',
            'label' => __('Sanctioned'),
            'value' => $grandTotal['sanctioned'] ?? null,
            'icon' => 'ri-building-4-line',
            'tone' => 'default',
        ],
        [
            'key' => 'regular',
            'label' => __('Regular'),
            'value' => $grandTotal['regular'] ?? null,
            'icon' => 'ri-user-follow-line',
            'tone' => 'default',
        ],
        [
            'key' => 'deputation',
            'label' => __('Deputation'),
            'value' => $grandTotal['deputation'] ?? null,
            'icon' => 'ri-user-shared-line',
            'tone' => 'default',
        ],
        [
            'key' => 'filled',
            'label' => __('Filled'),
            'value' => $grandTotal['filled'] ?? null,
            'icon' => 'ri-checkbox-circle-line',
            'tone' => 'filled',
        ],
        [
            'key' => 'vacant',
            'label' => __('Vacant'),
            'value' => $grandTotal['vacant'] ?? null,
            'icon' => 'ri-error-warning-line',
            'tone' => ((int) ($grandTotal['vacant'] ?? 0) > 0) ? 'vacant' : 'muted',
        ],
    ];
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
                    <span class="text-xs font-semibold text-textmuted dark:text-textmuted/50 tabular-nums">
                        {{ __('Fill rate') }}: {{ $fillPct }}%
                    </span>
                </div>
            </div>
        @endif
        <style>
            .hrms-strength-grand-bar-wrap .strength-grand-bar {
                display: flex;
                flex-wrap: nowrap;
                align-items: stretch;
                gap: 0.75rem;
                padding: 0;
                background: transparent;
                box-shadow: none;
                border: none;
                overflow-x: hidden;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item {
                display: flex;
                align-items: center;
                gap: 0.55rem;
                flex: 1 1 0;
                min-width: 0;
                padding: 0.85rem 0.75rem;
                border: none;
                border-radius: 14px;
                background: #fff;
                box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04);
            }
            @media (max-width: 575px) {
                .hrms-strength-grand-bar-wrap .strength-grand-bar {
                    flex-wrap: wrap;
                    overflow-x: visible;
                }
                .hrms-strength-grand-bar-wrap .strength-grand-bar__item {
                    flex: 1 1 calc(50% - 0.4rem);
                    min-width: calc(50% - 0.4rem);
                }
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__icon {
                flex-shrink: 0;
                width: 2.25rem;
                height: 2.25rem;
                border-radius: 10px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.05rem;
                color: #185fa5;
                background: #eef4ff;
            }
            @media (max-width: 767px) {
                .hrms-strength-grand-bar-wrap .strength-grand-bar__icon {
                    width: 2rem;
                    height: 2rem;
                    font-size: 0.95rem;
                }
                .hrms-strength-grand-bar-wrap .strength-grand-bar__value {
                    font-size: 1.15rem;
                }
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--filled .strength-grand-bar__icon {
                color: #0f766e;
                background: #e7f8f1;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--vacant .strength-grand-bar__icon {
                color: #c2410c;
                background: #fff1eb;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--muted .strength-grand-bar__icon {
                color: #64748b;
                background: #f1f5f9;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__copy {
                min-width: 0;
                display: flex;
                flex-direction: column;
                gap: 0.15rem;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__label {
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                color: #64748b;
                line-height: 1.2;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__value {
                font-family: 'Outfit', system-ui, sans-serif;
                font-size: 1.35rem;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                color: #0f1729;
                line-height: 1.1;
                letter-spacing: -0.02em;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--filled .strength-grand-bar__value {
                color: #0f766e;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--vacant .strength-grand-bar__value {
                color: #c2410c;
            }
            .hrms-strength-grand-bar-wrap .strength-grand-bar__item--muted .strength-grand-bar__value {
                color: #94a3b8;
            }
        </style>
        <div class="strength-grand-bar" role="region" aria-label="{{ $sectionTitle }}">
            @foreach($items as $item)
                <div class="strength-grand-bar__item strength-grand-bar__item--{{ $item['tone'] }}">
                    <span class="strength-grand-bar__icon" aria-hidden="true">
                        <i class="{{ $item['icon'] }}"></i>
                    </span>
                    <div class="strength-grand-bar__copy">
                        <span class="strength-grand-bar__label">{{ $item['label'] }}</span>
                        <span class="strength-grand-bar__value">{{ $formatNum($item['value']) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
