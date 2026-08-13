@php
    use App\Filament\Pages\MyHrmsAttendance;
    use App\Support\HrmsAttendanceTabs;
@endphp

@props([
    'boxTitle',
    'activeTab',
    'statusOptions' => [],
    'showReset' => false,
])

@php
    $isDaily = $activeTab === MyHrmsAttendance::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === MyHrmsAttendance::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $today = now()->format('Y-m-d');
@endphp

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible">
    <div class="w-full min-w-0 flex flex-col gap-3 overflow-visible">
        <div class="w-full min-w-0 flex flex-wrap items-end justify-between gap-2 overflow-visible">
            <div class="flex flex-wrap items-end gap-2 shrink-0 overflow-visible">
                @if($isDaily)
                    <x-hrms.list-filter-single-date
                        wireModel="reportDay"
                        :label="__('Date')"
                        maxDate="today"
                    />
                @elseif($isMonthly)
                    <x-hrms.list-filter-month
                        class="sm:w-[11rem] sm:max-w-[12rem] shrink-0"
                        wireModel="calendarMonth"
                        :label="__('Month')"
                        :maxMonth="substr($today, 0, 7)"
                    />
                @endif
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('Status')"
                    :searchPlaceholder="__('Search statuses...')"
                    :compact="true"
                />
            </div>
            <x-hrms.list-filter-search
                :placeholder="__('Search status or notes...')"
                wireModel="tableSearch"
                :compact="true"
            />
        </div>

        @if($isMonthly)
            <div class="w-full min-w-0 flex flex-wrap items-end gap-4 overflow-visible">
                <div class="flex flex-col items-stretch gap-1 w-full sm:w-auto sm:min-w-[9.5rem]">
                    <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start">{{ __('Date From') }}</label>
                    <div class="w-full sm:w-[11rem]" wire:key="ess-attendance-date-from">
                        <x-reusable-date-picker
                            id="ess-attendance-date-from"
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
                <div class="flex flex-col items-stretch gap-1 w-full sm:w-auto sm:min-w-[9.5rem]">
                    <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start">{{ __('Date To') }}</label>
                    <div class="w-full sm:w-[11rem]" wire:key="ess-attendance-date-to">
                        <x-reusable-date-picker
                            id="ess-attendance-date-to"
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
                @if($showReset)
                    <div class="inline-flex items-center gap-2 ms-auto">
                        <x-hrms.list-filter-reset :show="true" />
                    </div>
                @endif
            </div>
        @elseif($showReset)
            <div class="flex justify-end">
                <x-hrms.list-filter-reset :show="true" />
            </div>
        @endif
    </div>
</x-hrms.list-box-header>
