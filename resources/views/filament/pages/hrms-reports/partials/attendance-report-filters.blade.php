{{-- Attendance report filters — matches Leave Reports (3-col rows; reset with exports) --}}
@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;
    use App\Support\HrmsAttendanceTabs;

    $activeTab = $activeTab ?? $this->attendanceViewTab;
    $isDaily = $activeTab === HrmsReportAttendance::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === HrmsReportAttendance::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $boxTitle = $boxTitle ?? ($isDaily ? __('Daily Attendance') : __('Monthly Attendance'));
    $statusOptions = $statusOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
    $today = now()->format('Y-m-d');
@endphp

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-attendance-list-filters">
    <div class="hrms-attendance-list-filters__block w-full min-w-0 flex flex-col items-stretch overflow-visible" style=" padding:0px 50px 0px 50px;">
        @if($isMonthly)
            <div class="hrms-attendance-list-filters__grid hrms-attendance-list-filters__monthly w-full min-w-0 max-w-full overflow-visible">
                <div class="hrms-attendance-list-filters__row">
                    <div class="hrms-attendance-list-filters__item">
                        <x-hrms.list-filter-month
                            wireModel="calendarMonth"
                            :label="__('Month')"
                            :maxMonth="substr($today, 0, 7)"
                        />
                    </div>
                    <div class="hrms-attendance-list-filters__item">
                        <x-hrms.list-filter-dropdown
                            :options="$statusOptions"
                            wireModel="statusFilter"
                            :placeholder="__('All Status')"
                            :searchPlaceholder="__('Search status...')"
                            :compact="true"
                            :fullWidth="true"
                        />
                    </div>
                </div>

                {{-- Date From | Date To | Search --}}
                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--dates">
                    <div class="hrms-attendance-list-filters__item">
                        <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date From') }}</label>
                        <div class="w-full min-w-0" wire:key="attendance-report-date-from">
                            <x-reusable-date-picker
                                id="attendance-report-date-from"
                                wireModel="dateFrom"
                                label=""
                                placeholder="dd-mm-yyyy"
                                :maxDate="'today'"
                                :required="false"
                                colSpan=""
                                :wireLive="true"
                            />
                        </div>
                    </div>
                    <div class="hrms-attendance-list-filters__item">
                        <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date To') }}</label>
                        <div class="w-full min-w-0" wire:key="attendance-report-date-to">
                            <x-reusable-date-picker
                                id="attendance-report-date-to"
                                wireModel="dateTo"
                                label=""
                                placeholder="dd-mm-yyyy"
                                :maxDate="'today'"
                                minDateWireModel="dateFrom"
                                :required="false"
                                colSpan=""
                                :wireLive="true"
                            />
                        </div>
                    </div>
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--search">
                        <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight invisible select-none" aria-hidden="true">&nbsp;</label>
                        <x-hrms.list-filter-search
                            class="hrms-attendance-list-filters__search"
                            :placeholder="__('Search name, designation, wing...')"
                            wireModel="tableSearch"
                            :compact="true"
                        />
                    </div>
                </div>

                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--bottom">
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--actions">
                        <div class="hrms-attendance-list-filters__actions-row">
                            @include('filament.pages.hrms-reports.partials.attendance-report-export-buttons', [
                                'showExport' => $showExport,
                                'showReset' => $showReset,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="hrms-attendance-list-filters__grid hrms-attendance-list-filters__daily w-full min-w-0 max-w-full overflow-visible">
                {{-- Date | Status | Search --}}
                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--triple">
                    <div class="hrms-attendance-list-filters__item">
                        <x-hrms.list-filter-single-date
                            class="!w-full !max-w-full !min-w-0 !shrink"
                            wireModel="reportDay"
                            :label="__('Date')"
                            maxDate="today"
                        />
                    </div>
                    <div class="hrms-attendance-list-filters__item">
                        <x-hrms.list-filter-dropdown
                            :options="$statusOptions"
                            wireModel="statusFilter"
                            :placeholder="__('All Status')"
                            :searchPlaceholder="__('Search status...')"
                            :compact="true"
                            :fullWidth="true"
                        />
                    </div>
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--search">
                        <x-hrms.list-filter-search
                            class="hrms-attendance-list-filters__search"
                            :placeholder="__('Search name, designation, wing...')"
                            wireModel="tableSearch"
                            :compact="true"
                        />
                    </div>
                </div>

                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--bottom">
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--actions">
                        <div class="hrms-attendance-list-filters__actions-row">
                            @include('filament.pages.hrms-reports.partials.attendance-report-export-buttons', [
                                'showExport' => $showExport,
                                'showReset' => $showReset,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-hrms.list-box-header>
