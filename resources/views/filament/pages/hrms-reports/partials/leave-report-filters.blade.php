@props([
    'boxTitle',
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

@php
    $today = now()->format('Y-m-d');
@endphp

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-leave-report-filters">
    <x-hrms.list-filter-toolbar>
        <x-slot:fields>
            <x-hrms.list-filter-date-range
                :fromMaxDate="$today"
                :toMaxDate="$today"
            />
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
            />
            <x-hrms.list-filter-dropdown
                :options="$employeeTypeOptions"
                wireModel="employeeTypeFilter"
                :placeholder="__('Employment type')"
                :searchPlaceholder="__('Search employment types...')"
                :compact="true"
            />
            <x-hrms.list-filter-search
                :placeholder="__('Search name, code, type, reason...')"
                wireModel="tableSearch"
                :compact="true"
            />
        </x-slot:fields>
        @if($showReset || $showExport)
            <x-slot:actions>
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
