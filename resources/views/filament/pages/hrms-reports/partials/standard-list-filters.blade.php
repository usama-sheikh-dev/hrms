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
                    :placeholder="__('All employees')"
                    :searchPlaceholder="__('Search employees...')"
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
            </x-slot:actions>
        @endif
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
