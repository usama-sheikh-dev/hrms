{{-- Attendance list filters — 2 items per row; search on bottom (same as Attendance / Leave Reports) --}}
@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\HrmsAttendanceTabs;

    $activeTab = $activeTab ?? $this->attendanceViewTab;
    $isDaily = $activeTab === ListHrmsAttendances::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === ListHrmsAttendances::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $isEmployeeWise = $activeTab === ListHrmsAttendances::TAB_EMPLOYEE_WISE
        || $activeTab === HrmsAttendanceTabs::EMPLOYEE_WISE
        || ($forceMonthlyPeriodFilters ?? false);
    $boxTitle = $boxTitle ?? (
        $isDaily
            ? __('Daily Attendance')
            : ($isEmployeeWise && ! $isMonthly ? __('Employee Wise Attendance') : __('Monthly Attendance'))
    );
    $statusOptions = $statusOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
    $showStatusFilter = (bool) ($showStatusFilter ?? ($isMonthly || ($forceMonthlyPeriodFilters ?? false)));
    $searchPlaceholder = $searchPlaceholder ?? __('Search name, designation, wing...');
    $today = now()->format('Y-m-d');
    $dateFromId = $dateFromId ?? 'attendance-list-date-from';
    $dateToId = $dateToId ?? 'attendance-list-date-to';
@endphp

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-attendance-list-filters">
    <div class="hrms-attendance-list-filters__block w-full min-w-0 flex flex-col items-stretch overflow-visible">
        @if($isMonthly || $isEmployeeWise)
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
                        @if($showStatusFilter)
                            <x-hrms.list-filter-dropdown
                                :options="$statusOptions"
                                wireModel="statusFilter"
                                :placeholder="__('All Status')"
                                :searchPlaceholder="__('Search status...')"
                                :compact="true"
                                :fullWidth="true"
                            />
                        @endif
                    </div>
                </div>

                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--dates">
                    <div class="hrms-attendance-list-filters__item">
                        <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date From') }}</label>
                        <div class="w-full min-w-0" wire:key="{{ $dateFromId }}">
                            <x-reusable-date-picker
                                :id="$dateFromId"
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
                        <div class="w-full min-w-0" wire:key="{{ $dateToId }}">
                            <x-reusable-date-picker
                                :id="$dateToId"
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
                        <div class="hrms-attendance-list-filters__search-row">
                            <x-hrms.list-filter-search
                                class="hrms-attendance-list-filters__search"
                                :placeholder="$searchPlaceholder"
                                wireModel="tableSearch"
                                :compact="true"
                            />
                            <x-hrms.list-filter-reset :show="$showReset" :clear-dates-on-reset="true" />
                        </div>
                    </div>
                </div>

                @if($showExport)
                    <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--bottom">
                        <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--actions">
                            <div class="hrms-attendance-list-filters__actions-row">
                                @include('filament.pages.hrms-reports.partials.attendance-report-export-buttons', [
                                    'showExport' => true,
                                    'showReset' => false,
                                ])
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="hrms-attendance-list-filters__grid hrms-attendance-list-filters__daily w-full min-w-0 max-w-full overflow-visible">
                <div class="hrms-attendance-list-filters__row">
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
                </div>

                <div class="hrms-attendance-list-filters__row hrms-attendance-list-filters__row--bottom">
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--search">
                        <div class="hrms-attendance-list-filters__search-row">
                            <x-hrms.list-filter-search
                                class="hrms-attendance-list-filters__search"
                                :placeholder="$searchPlaceholder"
                                wireModel="tableSearch"
                                :compact="true"
                            />
                            <x-hrms.list-filter-reset :show="$showReset" :clear-dates-on-reset="true" />
                        </div>
                    </div>
                    <div class="hrms-attendance-list-filters__item hrms-attendance-list-filters__item--actions">
                        @if($showExport)
                            <div class="hrms-attendance-list-filters__actions-row">
                                @include('filament.pages.hrms-reports.partials.attendance-report-export-buttons', [
                                    'showExport' => true,
                                    'showReset' => false,
                                ])
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-hrms.list-box-header>
