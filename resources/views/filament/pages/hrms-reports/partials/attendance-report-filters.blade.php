@php
    use App\Filament\Pages\Reports\HrmsReportAttendance;
    use App\Support\HrmsAttendanceTabs;
@endphp

@props([
    'boxTitle',
    'activeTab',
    'statusOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

@php
    $isDaily = $activeTab === HrmsReportAttendance::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === HrmsReportAttendance::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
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
                :placeholder="__('Search name, title, wing...')"
                wireModel="tableSearch"
                :compact="true"
            />
            @if($showReset || $showExport)
                @if($showReset)
                    <x-hrms.list-filter-reset :show="true" />
                @endif
                @if($showExport)
                    <button
                        wire:click="exportCsv"
                        wire:loading.attr="disabled"
                        type="button"
                        class="ti-btn ti-btn-sm ti-btn-success btn-wave hrms-list-filter-action-btn"
                    >
                        <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                        <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                        <span wire:loading.remove wire:target="exportCsv">{{ __('Excel') }}</span>
                        <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
                    </button>
                @endif
            @endif
        </x-slot:actions>
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
