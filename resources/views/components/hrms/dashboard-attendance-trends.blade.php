{{-- 30-day attendance trend chart — grouped bars for present / absent / late. --}}
@props([
    'trends' => [],
    'actionUrl' => null,
    'actionLabel' => null,
])

@php
    $chartId = 'hrms-attendance-trends-'.uniqid();
    $labels = $trends['labels'] ?? [];
    $present = $trends['present'] ?? [];
    $absent = $trends['absent'] ?? [];
    $late = $trends['late'] ?? [];
@endphp

<section {{ $attributes->class(['col-span-12', 'hrms-dashboard-section']) }} aria-labelledby="hrms-attendance-trends-heading">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <h3 id="hrms-attendance-trends-heading" class="dashboard-section-title font-semibold text-lg text-slate-800 mb-0 flex items-center gap-2">
            <i class="ri-line-chart-line text-primary"></i>
            {{ __('Attendance trends') }}
        </h3>
        @if(filled($actionUrl ?? null))
            <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                {{ $actionLabel ?? __('View all') }} →
            </a>
        @endif
    </div>

    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
        <div class="box-body p-4 md:p-5">
            <div id="{{ $chartId }}" class="hrms-attendance-trends-chart min-h-[280px] w-full" wire:ignore></div>
        </div>
    </div>
</section>

@push('scripts')
<script data-navigate-once>
(function () {
    const chartId = @json($chartId);
    const labels = @json($labels);
    const present = @json($present);
    const absent = @json($absent);
    const late = @json($late);

    function renderAttendanceTrendsChart() {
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
                height: 280,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '62%',
                    borderRadius: 3,
                },
            },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            series: [
                { name: @json(__('Present')), data: present },
                { name: @json(__('Absent')), data: absent },
                { name: @json(__('Late')), data: late },
            ],
            colors: ['#14b8a6', '#f87171', '#f59e0b'],
            xaxis: {
                categories: labels,
                labels: {
                    rotate: 0,
                    hideOverlappingLabels: true,
                    formatter: function (value, index) {
                        return index % 5 === 0 ? value : '';
                    },
                    style: { colors: '#64748b', fontSize: '11px' },
                },
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            yaxis: {
                labels: {
                    style: { colors: '#64748b', fontSize: '11px' },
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
        if (! renderAttendanceTrendsChart()) {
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
