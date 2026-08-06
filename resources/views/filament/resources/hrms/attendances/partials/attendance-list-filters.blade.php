{{-- Attendance list filters — one-line toolbar (same pattern as attendance report / leave report) --}}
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

<x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
    <x-hrms.list-filter-toolbar>
        <x-slot:fields>
            @if($isDaily)
                <x-hrms.list-filter-single-date
                    wireModel="reportDay"
                    :label="__('Date')"
                    maxDate="today"
                />
            @elseif($isMonthly)
                <x-hrms.list-filter-date-range
                    :fromMaxDate="$today"
                    :toMaxDate="$today"
                    :compact="true"
                />
            @endif

            <x-hrms.list-filter-dropdown
                :options="$statusOptions"
                wireModel="statusFilter"
                :placeholder="__('All Status')"
                :searchPlaceholder="__('Search status...')"
                :compact="true"
            />

            <x-hrms.list-filter-search
                :placeholder="__('Search name, title, wing...')"
                wireModel="tableSearch"
                :compact="true"
            />
        </x-slot:fields>

        @if($showReset || $showExport)
            <x-slot:actions>
                <x-hrms.list-filter-reset :show="$showReset" />
                <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn" />
            </x-slot:actions>
        @endif
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
