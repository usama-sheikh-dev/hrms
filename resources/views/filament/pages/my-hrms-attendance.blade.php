@php
    use App\Filament\Pages\MyHrmsAttendance;
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-report-page">
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('My attendance')" class="mb-4 pt-1" />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => MyHrmsAttendance::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => MyHrmsAttendance::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                @include('filament.pages.ess.partials.ess-attendance-report-filters', [
                    'boxTitle' => $this->attendanceViewTab === MyHrmsAttendance::TAB_DAILY
                        ? __('Daily attendance')
                        : __('Monthly summary'),
                    'activeTab' => $this->attendanceViewTab,
                    'statusOptions' => $statusOptions,
                    'showReset' => $showFiltersReset,
                ])

                <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white border-t border-slate-100" wire:key="ess-attendance-view-{{ $this->attendanceViewTab }}">
                    @if($this->attendanceViewTab === MyHrmsAttendance::TAB_DAILY)
                        @include('filament.pages.ess.partials.ess-attendance-tab-daily')
                    @else
                        @include('filament.pages.ess.partials.ess-attendance-tab-monthly')
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
