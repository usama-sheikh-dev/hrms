@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Attendance Reports'),
                'showBack' => false,
            ])

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$activeTab"
                :tabs="[
                    ['id' => HrmsReportAttendance::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => HrmsReportAttendance::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance report types')"
            />

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                    'boxTitle' => $listBoxTitle,
                    'activeTab' => $activeTab,
                    'statusOptions' => $statusOptions,
                    'showReset' => $showFiltersReset,
                    'showExport' => true,
                ])

                <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white border-t border-slate-100" wire:key="attendance-tab-{{ $activeTab }}">
                    @if($activeTab === HrmsReportAttendance::TAB_DAILY)
                        @include('filament.pages.hrms-reports.partials.attendance-tab-daily')
                    @else
                        @include('filament.pages.hrms-reports.partials.attendance-summary-table', [
                            'reportPeriod' => $reportPeriod,
                        ])
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($activeTab === HrmsReportAttendance::TAB_MONTHLY)
        @include('filament.pages.hrms-reports.partials.attendance-detail-modal')
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
