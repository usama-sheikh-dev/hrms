@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;

    $isDaily = $activeTab === HrmsReportAttendance::TAB_DAILY;
    $isEmployeeWise = $activeTab === HrmsReportAttendance::TAB_EMPLOYEE_WISE;
    $listBoxTitleResolved = $isDaily
        ? __('Daily Attendance')
        : ($isEmployeeWise ? __('Employee Wise Attendance') : __('Monthly Attendance'));
    $filtersUiKey = $filtersUiKey ?? $this->filtersUiKey ?? 0;
@endphp

{{-- Tab + filter shell matches /admin/attendances and registration_sys Applications: filters stay visible; overlay only while setActiveTab runs. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div class="main-content app-content">
        <div class="container-fluid">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Attendance Reports'),
                'showAccessSyncButton' => true,
            ])

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$activeTab"
                :tabs="[
                    ['id' => HrmsReportAttendance::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => HrmsReportAttendance::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                    ['id' => HrmsReportAttendance::TAB_EMPLOYEE_WISE, 'label' => __('Employee Wise'), 'icon' => 'ti ti-users'],
                ]"
                :ariaLabel="__('Attendance report types')"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="attendance-report-box">
                        <div wire:key="attendance-report-filters-{{ $activeTab }}-{{ $filtersUiKey }}">
                            @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                                'boxTitle' => $listBoxTitleResolved,
                                'activeTab' => $activeTab,
                                'filtersUiKey' => $filtersUiKey,
                                'statusOptions' => $statusOptions,
                                'employeeOptions' => $employeeOptions ?? [],
                                'designationOptions' => $designationOptions ?? [],
                                'wingOptions' => $wingOptions ?? [],
                                'showReset' => $showFiltersReset,
                                'showExport' => true,
                                'isExporting' => $this->isExporting ?? false,
                            ])
                        </div>

                        <div
                            class="box-body relative min-h-[120px]"
                            id="hrms-attendance-report-box-body"
                            wire:key="attendance-view-{{ $activeTab }}-{{ $filtersUiKey }}"
                        >
                            @if($isDaily)
                                @include('filament.pages.hrms-reports.partials.attendance-tab-daily')
                            @elseif($isEmployeeWise)
                                @include('filament.resources.hrms.attendances.partials.attendance-employee-wise-table', [
                                    'records' => $this->getEmployeeWiseRecords(),
                                    'workingDays' => ($reportPeriod['workingDays'] ?? 0),
                                    'fromReports' => true,
                                ])
                            @else
                                @include('filament.pages.hrms-reports.partials.attendance-summary-table')
                            @endif
                        </div>

                        <x-hrms.list-tab-loading-overlay wireTarget="setActiveTab" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.pages.hrms-reports.partials.access-sync-modal')
    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
