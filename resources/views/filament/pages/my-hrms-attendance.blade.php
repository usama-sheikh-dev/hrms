@php
    use App\Filament\Pages\MyHrmsAttendance;
@endphp

<div class="fi-hrms-shell hrms-ui-ref hrms-report-page">
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="__('My attendance')" />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => MyHrmsAttendance::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => MyHrmsAttendance::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="box">
                <div wire:key="ess-attendance-filters-{{ $this->attendanceViewTab }}">
                    @include('filament.pages.ess.partials.ess-attendance-report-filters', [
                        'boxTitle' => $this->attendanceViewTab === MyHrmsAttendance::TAB_DAILY
                            ? __('Daily attendance')
                            : __('Monthly summary'),
                        'activeTab' => $this->attendanceViewTab,
                        'statusOptions' => $statusOptions,
                        'showReset' => $showFiltersReset,
                    ])
                </div>

                <div class="box-body border-t border-slate-100" wire:key="ess-attendance-view-{{ $this->attendanceViewTab }}">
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
    <x-hrms.flatpickr-date-init />
    <x-hrms.list-filter-month-init />
</div>
