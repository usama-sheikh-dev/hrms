{{-- ESS daily attendance trend (stacked bars) — last 14 days. --}}
@props([
    'trend' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-8',
])

@php
    $chartId = 'hrms-ess-attendance-trend-'.uniqid();
    $labels = $trend['labels'] ?? [];
    $series = $trend['series'] ?? [];
    $colors = array_column($series, 'color');
    $hasData = count($labels) > 0 && count($series) > 0;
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
            @if($hasData)
                <div id="{{ $chartId }}" class="hrms-ess-attendance-trend-chart w-full flex-1 min-h-0" wire:ignore style="min-height: 280px;"></div>
            @else
                <div class="flex h-full min-h-[280px] items-center justify-center text-sm text-textmuted">
                    {{ __('No attendance trend data available.') }}
                </div>
            @endif
        </div>
    </div>
</div>

@if($hasData)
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
        const colors = @json($colors);

        function render() {
            const el = document.getElementById(chartId);
            if (!el || typeof ApexCharts === 'undefined') return false;

            if (el._hrmsEssTrendChart) {
                el._hrmsEssTrendChart.destroy();
            }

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
                    labels: {
                        style: { colors: '#526080', fontSize: '11px', fontWeight: 500 },
                        rotate: -35,
                        rotateAlways: false,
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                },
                yaxis: {
                    min: 0,
                    max: 1,
                    tickAmount: 1,
                    labels: {
                        show: false,
                    },
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 4,
                    xaxis: { lines: { show: false } },
                    yaxis: { lines: { show: false } },
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'center',
                    fontSize: '11px',
                    markers: { radius: 12, width: 10, height: 10 },
                    itemMargin: { horizontal: 10, vertical: 4 },
                },
                tooltip: {
                    shared: true,
                    intersect: false,
                    y: {
                        formatter: function (val) {
                            return Number(val) > 0 ? @json(__('Yes')) : @json(__('—'));
                        },
                    },
                },
            });
            el._hrmsEssTrendChart.render();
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
    })();
    </script>
    @endpush
@endif
