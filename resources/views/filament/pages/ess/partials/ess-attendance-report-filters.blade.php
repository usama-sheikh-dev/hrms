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
    <x-hrms.list-filter-toolbar>
        <x-slot:fields>
            @if($isDaily)
                <x-hrms.list-filter-single-date
                    wireModel="reportDay"
                    :label="__('Date')"
                    :maxDate="$today"
                />
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('Status')"
                    :searchPlaceholder="__('Search statuses...')"
                    :compact="true"
                />
            @elseif($isMonthly)
                <x-hrms.list-filter-date-range
                    :fromMaxDate="$today"
                    :toMaxDate="$today"
                />
                <x-hrms.list-filter-month
                    wireModel="calendarMonth"
                    :label="__('Month')"
                    :maxMonth="substr($today, 0, 7)"
                />
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('Status')"
                    :searchPlaceholder="__('Search statuses...')"
                    :compact="true"
                />
            @endif
        </x-slot:fields>
        <x-slot:actions>
            <x-hrms.list-filter-search
                :placeholder="__('Search status or notes...')"
                wireModel="tableSearch"
                :compact="true"
            />
            @if($showReset)
                <x-hrms.list-filter-reset :show="true" />
            @endif
        </x-slot:actions>
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
