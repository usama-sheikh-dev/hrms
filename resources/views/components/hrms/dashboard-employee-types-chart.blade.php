{{-- Horizontal bar chart + table — employees per type of appointment. --}}
@props([
    'data' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-6',
])

@php
    $blockId = 'hrms-employee-types-'.uniqid();
    $chartId = $blockId.'-chart';
    $chartViewId = $blockId.'-chart-view';
    $tableViewId = $blockId.'-table-view';
    $chartBtnId = $blockId.'-view-chart';
    $tableBtnId = $blockId.'-view-table';
    $labels = $data['labels'] ?? [];
    $fullLabels = $data['fullLabels'] ?? $labels;
    $values = $data['values'] ?? [];
    $rows = [];
    foreach ($fullLabels as $index => $label) {
        $rows[] = [
            'type' => $label,
            'count' => (int) ($values[$index] ?? 0),
        ];
    }
    $total = array_sum($values);
    $chartHeight = max(320, count($labels) * 46);
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col']) }}>
    <div class="dashboard-section-header mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="dashboard-section-title mb-0">{{ __('Employee by employment type') }}</h3>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($labels !== [])
                <div class="flex gap-1 hrms-dashboard-view-toggle" role="group" aria-label="{{ __('View format') }}">
                    <button
                        type="button"
                        id="{{ $chartBtnId }}"
                        class="ti-btn ti-btn-sm ti-btn-primary"
                        aria-pressed="true"
                        data-view="chart"
                    >
                        <i class="ri-bar-chart-horizontal-line me-1" aria-hidden="true"></i>{{ __('Chart') }}
                    </button>
                    <button
                        type="button"
                        id="{{ $tableBtnId }}"
                        class="ti-btn ti-btn-sm ti-btn-light"
                        aria-pressed="false"
                        data-view="table"
                    >
                        <i class="ri-table-line me-1" aria-hidden="true"></i>{{ __('Table') }}
                    </button>
                </div>
            @endif
            @if(filled($actionUrl ?? null))
                <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                    {{ $actionLabel ?? __('View all') }} →
                </a>
            @endif
        </div>
    </div>

    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1">
        <div class="box-body p-4 md:p-5">
            @if($labels === [])
                <p class="text-sm text-slate-500 mb-0">{{ __('No appointment types configured.') }}</p>
            @else
                <div id="{{ $chartViewId }}" class="hrms-employee-types-view">
                    <div id="{{ $chartId }}" class="hrms-employee-types-chart w-full" wire:ignore style="min-height: {{ $chartHeight }}px;"></div>
                </div>
                <div id="{{ $tableViewId }}" class="hrms-employee-types-view hidden">
                    <div class="table-responsive">
                        <table class="ti-custom-table ti-custom-table-head w-full">
                            <thead>
                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                    <th scope="col" class="text-start">{{ __('Employment type') }}</th>
                                    <th scope="col" class="text-end">{{ __('Employees') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr class="border-b border-defaultborder/60 dark:border-defaultborder/10 last:border-0">
                                        <td class="text-start">{{ $row['type'] }}</td>
                                        <td class="text-end font-medium tabular-nums">{{ number_format($row['count']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex flex-wrap justify-center gap-x-6 gap-y-1 mt-3 pt-3 border-t border-slate-100 text-sm text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block w-2 h-2 rounded-full bg-[#4b62be]" aria-hidden="true"></span>
                        {{ __('Employees') }}: <span class="font-semibold text-slate-700">{{ number_format($total) }}</span>
                    </span>
                </div>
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
        const chartViewId = @json($chartViewId);
        const tableViewId = @json($tableViewId);
        const chartBtnId = @json($chartBtnId);
        const tableBtnId = @json($tableBtnId);
        const labels = @json($labels);
        const fullLabels = @json($fullLabels);
        const values = @json($values);
        const chartHeight = @json($chartHeight);

        function initViewToggle() {
            const chartBtn = document.getElementById(chartBtnId);
            const tableBtn = document.getElementById(tableBtnId);
            const chartView = document.getElementById(chartViewId);
            const tableView = document.getElementById(tableViewId);
            if (! chartBtn || ! tableBtn || ! chartView || ! tableView) {
                return;
            }

            function showChart() {
                chartView.classList.remove('hidden');
                tableView.classList.add('hidden');
                chartBtn.classList.remove('ti-btn-light');
                chartBtn.classList.add('ti-btn-primary');
                chartBtn.setAttribute('aria-pressed', 'true');
                tableBtn.classList.remove('ti-btn-primary');
                tableBtn.classList.add('ti-btn-light');
                tableBtn.setAttribute('aria-pressed', 'false');

                const el = document.getElementById(chartId);
                if (el?._hrmsEmployeeTypesChart) {
                    window.setTimeout(function () {
                        el._hrmsEmployeeTypesChart.windowResizeHandler();
                    }, 50);
                }
            }

            function showTable() {
                chartView.classList.add('hidden');
                tableView.classList.remove('hidden');
                tableBtn.classList.remove('ti-btn-light');
                tableBtn.classList.add('ti-btn-primary');
                tableBtn.setAttribute('aria-pressed', 'true');
                chartBtn.classList.remove('ti-btn-primary');
                chartBtn.classList.add('ti-btn-light');
                chartBtn.setAttribute('aria-pressed', 'false');
            }

            chartBtn.addEventListener('click', showChart);
            tableBtn.addEventListener('click', showTable);
        }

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
            initViewToggle();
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
