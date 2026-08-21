{{-- ESS leave balances — vertical stacked bars + SUMMARY (registry Integrated Assessment Overview style). --}}
@props([
    'balances' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12',
])

@php
    $chartId = 'hrms-ess-leave-balance';
    $summaryId = $chartId.'-summary';
    $labels = $balances['labels'] ?? [];
    $fullNames = $balances['fullNames'] ?? $labels;
    $remaining = $balances['remaining'] ?? [];
    $used = $balances['used'] ?? [];
    $totals = $balances['totals'] ?? [
        'remaining' => array_sum(array_map('intval', $remaining)),
        'used' => array_sum(array_map('intval', $used)),
    ];
    $hasData = count($labels) > 0;
    $remainingLabel = __('Remaining');
    $usedLabel = __('Used');
    $daysLabel = __('days');
    $yAxisTitle = __('Number of Days');
    $emptyText = __('No leave balances available for this year.');
    /** Remaining = green, Used = amber (avoid brand blue on this chart). */
    $seriesColors = ['#22c55e', '#f59e0b'];
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col h-full min-h-0']) }}>
    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi hrms-dashboard-chart-panel hrms-analytics-combo-card border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1 min-h-0" style="margin-bottom: 0;">
        <div class="box-header justify-between shrink-0">
            <div class="box-title flex items-center gap-2">
                <i class="ri-bar-chart-grouped-line text-primary"></i>
                {{ __('Leave balances') }}
            </div>
            @if(filled($actionUrl ?? null))
                <a href="{{ $actionUrl }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">
                    {{ $actionLabel ?? __('View All') }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                </a>
            @endif
        </div>
        <div class="box-body hrms-dashboard-chart-panel__body hrms-analytics-combo-body flex flex-col gap-3 !pb-4 p-4 md:p-5">
            <div class="hrms-analytics-combo-chart-wrap shrink-0">
                <div
                    id="{{ $chartId }}"
                    class="hrms-ess-leave-balance-chart hrms-analytics-combo-chart w-full"
                    wire:ignore
                    role="img"
                    aria-label="{{ __('Leave balances stacked bar chart') }}"
                ></div>
            </div>

            <div class="hrms-analytics-combo-divider shrink-0" aria-hidden="true">
                <span>{{ __('Summary') }}</span>
            </div>

            <div
                id="{{ $summaryId }}"
                class="hrms-analytics-combo-breakdown shrink-0"
                aria-label="{{ __('Leave balances summary totals') }}"
            ></div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script src="{{ asset('build/assets/libs/apexcharts/apexcharts.min.js') }}" data-navigate-track="reload"></script>
    @endpush
@endonce

@push('scripts')
<script data-navigate-once>
(function () {
    const chartId = @json($chartId);
    const summaryId = @json($summaryId);
    let labels = @json($labels);
    let fullNames = @json($fullNames);
    let remaining = @json($remaining);
    let used = @json($used);
    let totals = @json($totals);
    const seriesColors = @json($seriesColors);
    const remainingLabel = @json($remainingLabel);
    const usedLabel = @json($usedLabel);
    const daysLabel = @json($daysLabel);
    const yAxisTitle = @json($yAxisTitle);
    const emptyText = @json($emptyText);
    const chartHeight = 320;

    function formatDayAxisLabel(val) {
        const num = Math.round(Number(val));
        if (!Number.isFinite(num)) return val;
        if (num >= 1000) {
            const k = num / 1000;
            return (k % 1 === 0 ? String(k) : k.toFixed(1)) + 'K';
        }
        return num.toLocaleString();
    }

    function niceIntegerAxisMax(rawMax, preferredTicks) {
        preferredTicks = preferredTicks || 5;
        const value = Math.max(0, Number(rawMax) || 0);
        if (value <= 0) return preferredTicks;
        const padded = Math.ceil(value * 1.05);
        const roughStep = padded / preferredTicks;
        const magnitude = Math.pow(10, Math.floor(Math.log10(Math.max(roughStep, 1))));
        const normalized = roughStep / magnitude;
        let niceNorm = 10;
        if (normalized <= 1) niceNorm = 1;
        else if (normalized <= 2) niceNorm = 2;
        else if (normalized <= 5) niceNorm = 5;
        const step = Math.max(1, niceNorm * magnitude);
        return Math.ceil(padded / step) * step;
    }

    function buildSummaryHtml() {
        const rows = [
            { label: remainingLabel, count: Math.round(Number(totals.remaining) || 0), color: seriesColors[0] },
            { label: usedLabel, count: Math.round(Number(totals.used) || 0), color: seriesColors[1] },
        ];
        const total = rows.reduce(function (sum, row) { return sum + (Number(row.count) || 0); }, 0);

        return rows.map(function (row) {
            const count = Number(row.count) || 0;
            const pct = total > 0 ? (count / total) * 100 : 0;
            const widthPct = Math.max(pct, count > 0 ? 4 : 0);
            const label = row.label || '—';

            return (
                '<div class="hrms-analytics-combo-bar-row">' +
                    '<span class="hrms-analytics-combo-bar-label" title="' + label + '">' + label + '</span>' +
                    '<div class="hrms-analytics-combo-bar-track" role="progressbar" aria-valuenow="' + pct.toFixed(1) + '" aria-valuemin="0" aria-valuemax="100" aria-label="' + label + '">' +
                        '<div class="hrms-analytics-combo-bar-fill" style="width:' + widthPct.toFixed(1) + '%;background-color:' + row.color + ';"></div>' +
                    '</div>' +
                    '<span class="hrms-analytics-combo-bar-value">' +
                        '<span class="font-semibold">' + pct.toFixed(1) + '%</span>' +
                        '<span class="text-textmuted dark:text-textmuted/50"> (' + count.toLocaleString() + ')</span>' +
                    '</span>' +
                '</div>'
            );
        }).join('');
    }

    function renderSummary() {
        const container = document.getElementById(summaryId);
        if (!container) return;
        container.innerHTML = buildSummaryHtml();
    }

    function render() {
        const el = document.getElementById(chartId);
        if (!el || typeof ApexCharts === 'undefined') return false;

        renderSummary();

        if (el._hrmsEssLeaveChart) {
            el._hrmsEssLeaveChart.destroy();
            el._hrmsEssLeaveChart = null;
        }

        if (!labels.length) {
            el._hrmsEssLeaveChart = new ApexCharts(el, {
                series: [],
                chart: {
                    type: 'bar',
                    height: chartHeight,
                    stacked: true,
                    toolbar: { show: false },
                    fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                },
                noData: {
                    text: emptyText,
                    align: 'center',
                    verticalAlign: 'middle',
                    style: {
                        color: '#8c9097',
                        fontSize: '13px',
                        fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                    },
                },
                xaxis: { categories: [] },
                yaxis: { min: 0, max: 10 },
            });
            el._hrmsEssLeaveChart.render();
            return true;
        }

        const maxStack = labels.reduce(function (max, _label, index) {
            const stack = (Number(remaining[index]) || 0) + (Number(used[index]) || 0);
            return Math.max(max, stack);
        }, 0);
        const yTickAmount = 5;
        const yMax = niceIntegerAxisMax(maxStack, yTickAmount);

        el._hrmsEssLeaveChart = new ApexCharts(el, {
            chart: {
                type: 'bar',
                height: chartHeight,
                stacked: true,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '52%',
                    borderRadius: 6,
                    borderRadiusApplication: 'end',
                    borderRadiusWhenStacked: 'last',
                },
            },
            dataLabels: { enabled: false },
            stroke: {
                show: true,
                width: 1,
                colors: ['transparent'],
            },
            series: [
                { name: remainingLabel, data: remaining.map(function (v) { return Math.round(Number(v) || 0); }) },
                { name: usedLabel, data: used.map(function (v) { return Math.round(Number(v) || 0); }) },
            ],
            colors: seriesColors,
            fill: { opacity: 1 },
            grid: {
                show: true,
                borderColor: 'rgba(119, 119, 142, 0.1)',
                strokeDashArray: 4,
                padding: { top: 8, right: 8, bottom: 0, left: 8 },
            },
            xaxis: {
                categories: labels,
                axisBorder: { show: true, color: 'rgba(119, 119, 142, 0.05)' },
                axisTicks: { show: true, borderType: 'solid', color: 'rgba(119, 119, 142, 0.05)', width: 6 },
                labels: {
                    rotate: 0,
                    rotateAlways: false,
                    hideOverlappingLabels: false,
                    trim: false,
                    style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 },
                },
            },
            yaxis: {
                min: 0,
                max: yMax,
                tickAmount: yTickAmount,
                forceNiceScale: true,
                decimalsInFloat: 0,
                title: {
                    text: yAxisTitle,
                    style: {
                        color: '#adb5be',
                        fontSize: '12px',
                        fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                        fontWeight: 600,
                    },
                },
                labels: {
                    style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 },
                    formatter: formatDayAxisLabel,
                },
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'center',
                fontWeight: 600,
                fontSize: '11px',
                labels: { colors: '#74767c' },
                markers: {
                    strokeWidth: 0,
                    size: 4,
                    shape: 'circle',
                    radius: 12,
                    offsetX: 0,
                    offsetY: 0,
                },
            },
            tooltip: {
                shared: true,
                intersect: false,
                x: {
                    formatter: function (_val, opts) {
                        const index = opts && typeof opts.dataPointIndex === 'number' ? opts.dataPointIndex : -1;
                        if (index >= 0 && fullNames[index]) {
                            return fullNames[index];
                        }
                        return labels[index] || '';
                    },
                },
                y: {
                    formatter: function (val) {
                        const n = Math.round(Number(val) || 0);
                        return n.toLocaleString() + ' ' + daysLabel;
                    },
                },
            },
        });
        el._hrmsEssLeaveChart.render();
        return true;
    }

    function boot() {
        if (!render()) window.setTimeout(boot, 120);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
    document.addEventListener('livewire:navigated', boot);
    window.hrmsEssCharts = window.hrmsEssCharts || {};
    window.hrmsEssCharts.updateLeave = function (data) {
        labels = (data && data.labels) || [];
        fullNames = (data && data.fullNames) || labels;
        remaining = (data && data.remaining) || [];
        used = (data && data.used) || [];
        totals = (data && data.totals) || {
            remaining: remaining.reduce(function (sum, v) { return sum + (Number(v) || 0); }, 0),
            used: used.reduce(function (sum, v) { return sum + (Number(v) || 0); }, 0),
        };
        render();
    };
})();
</script>
@endpush
