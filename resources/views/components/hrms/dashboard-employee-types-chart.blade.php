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
    $barColors = [
        '#4b62be', '#3b82f6', '#0ea5e9', '#06b6d4', '#10b981',
        '#84cc16', '#eab308', '#f59e0b', '#f97316', '#ef4444',
        '#8b5cf6', '#6366f1',
    ];
    $rows = [];
    $chartLabels = [];
    $chartFullLabels = [];
    $chartValues = [];
    $chartColors = [];
    foreach ($fullLabels as $index => $label) {
        $count = (int) ($values[$index] ?? 0);
        $rows[] = [
            'type' => $label,
            'count' => $count,
        ];
        if ($count > 0) {
            $chartLabels[] = $labels[$index] ?? $label;
            $chartFullLabels[] = $label;
            $chartValues[] = $count;
            $chartColors[] = $barColors[$index % count($barColors)];
        }
    }
    $total = array_sum($values);
    $chartBarCount = count($chartValues);
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col h-full min-h-0']) }}>
    <div class="dashboard-section-header mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between shrink-0">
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

    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi hrms-dashboard-chart-panel hrms-employee-types-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1 min-h-0">
        <div class="box-body p-4 md:p-5 flex flex-col flex-1 min-h-0">
            @if($labels === [])
                <p class="text-sm text-slate-500 mb-0">{{ __('No appointment types configured.') }}</p>
            @else
                <div class="hrms-dashboard-chart-panel__body hrms-employee-types-panel__body flex flex-col flex-1 min-h-0">
                    <div class="hrms-employee-types-stage">
                        <div id="{{ $chartViewId }}" class="hrms-employee-types-view hrms-employee-types-view--chart">
                            @if($chartBarCount === 0)
                                <p class="text-sm text-slate-500 mb-0 flex items-center justify-center h-full">{{ __('No employees with recorded counts to chart.') }}</p>
                            @else
                                <div id="{{ $chartId }}" class="hrms-employee-types-chart w-full h-full" wire:ignore></div>
                            @endif
                        </div>
                        <div id="{{ $tableViewId }}" class="hrms-employee-types-view hrms-employee-types-view--table hidden">
                            <div class="table-responsive h-full">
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
                    </div>
                </div>
                <div class="hrms-dashboard-chart-panel__footer flex flex-wrap justify-center gap-x-6 gap-y-1 mt-3 pt-3 border-t border-slate-100 text-sm text-slate-500 shrink-0">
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
    @if($chartBarCount > 0)
        @once
            @push('scripts')
                <script src="{{ asset('build/assets/libs/apexcharts/apexcharts.min.js') }}" data-navigate-track="reload"></script>
            @endpush
        @endonce
    @endif

    @push('scripts')
    <script data-navigate-once>
    (function () {
        const chartId = @json($chartId);
        const chartViewId = @json($chartViewId);
        const tableViewId = @json($tableViewId);
        const chartBtnId = @json($chartBtnId);
        const tableBtnId = @json($tableBtnId);
        const hasChart = @json($chartBarCount > 0);
        const labels = @json($chartLabels);
        const fullLabels = @json($chartFullLabels);
        const values = @json($chartValues);
        const barColors = @json($chartColors);
        const panelHeightPx = 352;

        function resolveBarHeight(count) {
            if (count <= 2) {
                return '78%';
            }
            if (count <= 4) {
                return '62%';
            }
            if (count <= 6) {
                return '52%';
            }

            return '42%';
        }

        function stageHeight() {
            const stage = document.getElementById(chartViewId)?.closest('.hrms-employee-types-stage');
            if (! stage) {
                return panelHeightPx;
            }

            return Math.max(280, Math.floor(stage.getBoundingClientRect().height));
        }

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
                    const height = stageHeight();
                    window.setTimeout(function () {
                        el._hrmsEmployeeTypesChart.updateOptions({ chart: { height: height } }, false, true);
                    }, 30);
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

        function resolveBarRadius(count) {
            if (count <= 2) {
                return 12;
            }
            if (count <= 6) {
                return 8;
            }

            return 6;
        }

        function renderEmployeeTypesChart() {
            const el = document.getElementById(chartId);
            if (! el || typeof ApexCharts === 'undefined') {
                return false;
            }

            const nextHeight = stageHeight();

            if (el._hrmsEmployeeTypesChart) {
                el._hrmsEmployeeTypesChart.destroy();
            }

            const options = {
                chart: {
                    type: 'bar',
                    height: nextHeight,
                    toolbar: { show: false },
                    fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        distributed: true,
                        borderRadius: resolveBarRadius(values.length),
                        borderRadiusApplication: 'end',
                        barHeight: resolveBarHeight(values.length),
                        dataLabels: {
                            position: 'top',
                        },
                    },
                },
                dataLabels: {
                    enabled: true,
                    textAnchor: 'start',
                    formatter: function (val) {
                        return val > 0 ? Math.round(val) : '';
                    },
                    offsetX: 10,
                    style: {
                        fontSize: '12px',
                        fontWeight: 600,
                        colors: ['#334155'],
                    },
                    background: {
                        enabled: false,
                    },
                    dropShadow: {
                        enabled: false,
                    },
                },
                stroke: { show: false },
                series: [
                    { name: @json(__('Employees')), data: values },
                ],
                colors: barColors,
                xaxis: {
                    categories: labels,
                    labels: {
                        formatter: function (val) {
                            return Number.isFinite(Number(val)) ? Math.round(Number(val)) : val;
                        },
                        style: { colors: '#526080', fontSize: '12px', fontWeight: 500 },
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
                            colors: '#1e293b',
                            fontSize: '12px',
                            fontWeight: 500,
                        },
                    },
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 4,
                    padding: { left: 4, right: 48, top: 4, bottom: 0 },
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
            if (! hasChart) {
                return;
            }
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
