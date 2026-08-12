@props([
    'boxTitle',
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-leave-report-filters">
    <div class="hrms-leave-report-filters__block w-full min-w-0 flex flex-nowrap items-start justify-between gap-2 overflow-visible">
        <div class="flex flex-nowrap items-center gap-2 shrink-0 overflow-visible">
            <x-hrms.list-filter-dropdown
                :options="$leaveTypeOptions"
                wireModel="leaveTypeFilter"
                :placeholder="__('Leave type')"
                :searchPlaceholder="__('Search leave types...')"
                :compact="true"
            />
            <x-hrms.list-filter-dropdown
                :options="$statusOptions"
                wireModel="statusFilter"
                :placeholder="__('Status')"
                :searchPlaceholder="__('Search statuses...')"
                :compact="true"
                :narrow="true"
            />
            <x-hrms.list-filter-dropdown
                :options="$employeeTypeOptions"
                wireModel="employeeTypeFilter"
                :placeholder="__('Employment type')"
                :searchPlaceholder="__('Search employment types...')"
                :compact="true"
            />
            {{-- Leave reports need past + future ranges; do not clamp to today. --}}
            <x-hrms.list-filter-date-range :compact="true" />
        </div>
        <div class="hrms-leave-report-filters__search-stack flex flex-col items-stretch gap-2 flex-1 min-w-[16rem]">
            <x-hrms.list-filter-search
                :placeholder="__('Search name, code, type, reason...')"
                wireModel="tableSearch"
                :compact="true"
            />
            <div class="inline-flex flex-nowrap items-center justify-end gap-2 w-full">
                @if($showReset)
                    <x-hrms.list-filter-reset :show="true" />
                @endif
                <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn !w-auto" />
            </div>
        </div>
    </div>
</x-hrms.list-box-header>
