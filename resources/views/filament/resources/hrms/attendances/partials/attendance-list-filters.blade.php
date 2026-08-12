{{-- Attendance list filters — Month over Date From, Status then Search on top row, Date To under Status --}}
@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\HrmsAttendanceTabs;

    $activeTab = $activeTab ?? $this->attendanceViewTab;
    $isDaily = $activeTab === ListHrmsAttendances::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === ListHrmsAttendances::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $boxTitle = $boxTitle ?? ($isDaily ? __('Daily Attendance') : __('Monthly Attendance'));
    $statusOptions = $statusOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
    $today = now()->format('Y-m-d');
@endphp

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-attendance-list-filters">
    <div class="hrms-attendance-list-filters__block w-full min-w-0 flex flex-col gap-3 overflow-visible">
        @if($isMonthly)
            <div class="w-full min-w-0 flex flex-wrap items-end justify-center gap-3 overflow-visible">
                {{-- Column: Month above Date From --}}
                <div class="flex flex-col gap-2 w-full sm:w-auto">
                    <x-hrms.list-filter-month
                        wireModel="calendarMonth"
                        :label="__('Month')"
                        :maxMonth="substr($today, 0, 7)"
                    />
                    <div class="flex flex-col items-stretch gap-1 w-full sm:min-w-[9.5rem]">
                        <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start">{{ __('Date From') }}</label>
                        <div class="w-full sm:w-[11rem]" wire:key="attendance-list-date-from">
                            <x-reusable-date-picker
                                id="attendance-list-date-from"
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
                </div>

                {{-- Column: Status + Search on top row; Date To under Status --}}
                <div class="flex flex-col gap-2 w-full sm:w-auto min-w-0">
                    <div class="flex flex-wrap items-end gap-3">
                        <x-hrms.list-filter-dropdown
                            :options="$statusOptions"
                            wireModel="statusFilter"
                            :placeholder="__('All Status')"
                            :searchPlaceholder="__('Search status...')"
                            :compact="true"
                            :narrow="true"
                        />
                        <x-hrms.list-filter-search
                            class="hrms-attendance-list-filters__search"
                            :placeholder="__('Search name, designation, wing...')"
                            wireModel="tableSearch"
                            :compact="true"
                        />
                    </div>
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex flex-col items-stretch gap-1 w-full sm:w-auto sm:min-w-[9.5rem]">
                            <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start">{{ __('Date To') }}</label>
                            <div class="w-full sm:w-[11rem]" wire:key="attendance-list-date-to">
                                <x-reusable-date-picker
                                    id="attendance-list-date-to"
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
                        @if($showReset || $showExport)
                            <div class="inline-flex flex-nowrap items-center gap-2 pb-0.5">
                                <x-hrms.list-filter-reset :show="$showReset" />
                                <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn !w-auto" />
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="w-full min-w-0 flex flex-wrap items-end justify-center gap-3 overflow-visible">
                <x-hrms.list-filter-single-date
                    wireModel="reportDay"
                    :label="__('Date')"
                    maxDate="today"
                />
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('All Status')"
                    :searchPlaceholder="__('Search status...')"
                    :compact="true"
                    :narrow="true"
                />
                <x-hrms.list-filter-search
                    class="hrms-attendance-list-filters__search"
                    :placeholder="__('Search name, designation, wing...')"
                    wireModel="tableSearch"
                    :compact="true"
                />
                @if($showReset || $showExport)
                    <div class="inline-flex flex-nowrap items-center gap-2">
                        <x-hrms.list-filter-reset :show="$showReset" />
                        <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn !w-auto" />
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-hrms.list-box-header>
