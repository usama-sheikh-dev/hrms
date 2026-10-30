{{-- Combo donut overview (Certificate Overview style) — employment type or office headcount. --}}
@props([
    'overview' => null,
    'title' => null,
    'icon' => 'ri-team-line',
    'showTitle' => true,
    'actionUrl' => null,
    'actionLabel' => null,
    'dividerLabel' => null,
    'chartAriaLabel' => null,
    'legendAriaLabel' => null,
    'breakdownAriaLabel' => null,
    'emptyMessage' => null,
])

@php
    $overviewData = is_array($overview) ? $overview : [];
    $types = array_values(array_filter(
        $overviewData['types'] ?? [],
        static fn ($row): bool => is_array($row),
    ));
    $totals = is_array($overviewData['totals'] ?? null) ? $overviewData['totals'] : ['total' => 0];
    $sectionTitle = $title ?? __('Employment by Type');
    $headerIcon = filled($icon) ? (string) $icon : 'ri-team-line';
    $breakdownDivider = $dividerLabel ?? __('Type breakdown');
    $ariaChart = $chartAriaLabel ?? __('Employees by employment type');
    $ariaLegend = $legendAriaLabel ?? __('Employment type legend');
    $ariaBreakdown = $breakdownAriaLabel ?? __('Employee count by employment type');
    $noDataText = $emptyMessage ?? __('No employee type data available');
    $centerTotal = (int) ($totals['total'] ?? 0);
    $hasTypes = $types !== [];

    $blockId = 'hrms-emp-type-overview-'.substr(md5(uniqid((string) mt_rand(), true)), 0, 10);
    $chartId = $blockId.'-chart';
    $legendId = $blockId.'-legend';
    $breakdownId = $blockId.'-breakdown';

    $chartPayload = [
        'types' => array_map(static function (array $row): array {
            return [
                'key' => (string) ($row['key'] ?? ''),
                'label' => (string) ($row['label'] ?? '—'),
                'color' => (string) ($row['color'] ?? '#4b62be'),
                'count' => (int) ($row['count'] ?? 0),
                'regular' => (int) ($row['regular'] ?? 0),
                'deputation' => (int) ($row['deputation'] ?? 0),
            ];
        }, $types),
        'totals' => [
            'total' => $centerTotal,
        ],
    ];
@endphp

@if($hasTypes)
    <div {{ $attributes->class(['hrms-employment-type-overview', 'hrms-strength-overview', 'h-full', 'flex', 'flex-col', 'min-h-0']) }} data-emp-type-overview-id="{{ $blockId }}">
        <div class="box hrms-ref-panel hrms-strength-overview-card border border-slate-200/90 rounded-xl bg-white overflow-hidden mb-0 flex-1 min-h-0 flex flex-col h-full">
            @if($showTitle)
                <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                    <div class="box-title flex items-center gap-2 mb-0">
                        <i class="{{ $headerIcon }} text-primary"></i>
                        {{ $sectionTitle }}
                    </div>
                    @if(filled($actionUrl ?? null))
                        <a href="{{ $actionUrl }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">
                            {{ $actionLabel ?? __('View All') }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                        </a>
                    @endif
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
                            aria-label="{{ $ariaChart }}"
                        ></div>
                    </div>
                    <div
                        id="{{ $legendId }}"
                        class="hrms-strength-overview-legend"
                        aria-label="{{ $ariaLegend }}"
                    ></div>
                </div>

                <div class="hrms-strength-overview-divider shrink-0" aria-hidden="true">
                    <span>{{ $breakdownDivider }}</span>
                </div>

                <div
                    id="{{ $breakdownId }}"
                    class="hrms-strength-overview-breakdown shrink-0"
                    aria-label="{{ $ariaBreakdown }}"
                ></div>
            </div>
        </div>

        {{-- Layout/header styles shared with Sanctioned Statistics (same class names). --}}
        <style>
            .hrms-strength-overview-card {
                box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04);
            }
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
            .hrms-strength-overview-chart .apexcharts-datalabel-label {
                font-size: 20px !important;
                font-weight: 600 !important;
                fill: #495057 !important;
                opacity: 1 !important;
            }
            .hrms-strength-overview-chart .apexcharts-datalabel-value {
                font-size: 22px !important;
                font-weight: 600 !important;
                fill: #495057 !important;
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
            /* Match Sanctioned Statistics stacked type rows (label/meta above, bar below). */
            .hrms-employment-type-overview .hrms-strength-overview-breakdown {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }
            .hrms-employment-type-overview .hrms-strength-type-row {
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
                min-width: 0;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__head {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                min-width: 0;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__marker {
                width: 0.5rem;
                height: 0.5rem;
                border-radius: 9999px;
                flex-shrink: 0;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__label {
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
            .hrms-employment-type-overview .hrms-strength-type-row__meta {
                flex-shrink: 0;
                font-size: 0.6875rem;
                font-weight: 600;
                color: #526080;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__meta strong {
                color: #0f1729;
                font-weight: 700;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__track {
                display: flex;
                width: 100%;
                height: 0.4rem;
                border-radius: 9999px;
                background: #e2e8f5;
                overflow: hidden;
            }
            .hrms-employment-type-overview .hrms-strength-type-row__seg {
                height: 100%;
                min-width: 0;
                transition: width 0.35s ease;
            }
            @media (max-width: 639px) {
                .hrms-employment-type-overview .hrms-strength-type-row__head {
                    flex-wrap: wrap;
                    gap: 0.25rem 0.5rem;
                }
                .hrms-employment-type-overview .hrms-strength-type-row__meta {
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
                const employeesLabel = @json(__('Employees'));
                const emptyText = @json($noDataText);
                const chartHeight = 240;

                function types() {
                    return Array.isArray(payload.types) ? payload.types : [];
                }

                function totals() {
                    return payload.totals || { total: 0 };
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
                    const chart = chartEl && chartEl._hrmsEmpTypeOverviewChart;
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
                        const chart = chartEl && chartEl._hrmsEmpTypeOverviewChart;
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
                            console.warn('Failed to toggle employment type series:', error);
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

                    const grandTotal = Math.max(0, Number(totals().total) || 0)
                        || types().reduce(function (sum, row) { return sum + (Number(row.count) || 0); }, 0);

                    container.innerHTML = types().map(function (row) {
                        const count = Math.max(0, Number(row.count) || 0);
                        const pct = grandTotal > 0 ? (count / grandTotal) * 100 : 0;
                        const widthPct = Math.max(pct, count > 0 ? 4 : 0);
                        const remainderPct = Math.max(0, 100 - widthPct);
                        const label = escapeHtml(row.label || row.key || '—');
                        const color = row.color || '#4b62be';
                        const subline = (row.key === 'regular_deputation' && ((row.regular || 0) + (row.deputation || 0) > 0))
                            ? '<span class="text-textmuted dark:text-textmuted/50 font-medium"> · Reg ' + formatNum(row.regular) + ' / Dep ' + formatNum(row.deputation) + '</span>'
                            : '';

                        // Same stacked layout as Sanctioned Statistics: head (marker + label + meta), then bar.
                        return (
                            '<div class="hrms-strength-type-row">' +
                                '<div class="hrms-strength-type-row__head">' +
                                    '<span class="hrms-strength-type-row__marker" style="background-color:' + color + ';" aria-hidden="true"></span>' +
                                    '<span class="hrms-strength-type-row__label" title="' + label + '">' + label + '</span>' +
                                    '<span class="hrms-strength-type-row__meta">' +
                                        employeesLabel + ' <strong>' + formatNum(count) + '</strong>' +
                                        ' · ' +
                                        '<strong>' + pct.toFixed(1) + '%</strong>' +
                                        subline +
                                    '</span>' +
                                '</div>' +
                                '<div class="hrms-strength-type-row__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct.toFixed(1) + '" aria-label="' + label + '">' +
                                    '<div class="hrms-strength-type-row__seg" style="width:' + widthPct.toFixed(2) + '%;background-color:' + color + ';"></div>' +
                                    '<div class="hrms-strength-type-row__seg" style="width:' + remainderPct.toFixed(2) + '%;background-color:transparent;" aria-hidden="true"></div>' +
                                '</div>' +
                            '</div>'
                        );
                    }).join('');
                }

                function renderChart() {
                    const chartEl = document.getElementById(chartId);
                    if (!chartEl || typeof ApexCharts === 'undefined') return false;

                    const rows = types();
                    const series = rows.map(function (row) { return Math.max(0, Number(row.count) || 0); });
                    const labels = rows.map(function (row) { return row.label || row.key || '—'; });
                    const colors = rows.map(function (row) { return row.color || '#4b62be'; });
                    const total = Math.max(0, Number(totals().total) || series.reduce(function (sum, value) { return sum + value; }, 0));
                    const hasChartData = series.some(function (value) { return value > 0; });

                    if (chartEl._hrmsEmpTypeOverviewChart) {
                        try { chartEl._hrmsEmpTypeOverviewChart.destroy(); } catch (e) { /* ignore */ }
                        chartEl._hrmsEmpTypeOverviewChart = null;
                    }

                    const layoutEl = chartEl.closest('.hrms-strength-overview-chart-layout');
                    const legendOnBottom = typeof window !== 'undefined' && window.matchMedia('(max-width: 639px)').matches;
                    if (layoutEl) {
                        layoutEl.classList.toggle('hrms-strength-overview-chart-layout--stacked', legendOnBottom);
                    }

                    renderLegend();
                    renderBreakdown();

                    if (!hasChartData) {
                        chartEl._hrmsEmpTypeOverviewChart = new ApexCharts(chartEl, {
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
                        chartEl._hrmsEmpTypeOverviewChart.render();
                        ensureLegendInteractions();
                        return true;
                    }

                    chartEl._hrmsEmpTypeOverviewChart = new ApexCharts(chartEl, {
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
                                            fontSize: '20px',
                                            fontWeight: 600,
                                            color: '#495057',
                                            offsetY: -4,
                                        },
                                        value: {
                                            show: true,
                                            fontSize: '18px',
                                            fontWeight: 600,
                                            color: '#495057',
                                            offsetY: 8,
                                            formatter: function (val) {
                                                if (!total) return '0%';
                                                return ((Number(val) / total) * 100).toFixed(1) + '%';
                                            },
                                        },
                                        total: {
                                            show: true,
                                            showAlways: true,
                                            label: centerLabel,
                                            fontSize: '22px',
                                            fontWeight: 600,
                                            color: '#495057',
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
                                let extra = '';
                                if (row.key === 'regular_deputation') {
                                    extra = '<br>Reg: ' + formatNum(row.regular) + ' · Dep: ' + formatNum(row.deputation);
                                }
                                return (
                                    '<div style="background:' + color + ';color:#fff;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:500;line-height:1.45;box-shadow:0 4px 12px rgba(15,23,42,0.18);">' +
                                        '<div style="font-weight:700;margin-bottom:2px;">' + label + '</div>' +
                                        employeesLabel + ': ' + formatNum(value) + ' (' + pct + '%)' +
                                        extra +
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

                    chartEl._hrmsEmpTypeOverviewChart.render();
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
