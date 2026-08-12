@props([
    'boxTitle',
    'employeeOptions' => [],
    'statusOptions' => [],
    'showDateRange' => true,
    'showEmployee' => true,
    'showStatus' => true,
    'showSearch' => true,
    'showReset' => false,
    'showExport' => false,
    'searchPlaceholder' => 'Search employee name, code, email...',
])

<x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
    <x-hrms.list-filter-toolbar>
        <x-slot:fields>
            @if($showDateRange)
                <x-hrms.list-filter-date-range />
            @endif
            @if($showEmployee)
                <x-hrms.list-filter-dropdown
                    :options="$employeeOptions"
                    wireModel="employeeFilter"
                    :placeholder="__('All')"
                    :searchPlaceholder="__('Search employee...')"
                    :compact="true"
                />
            @endif
            @if($showStatus)
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('All statuses')"
                    :searchPlaceholder="__('Search statuses...')"
                    :compact="true"
                />
            @endif
        </x-slot:fields>
        @if($showSearch || $showReset || $showExport)
            <x-slot:actions>
                @if($showSearch)
                    <x-hrms.list-filter-search :placeholder="$searchPlaceholder" wireModel="tableSearch" :compact="true" />
                @endif
                @if($showReset)
                    <x-hrms.list-filter-reset :show="true" />
                @endif
                <x-hrms.export-excel-button :show="$showExport" class="hrms-list-filter-action-btn" />
            </x-slot:actions>
        @endif
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
