{{-- Horizontal bar chart — employees per type of appointment (create employee form options). --}}
@props([
    'data' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-6',
])

@php
    $chartId = 'hrms-employee-types-'.uniqid();
    $labels = $data['labels'] ?? [];
    $fullLabels = $data['fullLabels'] ?? $labels;
    $values = $data['values'] ?? [];
    $chartHeight = max(320, count($labels) * 46);
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col']) }}>
    <div class="dashboard-section-header mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="dashboard-section-title mb-0">{{ __('Employee by employment type') }}</h3>
        @if(filled($actionUrl ?? null))
            <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                {{ $actionLabel ?? __('View all') }} →
            </a>
        @endif
    </div>

    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1">
        <div class="box-body p-4 md:p-5">
            @if($labels === [])
                <p class="text-sm text-slate-500 mb-0">{{ __('No appointment types configured.') }}</p>
            @else
                <div id="{{ $chartId }}" class="hrms-employee-types-chart w-full" wire:ignore style="min-height: {{ $chartHeight }}px;"></div>
            @endif
        </div>
    </div>
</div>

@if($labels !== [])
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
        const fullLabels = @json($fullLabels);
        const values = @json($values);
        const chartHeight = @json($chartHeight);

        function renderEmployeeTypesChart() {
            const el = document.getElementById(chartId);
            if (! el || typeof ApexCharts === 'undefined') {
                return false;
            }

            if (el._hrmsEmployeeTypesChart) {
                el._hrmsEmployeeTypesChart.destroy();
            }

            const options = {
                chart: {
                    type: 'bar',
                    height: chartHeight,
                    toolbar: { show: false },
                    fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 4,
                        barHeight: '52%',
                        dataLabels: { position: 'right' },
                    },
                },
                dataLabels: {
                    enabled: true,
                    formatter: function (val) {
                        return val > 0 ? Math.round(val) : '';
                    },
                    offsetX: 8,
                    style: {
                        fontSize: '12px',
                        fontWeight: 600,
                        colors: ['#334155'],
                    },
                },
                stroke: { show: false },
                series: [
                    { name: @json(__('Employees')), data: values },
                ],
                colors: ['#4b62be'],
                xaxis: {
                    categories: labels,
                    labels: {
                        formatter: function (val) {
                            return Number.isFinite(Number(val)) ? Math.round(Number(val)) : val;
                        },
                        style: { colors: '#94a3b8', fontSize: '11px', fontWeight: 500 },
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                },
                yaxis: {
                    labels: {
                        align: 'left',
                        minWidth: 168,
                        maxWidth: 260,
                        offsetX: -12,
                        style: {
                            colors: '#475569',
                            fontSize: '11px',
                            fontWeight: 500,
                        },
                    },
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 4,
                    padding: { left: 4, right: 16, top: 4, bottom: 0 },
                    xaxis: { lines: { show: true } },
                    yaxis: { lines: { show: false } },
                },
                legend: { show: false },
                tooltip: {
                    x: {
                        formatter: function (val, opts) {
                            const idx = opts?.dataPointIndex;
                            if (Number.isInteger(idx) && fullLabels[idx]) {
                                return fullLabels[idx];
                            }

                            return val;
                        },
                    },
                    y: {
                        formatter: function (val) {
                            return Math.round(val);
                        },
                    },
                },
            };

            el._hrmsEmployeeTypesChart = new ApexCharts(el, options);
            el._hrmsEmployeeTypesChart.render();
            return true;
        }

        function boot() {
            if (! renderEmployeeTypesChart()) {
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
@endif
