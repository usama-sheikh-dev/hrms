{{-- ESS attendance status mix (donut) — last 30 days. --}}
@props([
    'mix' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-4',
])

@php
    $chartId = 'hrms-ess-attendance-mix-'.uniqid();
    $labels = $mix['labels'] ?? [];
    $series = $mix['series'] ?? [];
    $colors = $mix['colors'] ?? [];
    $total = (int) ($mix['total'] ?? array_sum($series));
    $hasData = $total > 0 && count($series) > 0;
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col h-full min-h-0']) }}>
    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi hrms-dashboard-chart-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1 min-h-0" style="margin-bottom: 0;">
        <div class="box-header justify-between shrink-0">
            <div class="box-title flex items-center gap-2">
                <i class="ri-pie-chart-2-line text-primary"></i>
                {{ __('Attendance mix') }}
            </div>
            @if(filled($actionUrl ?? null))
                <a href="{{ $actionUrl }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">
                    {{ $actionLabel ?? __('View All') }}<i class="ti ti-arrow-narrow-right ms-1"></i>
                </a>
            @endif
        </div>
        <div class="box-body p-4 md:p-5 hrms-dashboard-chart-panel__body">
            @if($hasData)
                <div id="{{ $chartId }}" class="hrms-ess-attendance-mix-chart w-full flex-1 min-h-0" wire:ignore style="min-height: 280px;"></div>
            @else
                <div class="flex h-full min-h-[280px] items-center justify-center text-sm text-textmuted">
                    {{ __('No attendance records in the last 30 days.') }}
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
        const centerLabel = @json(__('Days'));

        function render() {
            const el = document.getElementById(chartId);
            if (!el || typeof ApexCharts === 'undefined') return false;

            if (el._hrmsEssMixChart) {
                el._hrmsEssMixChart.destroy();
            }

            el._hrmsEssMixChart = new ApexCharts(el, {
                chart: {
                    type: 'donut',
                    height: 280,
                    toolbar: { show: false },
                    fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                },
                labels: labels,
                series: series,
                colors: colors.length ? colors : undefined,
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    markers: { width: 10, height: 10, radius: 12 },
                },
                dataLabels: { enabled: false },
                stroke: { width: 2, colors: ['#fff'] },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '12px', color: '#526080' },
                                value: {
                                    show: true,
                                    fontSize: '22px',
                                    fontWeight: 700,
                                    color: '#0f1729',
                                    formatter: function (val) { return val; },
                                },
                                total: {
                                    show: true,
                                    label: centerLabel,
                                    fontSize: '12px',
                                    color: '#526080',
                                    formatter: function (w) {
                                        return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);
                                    },
                                },
                            },
                        },
                    },
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val + ' ' + @json(__('days'));
                        },
                    },
                },
            });
            el._hrmsEssMixChart.render();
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
