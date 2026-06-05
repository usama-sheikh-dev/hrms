@props([
    'boxTitle',
    'designationOptions' => [],
    'reportingManagerOptions' => [],
    'activeStatusOptions' => [],
    'showReset' => false,
    'showExport' => false,
])

<x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
    <x-hrms.list-filter-toolbar>
        <x-slot:fields>
            <x-hrms.list-filter-dropdown
                :options="$designationOptions"
                wireModel="designationFilter"
                :placeholder="__('All designations')"
                :searchPlaceholder="__('Search designations...')"
                :compact="true"
            />
            <x-hrms.list-filter-dropdown
                :options="$reportingManagerOptions"
                wireModel="managerFilter"
                :placeholder="__('All reporting managers')"
                :searchPlaceholder="__('Search managers...')"
                :compact="true"
            />
            <x-hrms.list-filter-dropdown
                :options="$activeStatusOptions"
                wireModel="statusFilter"
                :placeholder="__('All statuses')"
                :searchPlaceholder="__('Search status...')"
                :compact="true"
            />
        </x-slot:fields>
        <x-slot:actions>
            <x-hrms.list-filter-search
                :placeholder="__('Search employee name, code, email...')"
                wireModel="tableSearch"
                :compact="true"
            />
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
    </x-hrms.list-filter-toolbar>
</x-hrms.list-box-header>
