{{-- ESS attendance status mix (donut). --}}
@props([
    'mix' => [],
    'emptyMessage' => null,
    'actionUrl' => null,
    'actionLabel' => null,
    'colClass' => 'col-span-12 lg:col-span-4',
])

@php
    $chartId = 'hrms-ess-attendance-mix';
    $emptyId = $chartId.'-empty';
    $labels = $mix['labels'] ?? [];
    $series = $mix['series'] ?? [];
    $colors = $mix['colors'] ?? [];
    $total = (int) ($mix['total'] ?? array_sum($series));
    $hasData = $total > 0 && count($series) > 0;
    $emptyMessage = $emptyMessage ?: __('No attendance records in the last 30 days.');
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
            <div class="relative w-full flex-1 min-h-0" style="min-height: 280px;">
                <div id="{{ $chartId }}" class="hrms-ess-attendance-mix-chart w-full flex-1 min-h-0 {{ $hasData ? '' : 'hidden' }}" wire:ignore style="min-height: 280px;"></div>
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
    const centerLabel = @json(__('Days'));
    const daysLabel = @json(__('days'));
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

    function renderMix(mix, emptyMessage) {
        const el = document.getElementById(chartId);
        if (!el || typeof ApexCharts === 'undefined') return false;

        const labels = (mix && mix.labels) || [];
        const series = (mix && mix.series) || [];
        const colors = (mix && mix.colors) || [];
        const total = Number((mix && mix.total) || series.reduce(function (a, b) { return a + Number(b || 0); }, 0));
        const hasData = total > 0 && series.length > 0;

        if (el._hrmsEssMixChart) {
            el._hrmsEssMixChart.destroy();
            el._hrmsEssMixChart = null;
        }

        if (!hasData) {
            setEmpty(emptyMessage || @json(__('No attendance records in the last 30 days.')), true);
            return true;
        }

        setEmpty('', false);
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
                        return val + ' ' + daysLabel;
                    },
                },
            },
        });
        el._hrmsEssMixChart.render();
        return true;
    }

    window.hrmsEssCharts.updateMix = function (mix, emptyMessage) {
        renderMix(mix || {}, emptyMessage);
    };

    function boot() {
        if (!renderMix(@json($mix), @json($emptyMessage))) window.setTimeout(boot, 120);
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
