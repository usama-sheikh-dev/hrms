{{-- Attendance list filters — reusable filter components; date/status/search one row, export under search --}}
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
    <div class="hrms-attendance-list-filters__block w-full min-w-0 flex flex-col gap-1.5 overflow-visible">
        {{-- Same row: left filters + search (reusable components) --}}
        <div class="hrms-attendance-list-filters__row w-full min-w-0 flex flex-wrap items-center justify-between gap-2 overflow-visible">
            <div class="hrms-attendance-list-filters__left flex flex-wrap items-center gap-2 shrink-0 overflow-visible">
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
                    :narrow="true"
                />
            </div>

            <x-hrms.list-filter-search
                class="hrms-attendance-list-filters__search"
                :placeholder="__('Search name, title, wing...')"
                wireModel="tableSearch"
                :compact="true"
            />
        </div>

        @if($showReset || $showExport)
            <div class="hrms-attendance-list-filters__actions inline-flex flex-nowrap items-center justify-end gap-2 w-full">
                <x-hrms.list-filter-reset :show="$showReset" />
                <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn !w-auto" />
            </div>
        @endif
    </div>
</x-hrms.list-box-header>
