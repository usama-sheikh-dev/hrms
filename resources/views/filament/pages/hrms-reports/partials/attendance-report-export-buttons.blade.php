@php
    $showExport = (bool) ($showExport ?? true);
    $showReset = (bool) ($showReset ?? false);
@endphp

<div class="hrms-attendance-list-filters__exports flex flex-wrap items-center gap-2 shrink-0">
    <x-hrms.list-filter-reset :show="$showReset" :clear-dates-on-reset="true" />
    <x-hrms.export-excel-button
        :show="$showExport"
        :busy="$this->isExporting ?? false"
        class="hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center shrink-0"
    />
    <x-hrms.export-excel-button
        :show="$showExport"
        target="exportPdf"
        icon="ri-file-pdf-2-line"
        :label="__('PDF download')"
        :loading-label="__('Exporting…')"
        :busy="$this->isExporting ?? false"
        class="hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center shrink-0"
    />
    @if($showExport)
        <button
            type="button"
            wire:click="printReport"
            wire:loading.delay.none.attr="disabled"
            wire:target="printReport"
            @if($this->isExporting ?? false) disabled @endif
            class="ti-btn ti-btn-outline-primary btn-wave hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center justify-center shrink-0"
        >
            <i class="ri-printer-line me-1" wire:loading.delay.none.remove wire:target="printReport"></i>
            <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="printReport"></i>
            <span wire:loading.delay.none.remove wire:target="printReport">{{ __('Print') }}</span>
            <span wire:loading.delay.none wire:target="printReport">{{ __('Opening…') }}</span>
        </button>
    @endif
</div>
