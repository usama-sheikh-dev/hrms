{{-- Sanctioned Statistics — Certificate Overview style: donut + legend + Filled/Vacant/Total by employment type --}}
@props([
    'overview' => null,
    'grandTotal' => [],
    'dataset' => null,
    'title' => null,
    'showTitle' => true,
    'actionUrl' => null,
    'actionLabel' => null,
])

@php
    $overviewData = is_array($overview) ? $overview : [];
    $types = array_values(array_filter(
        $overviewData['types'] ?? [],
        static fn ($row): bool => is_array($row),
    ));
    $totals = is_array($overviewData['totals'] ?? null) ? $overviewData['totals'] : [
        'total' => 0,
        'filled' => 0,
        'vacant' => 0,
        'fillRate' => 0,
    ];

    $sectionTitle = $title ?? __('Sanctioned Statistics');
    $fillPct = (int) ($totals['fillRate'] ?? 0);
    $centerTotal = (int) ($totals['total'] ?? 0);
    $hasTypes = $types !== [];
    $headerActionUrl = filled($actionUrl)
        ? (string) $actionUrl
        : \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH);
    $headerActionLabel = $actionLabel ?? __('View All');

    $blockId = 'hrms-strength-overview-'.substr(md5(uniqid((string) mt_rand(), true)), 0, 10);
    $chartId = $blockId.'-chart';
    $legendId = $blockId.'-legend';
    $breakdownId = $blockId.'-breakdown';

    $chartPayload = [
        'types' => array_map(static function (array $row): array {
            return [
                'key' => (string) ($row['key'] ?? ''),
                'label' => (string) ($row['label'] ?? '—'),
                'color' => (string) ($row['color'] ?? '#4b62be'),
                'total' => (int) ($row['total'] ?? 0),
                'filled' => (int) ($row['filled'] ?? 0),
                'vacant' => (int) ($row['vacant'] ?? 0),
                'regular' => (int) ($row['regular'] ?? 0),
                'deputation' => (int) ($row['deputation'] ?? 0),
                'fillRate' => (int) ($row['fillRate'] ?? 0),
            ];
        }, $types),
        'totals' => [
            'total' => $centerTotal,
            'filled' => (int) ($totals['filled'] ?? 0),
            'vacant' => (int) ($totals['vacant'] ?? 0),
            'fillRate' => $fillPct,
        ],
    ];
@endphp

@if($hasTypes)
    <div {{ $attributes->class(['hrms-strength-grand-bar-wrap', 'hrms-strength-overview', 'h-full', 'flex', 'flex-col', 'min-h-0']) }} data-strength-overview-id="{{ $blockId }}">
        <div class="box hrms-ref-panel hrms-strength-overview-card border border-slate-200/90 rounded-xl bg-white overflow-hidden mb-0 flex-1 min-h-0 flex flex-col h-full">
            @if($showTitle)
                <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                    <div class="box-title flex items-center gap-2 mb-0">
                        <i class="ri-pie-chart-2-line text-primary"></i>
                        {{ $sectionTitle }}
                    </div>
                    <a
                        href="{{ $headerActionUrl }}"
                        class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm"
                        aria-label="{{ __('View sanctioned strength details') }}"
                    >
                        {{ $headerActionLabel }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                    </a>
                </div>
            @endif
            <div class="box-body !pt-0 !pb-4 !px-4 md:!px-5 flex flex-col gap-3 flex-1">
                <div class="hrms-strength-overview-chart-layout shrink-0">
                    <div class="hrms-strength-overview-donut-wrap">
                        <div
                            id="{{ $chartId }}"
                            class="hrms-strength-overview-chart w-full flex justify-center"
                            wire:ignore
                            role="img"
                            aria-label="{{ __('Sanctioned strength by employment type') }}"
                        ></div>
                    </div>
                    <div
                        id="{{ $legendId }}"
                        class="hrms-strength-overview-legend"
                        aria-label="{{ __('Employment type legend') }}"
                    ></div>
                </div>

                <div class="hrms-strength-overview-divider shrink-0" aria-hidden="true">
                    <span>{{ __('Type breakdown') }}</span>
                </div>

                <div
                    id="{{ $breakdownId }}"
                    class="hrms-strength-overview-breakdown shrink-0"
                    aria-label="{{ __('Filled, vacant and total by employment type') }}"
                ></div>
            </div>
        </div>

        <style>
            .hrms-strength-overview-card {
                box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04);
            }
            /* Match registry Certificate Overview .box-header */
            .hrms-strength-overview-card > .box-header {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                flex-wrap: wrap !important;
                gap: 0.5rem !important;
                border-bottom: 1px solid #e2e8f5 !important;
                padding: 1rem 1.25rem !important;
                background: transparent !important;
            }
            .hrms-strength-overview-card > .box-header .box-title {
                font-family: 'Outfit', system-ui, sans-serif !important;
                font-weight: 700 !important;
                font-size: 0.875rem !important;
                line-height: 1.4 !important;
                color: #0f1729 !important;
                margin: 0 !important;
                text-transform: none !important;
                letter-spacing: normal !important;
            }
            .hrms-strength-overview-card > .box-header .box-title i {
                display: inline-flex !important;
                color: #4b62be !important;
            }
            .hrms-strength-overview-chart-layout {
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: center;
                gap: 1.25rem;
                width: 100%;
                min-height: 240px;
            }
            .hrms-strength-overview-donut-wrap {
                flex: 0 0 auto;
                max-width: 250px;
                width: 100%;
                min-width: 0;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .hrms-strength-overview-chart {
                min-height: 240px;
                width: 100%;
                overflow: visible !important;
            }
            .hrms-strength-overview-chart .apexcharts-canvas,
            .hrms-strength-overview-chart .apexcharts-svg,
            .hrms-strength-overview-chart .apexcharts-datalabels-group,
            .hrms-strength-overview-chart .apexcharts-datalabel-label,
            .hrms-strength-overview-chart .apexcharts-datalabel-value {
                overflow: visible !important;
            }
            /* Attachment parity: Total = bold heading, count = smaller normal text */
            .hrms-strength-overview-chart .apexcharts-datalabel-label,
            .hrms-strength-overview-chart .apexcharts-datalabels-group .apexcharts-text.apexcharts-datalabel-label {
                font-size: 22px !important;
                font-weight: 700 !important;
                fill: #1e293b !important;
                opacity: 1 !important;
            }
            .hrms-strength-overview-chart .apexcharts-datalabel-value,
            .hrms-strength-overview-chart .apexcharts-datalabels-group .apexcharts-text.apexcharts-datalabel-value {
                font-size: 17px !important;
                font-weight: 700 !important;
                fill: #1e293b !important;
                opacity: 1 !important;
            }
            .hrms-strength-overview-legend {
                flex: 0 1 auto;
                min-width: 0;
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 0.4375rem;
            }
            .hrms-strength-overview-legend-item {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                min-width: 0;
                border: none;
                background: transparent;
                padding: 0.125rem 0;
                margin: 0;
                text-align: left;
                cursor: pointer;
                user-select: none;
                transition: opacity 0.15s ease, color 0.15s ease;
            }
            .hrms-strength-overview-legend-item:hover .hrms-strength-overview-legend-label {
                color: #0f1729;
            }
            .hrms-strength-overview-legend-item:focus-visible {
                outline: 2px solid #185fa5;
                outline-offset: 2px;
                border-radius: 0.25rem;
            }
            .hrms-strength-overview-legend-item--inactive {
                opacity: 0.45;
            }
            .hrms-strength-overview-legend-item--inactive .hrms-strength-overview-legend-label {
                text-decoration: line-through;
                color: #94a3b8;
            }
            .hrms-strength-overview-legend-marker {
                width: 0.5rem;
                height: 0.5rem;
                border-radius: 9999px;
                flex-shrink: 0;
            }
            .hrms-strength-overview-legend-label {
                font-size: 0.6875rem;
                font-weight: 500;
                color: #526080;
                line-height: 1.3;
                white-space: nowrap;
            }
            .hrms-strength-overview-chart-layout--stacked {
                flex-direction: column;
                align-items: stretch;
            }
            .hrms-strength-overview-chart-layout--stacked .hrms-strength-overview-donut-wrap {
                max-width: none;
                width: 100%;
            }
            .hrms-strength-overview-chart-layout--stacked .hrms-strength-overview-legend {
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: center;
                gap: 0.5rem 1rem;
            }
            .hrms-strength-overview-chart-layout--stacked .hrms-strength-overview-legend-label {
                white-space: normal;
            }
            .hrms-strength-overview-divider {
                position: relative;
                display: flex;
                align-items: center;
                margin: 0.125rem 0;
            }
            .hrms-strength-overview-divider::before {
                content: '';
                position: absolute;
                left: 0;
                right: 0;
                top: 50%;
                height: 1px;
                background: #e2e8f5;
            }
            .hrms-strength-overview-divider span {
                position: relative;
                padding-right: 0.625rem;
                background: #ffffff;
                font-size: 0.5625rem;
                font-weight: 700;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: #94a3b8;
            }
            .hrms-strength-overview-breakdown {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }
            .hrms-strength-type-row {
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
                min-width: 0;
            }
            .hrms-strength-type-row__head {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                min-width: 0;
            }
            .hrms-strength-type-row__marker {
                width: 0.5rem;
                height: 0.5rem;
                border-radius: 9999px;
                flex-shrink: 0;
            }
            .hrms-strength-type-row__label {
                flex: 1 1 auto;
                min-width: 0;
                font-size: 0.75rem;
                font-weight: 600;
                color: #0f1729;
                line-height: 1.25;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .hrms-strength-type-row__meta {
                flex-shrink: 0;
                font-size: 0.6875rem;
                font-weight: 600;
                color: #526080;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
            }
            .hrms-strength-type-row__meta strong {
                color: #0f1729;
                font-weight: 700;
            }
            .hrms-strength-type-row__meta .is-filled {
                color: #0f766e;
            }
            .hrms-strength-type-row__meta .is-vacant {
                color: #c2410c;
            }
            .hrms-strength-type-row__track {
                display: flex;
                width: 100%;
                height: 0.4rem;
                border-radius: 9999px;
                background: #e2e8f5;
                overflow: hidden;
            }
            .hrms-strength-type-row__seg {
                height: 100%;
                min-width: 0;
                transition: width 0.35s ease;
            }
            .hrms-strength-type-row__seg--filled {
                background: #0f766e;
            }
            .hrms-strength-type-row__seg--vacant {
                background: #fb923c;
            }
            @media (max-width: 639px) {
                .hrms-strength-type-row__head {
                    flex-wrap: wrap;
                    gap: 0.25rem 0.5rem;
                }
                .hrms-strength-type-row__meta {
                    width: 100%;
                    padding-left: 1rem;
                    white-space: normal;
                }
            }
        </style>
    </div>

    @once
        @push('scripts')
            <script src="{{ asset('build/assets/libs/apexcharts/apexcharts.min.js') }}" data-navigate-track="reload"></script>
        @endpush
    @endonce

    @push('scripts')
        <script data-navigate-track="reload">
            (function () {
                const chartId = @json($chartId);
                const legendId = @json($legendId);
                const breakdownId = @json($breakdownId);
                const payload = @json($chartPayload);
                const centerLabel = @json(__('Total'));
                const filledLabel = @json(__('Filled'));
                const vacantLabel = @json(__('Vacant'));
                const totalLabel = @json(__('Total'));
                const emptyText = @json(__('No sanctioned strength data available'));
                const chartHeight = 240;

                function types() {
                    return Array.isArray(payload.types) ? payload.types : [];
                }

                function totals() {
                    return payload.totals || { total: 0, filled: 0, vacant: 0, fillRate: 0 };
                }

                function formatNum(value) {
                    return Number(value || 0).toLocaleString();
                }

                function escapeHtml(value) {
                    return String(value == null ? '' : value)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                function renderLegend() {
                    const container = document.getElementById(legendId);
                    if (!container) return;

                    container.innerHTML = types().map(function (row, index) {
                        const label = escapeHtml(row.label || row.key || '—');
                        const color = row.color || '#4b62be';
                        return (
                            '<button type="button" class="hrms-strength-overview-legend-item" data-series-index="' + index + '" aria-pressed="true" title="Toggle ' + label + '">' +
                                '<span class="hrms-strength-overview-legend-marker" style="background-color:' + color + ';" aria-hidden="true"></span>' +
                                '<span class="hrms-strength-overview-legend-label">' + label + '</span>' +
                            '</button>'
                        );
                    }).join('');

                    syncLegendActiveState();
                }

                function syncLegendActiveState() {
                    const chartEl = document.getElementById(chartId);
                    const chart = chartEl && chartEl._hrmsStrengthOverviewChart;
                    const container = document.getElementById(legendId);
                    if (!container) return;

                    const collapsed = (chart && chart.w && chart.w.globals && chart.w.globals.collapsedSeriesIndices) || [];
                    container.querySelectorAll('.hrms-strength-overview-legend-item').forEach(function (item) {
                        const index = parseInt(item.getAttribute('data-series-index'), 10);
                        const isHidden = collapsed.indexOf(index) !== -1;
                        item.classList.toggle('hrms-strength-overview-legend-item--inactive', isHidden);
                        item.setAttribute('aria-pressed', isHidden ? 'false' : 'true');
                    });
                }

                function ensureLegendInteractions() {
                    const container = document.getElementById(legendId);
                    if (!container || container.dataset.bound === '1') return;
                    container.dataset.bound = '1';

                    function toggleSeries(item) {
                        const chartEl = document.getElementById(chartId);
                        const chart = chartEl && chartEl._hrmsStrengthOverviewChart;
                        if (!chart || !item) return;

                        const index = parseInt(item.getAttribute('data-series-index'), 10);
                        const row = types()[index];
                        if (!row || Number.isNaN(index)) return;

                        try {
                            const seriesName = (chart.w && chart.w.globals && chart.w.globals.seriesNames && chart.w.globals.seriesNames[index])
                                || row.label
                                || row.key;
                            if (typeof chart.toggleSeries === 'function') {
                                chart.toggleSeries(seriesName);
                            }
                        } catch (error) {
                            console.warn('Failed to toggle sanctioned strength series:', error);
                        }

                        requestAnimationFrame(syncLegendActiveState);
                    }

                    container.addEventListener('click', function (event) {
                        const item = event.target.closest('.hrms-strength-overview-legend-item');
                        if (!item || !container.contains(item)) return;
                        toggleSeries(item);
                    });

                    container.addEventListener('keydown', function (event) {
                        if (event.key !== 'Enter' && event.key !== ' ') return;
                        const item = event.target.closest('.hrms-strength-overview-legend-item');
                        if (!item || !container.contains(item)) return;
                        event.preventDefault();
                        toggleSeries(item);
                    });
                }

                function renderBreakdown() {
                    const container = document.getElementById(breakdownId);
                    if (!container) return;

                    container.innerHTML = types().map(function (row) {
                        const total = Math.max(0, Number(row.total) || 0);
                        const filled = Math.max(0, Number(row.filled) || 0);
                        const vacant = Math.max(0, Number(row.vacant) || Math.max(0, total - filled));
                        const filledPct = total > 0 ? (filled / total) * 100 : 0;
                        const vacantPct = total > 0 ? (vacant / total) * 100 : 0;
                        const label = escapeHtml(row.label || row.key || '—');
                        const color = row.color || '#4b62be';
                        const subline = (row.key === 'regular_deputation' && ((row.regular || 0) + (row.deputation || 0) > 0))
                            ? '<span class="text-textmuted dark:text-textmuted/50 font-medium"> · Reg ' + formatNum(row.regular) + ' / Dep ' + formatNum(row.deputation) + '</span>'
                            : '';

                        return (
                            '<div class="hrms-strength-type-row">' +
                                '<div class="hrms-strength-type-row__head">' +
                                    '<span class="hrms-strength-type-row__marker" style="background-color:' + color + ';" aria-hidden="true"></span>' +
                                    '<span class="hrms-strength-type-row__label" title="' + label + '">' + label + '</span>' +
                                    '<span class="hrms-strength-type-row__meta">' +
                                        '<span class="is-filled">' + filledLabel + ' <strong>' + formatNum(filled) + '</strong></span>' +
                                        ' · ' +
                                        '<span class="is-vacant">' + vacantLabel + ' <strong>' + formatNum(vacant) + '</strong></span>' +
                                        ' · ' +
                                        totalLabel + ' <strong>' + formatNum(total) + '</strong>' +
                                        subline +
                                    '</span>' +
                                '</div>' +
                                '<div class="hrms-strength-type-row__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + filledPct.toFixed(1) + '" aria-label="' + label + ' fill rate">' +
                                    '<div class="hrms-strength-type-row__seg hrms-strength-type-row__seg--filled" style="width:' + filledPct.toFixed(2) + '%;"></div>' +
                                    '<div class="hrms-strength-type-row__seg hrms-strength-type-row__seg--vacant" style="width:' + vacantPct.toFixed(2) + '%;"></div>' +
                                '</div>' +
                            '</div>'
                        );
                    }).join('');
                }

                function renderChart() {
                    const chartEl = document.getElementById(chartId);
                    if (!chartEl || typeof ApexCharts === 'undefined') return false;

                    const rows = types();
                    const series = rows.map(function (row) { return Math.max(0, Number(row.total) || 0); });
                    const labels = rows.map(function (row) { return row.label || row.key || '—'; });
                    const colors = rows.map(function (row) { return row.color || '#4b62be'; });
                    const total = Math.max(0, Number(totals().total) || series.reduce(function (sum, value) { return sum + value; }, 0));
                    const hasChartData = series.some(function (value) { return value > 0; });

                    if (chartEl._hrmsStrengthOverviewChart) {
                        try { chartEl._hrmsStrengthOverviewChart.destroy(); } catch (e) { /* ignore */ }
                        chartEl._hrmsStrengthOverviewChart = null;
                    }

                    const layoutEl = chartEl.closest('.hrms-strength-overview-chart-layout');
                    const legendOnBottom = typeof window !== 'undefined' && window.matchMedia('(max-width: 639px)').matches;
                    if (layoutEl) {
                        layoutEl.classList.toggle('hrms-strength-overview-chart-layout--stacked', legendOnBottom);
                    }

                    renderLegend();
                    renderBreakdown();

                    if (!hasChartData) {
                        chartEl._hrmsStrengthOverviewChart = new ApexCharts(chartEl, {
                            series: [],
                            chart: { type: 'donut', height: chartHeight, toolbar: { show: false } },
                            labels: [],
                            noData: {
                                text: emptyText,
                                align: 'center',
                                verticalAlign: 'middle',
                                style: { color: '#8c9097', fontSize: '13px', fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif' },
                            },
                        });
                        chartEl._hrmsStrengthOverviewChart.render();
                        ensureLegendInteractions();
                        return true;
                    }

                    chartEl._hrmsStrengthOverviewChart = new ApexCharts(chartEl, {
                        series: series,
                        chart: {
                            type: 'donut',
                            height: chartHeight,
                            toolbar: { show: false },
                            fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                        },
                        labels: labels,
                        colors: colors,
                        legend: { show: false },
                        plotOptions: {
                            pie: {
                                expandOnClick: false,
                                donut: {
                                    size: '75%',
                                    background: 'transparent',
                                    labels: {
                                        show: true,
                                        name: {
                                            show: true,
                                            fontSize: '22px',
                                            fontWeight: 700,
                                            color: '#1e293b',
                                            offsetY: -4,
                                        },
                                        value: {
                                            show: true,
                                            fontSize: '17px',
                                            fontWeight: 700,
                                            color: '#1e293b',
                                            offsetY: 6,
                                            formatter: function (val) {
                                                if (!total) return '0%';
                                                return ((Number(val) / total) * 100).toFixed(1) + '%';
                                            },
                                        },
                                        total: {
                                            show: true,
                                            showAlways: true,
                                            label: centerLabel,
                                            // Apex applies these to the count; label weight/size forced via CSS above.
                                            fontSize: '17px',
                                            fontWeight: 700,
                                            color: '#1e293b',
                                            formatter: function () {
                                                return total.toLocaleString();
                                            },
                                        },
                                    },
                                },
                            },
                        },
                        dataLabels: { enabled: false },
                        stroke: { width: 2, colors: ['#ffffff'] },
                        tooltip: {
                            enabled: true,
                            custom: function (ctx) {
                                const seriesIndex = ctx.seriesIndex;
                                if (seriesIndex == null || seriesIndex < 0) return '';
                                const row = rows[seriesIndex] || {};
                                const label = labels[seriesIndex] || '';
                                const value = series[seriesIndex] || 0;
                                const color = colors[seriesIndex] || '#5c67f7';
                                const pct = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                                return (
                                    '<div style="background:' + color + ';color:#fff;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:500;line-height:1.45;box-shadow:0 4px 12px rgba(15,23,42,0.18);">' +
                                        '<div style="font-weight:700;margin-bottom:2px;">' + label + '</div>' +
                                        totalLabel + ': ' + formatNum(value) + ' (' + pct + '%)<br>' +
                                        filledLabel + ': ' + formatNum(row.filled) + ' · ' +
                                        vacantLabel + ': ' + formatNum(row.vacant) +
                                    '</div>'
                                );
                            },
                        },
                        responsive: [{
                            breakpoint: 640,
                            options: {
                                chart: { height: chartHeight },
                                legend: { show: false },
                            },
                        }],
                    });

                    chartEl._hrmsStrengthOverviewChart.render();
                    ensureLegendInteractions();
                    return true;
                }

                function boot() {
                    if (renderChart()) return;
                    let attempts = 0;
                    const timer = setInterval(function () {
                        attempts += 1;
                        if (renderChart() || attempts >= 40) {
                            clearInterval(timer);
                        }
                    }, 100);
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', boot);
                } else {
                    boot();
                }

                document.addEventListener('livewire:navigated', boot);
            })();
        </script>
    @endpush
@endif
