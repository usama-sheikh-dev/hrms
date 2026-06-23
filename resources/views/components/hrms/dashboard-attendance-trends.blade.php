{{-- Six-month attendance chart — grouped bars for present / absent per month. --}}
@props([
    'trends' => [],
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-6',
])

@php
    $chartId = 'hrms-attendance-monthly-'.uniqid();
    $labels = $trends['labels'] ?? [];
    $present = $trends['present'] ?? [];
    $absent = $trends['absent'] ?? [];
@endphp

<div {{ $attributes->class([$colClass, 'flex flex-col']) }}>
    <div class="dashboard-section-header mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="dashboard-section-title mb-0">{{ __('Attendance graph') }}</h3>
        @if(filled($actionUrl ?? null))
            <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                {{ $actionLabel ?? __('View all') }} →
            </a>
        @endif
    </div>

    <div class="box hrms-ref-panel hrms-metric-card nvqf-ref-main-kpi border border-slate-200/90 rounded-xl bg-white overflow-hidden flex-1">
        <div class="box-body p-4 md:p-5">
            <div id="{{ $chartId }}" class="hrms-attendance-trends-chart min-h-[300px] w-full" wire:ignore></div>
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
    const present = @json($present);
    const absent = @json($absent);

    function renderAttendanceMonthlyChart() {
        const el = document.getElementById(chartId);
        if (! el || typeof ApexCharts === 'undefined') {
            return false;
        }

        if (el._hrmsAttendanceChart) {
            el._hrmsAttendanceChart.destroy();
        }

        const options = {
            chart: {
                type: 'bar',
                height: 300,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '48%',
                    borderRadius: 4,
                },
            },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            series: [
                { name: @json(__('Present')), data: present },
                { name: @json(__('Absent')), data: absent },
            ],
            colors: ['#14b8a6', '#f87171'],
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
                title: {
                    text: @json(__('Attendance records')),
                    style: { color: '#526080', fontSize: '12px', fontWeight: 600 },
                },
                labels: {
                    style: { colors: '#526080', fontSize: '12px', fontWeight: 500 },
                    formatter: function (val) { return Math.round(val); },
                },
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 4,
                xaxis: { lines: { show: false } },
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '12px',
                markers: { radius: 12 },
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: { formatter: function (val) { return Math.round(val); } },
            },
        };

        el._hrmsAttendanceChart = new ApexCharts(el, options);
        el._hrmsAttendanceChart.render();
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
