@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Attendance Reports'),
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

            <div class="box">
                @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                    'boxTitle' => $listBoxTitle,
                    'activeTab' => $activeTab,
                    'statusOptions' => $statusOptions,
                    'showReset' => $showFiltersReset,
                    'showExport' => true,
                ])

                <div class="box-body border-t border-slate-100" wire:key="attendance-tab-{{ $activeTab }}">
                    @if($activeTab === HrmsReportAttendance::TAB_DAILY)
                        @include('filament.pages.hrms-reports.partials.attendance-tab-daily')
                    @else
                        @include('filament.pages.hrms-reports.partials.attendance-summary-table')
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
