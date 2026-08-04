{{-- Six-month attendance chart — stacked bars per sheet status. --}}
@props([
    'trends' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-6',
])

@php
    $chartId = 'hrms-attendance-monthly-'.uniqid();
    $labels = $trends['labels'] ?? [];
    $series = $trends['series'] ?? [];
    $chartColors = array_column($series, 'color');
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col h-full min-h-0']) }}>
    <div class="dashboard-section-header mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between shrink-0">
        <h3 class="dashboard-section-title mb-0">{{ __('Attendance graph') }}</h3>
        @if(filled($actionUrl ?? null))
            <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                {{ $actionLabel ?? __('View all') }} →
            </a>
        @endif
    </div>

    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi hrms-dashboard-chart-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1 min-h-0">
        <div class="box-body p-4 md:p-5 hrms-dashboard-chart-panel__body">
            <div id="{{ $chartId }}" class="hrms-attendance-trends-chart w-full flex-1 min-h-0" wire:ignore></div>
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
    const labels = @json($labels);
    const series = @json($series);
    const colors = @json($chartColors);

    function resolveChartHeight(el) {
        return Math.max(360, Math.floor(el.clientHeight || 360));
    }

    function bindChartResize(el, updateHeight) {
        if (el._hrmsResizeObs) {
            return;
        }

        const observer = new ResizeObserver(function () {
            updateHeight();
        });
        observer.observe(el);
        el._hrmsResizeObs = observer;
    }

    function renderAttendanceMonthlyChart() {
        const el = document.getElementById(chartId);
        if (! el || typeof ApexCharts === 'undefined') {
            return false;
        }

        const chartHeight = resolveChartHeight(el);

        if (el._hrmsAttendanceChart) {
            el._hrmsAttendanceChart.destroy();
        }

        const options = {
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
                    borderRadius: 3,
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
                title: {
                    text: @json(__('Months')),
                    style: { color: '#526080', fontSize: '12px', fontWeight: 600 },
                },
                labels: {
                    style: { colors: '#526080', fontSize: '12px', fontWeight: 500 },
                },
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            yaxis: {
                min: 0,
                max: 100,
                tickAmount: 5,
                title: {
                    text: @json(__('Attendance %')),
                    style: { color: '#526080', fontSize: '12px', fontWeight: 600 },
                },
                labels: {
                    style: { colors: '#526080', fontSize: '12px', fontWeight: 500 },
                    formatter: function (val) {
                        var n = Number(val);
                        if (!isFinite(n)) n = 0;
                        return Math.round(n) + '%';
                    },
                },
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 4,
                xaxis: { lines: { show: false } },
            },
            legend: {
                position: 'top',
                horizontalAlign: 'left',
                fontSize: '11px',
                markers: { radius: 12, width: 10, height: 10 },
                itemMargin: { horizontal: 10, vertical: 4 },
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function (val) {
                        var n = Number(val);
                        if (!isFinite(n)) n = 0;
                        return n.toFixed(1) + '%';
                    },
                },
            },
        };

        el._hrmsAttendanceChart = new ApexCharts(el, options);
        el._hrmsAttendanceChart.render();

        bindChartResize(el, function () {
            if (! el._hrmsAttendanceChart) {
                return;
            }

            const nextHeight = resolveChartHeight(el);
            el._hrmsAttendanceChart.updateOptions({ chart: { height: nextHeight } }, false, true);
        });

        return true;
    }

    function boot() {
        if (! renderAttendanceMonthlyChart()) {
            window.setTimeout(boot, 120);
        }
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
