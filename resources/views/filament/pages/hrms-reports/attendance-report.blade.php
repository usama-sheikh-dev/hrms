@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;

    $isDaily = $activeTab === HrmsReportAttendance::TAB_DAILY;
    $isEmployeeWise = $activeTab === HrmsReportAttendance::TAB_EMPLOYEE_WISE;
    $listBoxTitleResolved = $isDaily
        ? __('Daily Attendance')
        : ($isEmployeeWise ? __('Employee Wise Attendance') : __('Monthly Attendance'));
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div class="main-content app-content">
        <div class="container-fluid">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Attendance Reports'),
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
                        @if($isEmployeeWise)
                            <x-hrms.list-box-header :title="$listBoxTitleResolved" layout="toolbar" class="overflow-visible">
                                <div class="flex flex-wrap items-center gap-2 justify-end w-full min-w-0">
                                    <x-hrms.list-filter-search
                                        :placeholder="__('Search name, designation, wing...')"
                                        wireModel="tableSearch"
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-reset :show="$showFiltersReset" :clear-dates-on-reset="true" />
                                </div>
                            </x-hrms.list-box-header>
                        @else
                            <div wire:key="attendance-report-filters-{{ $activeTab }}">
                                @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                                    'boxTitle' => $listBoxTitleResolved,
                                    'activeTab' => $activeTab,
                                    'statusOptions' => $statusOptions,
                                    'showReset' => $showFiltersReset,
                                    'showExport' => true,
                                ])
                            </div>
                        @endif

                        <div class="box-body" id="hrms-attendance-report-box-body" wire:key="attendance-tab-{{ $activeTab }}">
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

                        <div
                            wire:loading.flex
                            wire:target="setActiveTab"
                            class="absolute inset-0 z-[1105] flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md pointer-events-auto rounded-sm"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                <span
                                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                    role="status"
                                    aria-label="{{ __('Loading list') }}"
                                ></span>
                                <span class="text-sm font-semibold">{{ __('Loading list…') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
    <x-hrms.list-filter-month-init />
</div>
