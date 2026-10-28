{{-- ESS attendance trend (stacked bars). --}}
@props([
    'trend' => [],
    'emptyMessage' => null,
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-8',
])

@php
    $chartId = 'hrms-ess-attendance-trend';
    $emptyId = $chartId.'-empty';
    $labels = $trend['labels'] ?? [];
    $series = $trend['series'] ?? [];
    $binary = (bool) ($trend['binary'] ?? true);
    $hasData = count($labels) > 0 && count($series) > 0;
    $emptyMessage = $emptyMessage ?: __('No attendance trend data available.');
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col h-full min-h-0']) }}>
    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi hrms-dashboard-chart-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1 min-h-0" style="margin-bottom: 0;">
        <div class="box-header justify-between shrink-0">
            <div class="box-title flex items-center gap-2">
                <i class="ri-bar-chart-grouped-line text-primary"></i>
                {{ __('Attendance trend') }}
            </div>
            @if(filled($actionUrl ?? null))
                <a href="{{ $actionUrl }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">
                    {{ $actionLabel ?? __('View All') }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                </a>
            @endif
        </div>
        <div class="box-body p-4 md:p-5 hrms-dashboard-chart-panel__body">
            <div class="relative w-full flex-1 min-h-0" style="min-height: 280px;">
                <div id="{{ $chartId }}" class="hrms-ess-attendance-trend-chart w-full flex-1 min-h-0 {{ $hasData ? '' : 'hidden' }}" wire:ignore style="min-height: 280px;"></div>
                <div id="{{ $emptyId }}" class="{{ $hasData ? 'hidden' : 'flex' }} absolute inset-0 items-center justify-center text-sm text-textmuted px-4 text-center">
                    {{ $emptyMessage }}
                </div>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script src="{{ asset('build/assets/libs/apexcharts/apexcharts.min.js') }}" data-navigate-track="reload"></script>
    @endpush
@endonce

@pushOnce('scripts')
<script data-navigate-once>
(function () {
    const chartId = @json($chartId);
    const emptyId = @json($emptyId);
    const yesLabel = @json(__('Yes'));
    const dashLabel = @json(__('—'));
    window.hrmsEssCharts = window.hrmsEssCharts || {};

    function setEmpty(message, show) {
        const emptyEl = document.getElementById(emptyId);
        const chartEl = document.getElementById(chartId);
        if (emptyEl) {
            if (message) emptyEl.textContent = message;
            emptyEl.classList.toggle('hidden', !show);
            emptyEl.classList.toggle('flex', !!show);
        }
        if (chartEl) {
            chartEl.classList.toggle('hidden', !!show);
        }
    }

    function renderTrend(trend, emptyMessage) {
        const el = document.getElementById(chartId);
        if (!el || typeof ApexCharts === 'undefined') return false;

        const labels = (trend && trend.labels) || [];
        const series = (trend && trend.series) || [];
        const binary = !!(trend && trend.binary);
        const colors = series.map(function (item) { return item.color; }).filter(Boolean);
        const hasData = labels.length > 0 && series.length > 0;

        if (el._hrmsEssTrendChart) {
            el._hrmsEssTrendChart.destroy();
            el._hrmsEssTrendChart = null;
        }

        if (!hasData) {
            setEmpty(emptyMessage || @json(__('No attendance trend data available.')), true);
            return true;
        }

        setEmpty('', false);

        const yAxis = binary
            ? { min: 0, max: 1, tickAmount: 1, labels: { show: false } }
            : { min: 0, labels: { show: false } };

        // Bar charts force square Apex legend markers — use circular customHTML dots
        // (same pattern as Registration / Attendance Trends on the admin dashboard).
        const legendDotHtml = function () {
            return '<span class="registration-trends-legend-dot"></span>';
        };
        const legendMarkers = series.map(function () { return legendDotHtml; });

        el._hrmsEssTrendChart = new ApexCharts(el, {
            chart: {
                type: 'bar',
                height: 280,
                stacked: true,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    borderRadius: 8,
                    borderRadiusApplication: 'end',
                    borderRadiusWhenStacked: 'last',
                },
            },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 1, colors: ['#ffffff'] },
            series: series.map(function (item) {
                return { name: item.name, data: item.data };
            }),
            colors: colors.length ? colors : undefined,
            xaxis: {
                categories: labels,
                labels: {
                    style: { colors: '#526080', fontSize: '11px', fontWeight: 500 },
                    rotate: -35,
                    rotateAlways: false,
                },
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            yaxis: yAxis,
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 4,
                xaxis: { lines: { show: false } },
                yaxis: { lines: { show: false } },
            },
            legend: {
                show: true,
                showForSingleSeries: true,
                showForNullSeries: true,
                position: 'top',
                horizontalAlign: 'center',
                offsetX: 0,
                offsetY: 8,
                fontWeight: 600,
                fontSize: '11px',
                labels: { colors: '#74767c' },
                itemMargin: { horizontal: 10, vertical: 2 },
                markers: {
                    size: 4,
                    strokeWidth: 0,
                    offsetX: 0,
                    offsetY: 0,
                    customHTML: legendMarkers,
                },
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function (val) {
                        if (binary) {
                            return Number(val) > 0 ? yesLabel : dashLabel;
                        }
                        return Number(val || 0).toLocaleString();
                    },
                },
            },
        });
        el._hrmsEssTrendChart.render();
        return true;
    }

    window.hrmsEssCharts.updateTrend = function (trend, emptyMessage) {
        renderTrend(trend || {}, emptyMessage);
    };

    function boot() {
        if (!renderTrend(@json($trend), @json($emptyMessage))) window.setTimeout(boot, 120);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
    document.addEventListener('livewire:navigated', boot);
})();
</script>
@endpushOnce
