@if($this->analyticsExportInBackground)
    <div
        wire:poll.2s="checkEmployeeAnalyticsExportStatus"
        class="mb-3 flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sky-900"
        role="status"
        aria-live="polite"
    >
        <span class="mt-0.5 inline-block size-5 shrink-0 rounded-full border-2 border-sky-200 border-t-sky-600 animate-spin" aria-hidden="true"></span>
        <div class="min-w-0">
            <p class="text-sm font-semibold mb-0">{{ $this->analyticsExportStatusMessage !== '' ? $this->analyticsExportStatusMessage : __('Employee report export is running in the background.') }}</p>
            <p class="text-xs mb-0 mt-0.5 text-sky-800/80">{{ __('You can keep using this page. The file will download automatically when it finishes.') }}</p>
        </div>
    </div>
@elseif($this->analyticsExportReady)
    <div
        wire:poll.2s="checkEmployeeAnalyticsExportStatus"
        class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900"
        role="status"
        aria-live="polite"
    >
        <div class="min-w-0">
            <p class="text-sm font-semibold mb-0">{{ $this->analyticsExportStatusMessage !== '' ? $this->analyticsExportStatusMessage : __('Employee report is ready.') }}</p>
        </div>
        <button
            type="button"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center"
            wire:click="downloadEmployeeAnalyticsExport"
            wire:loading.attr="disabled"
            wire:target="downloadEmployeeAnalyticsExport"
        >
            <i class="ri-download-2-line me-1" wire:loading.remove wire:target="downloadEmployeeAnalyticsExport"></i>
            <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="downloadEmployeeAnalyticsExport"></i>
            <span wire:loading.remove wire:target="downloadEmployeeAnalyticsExport">
                {{ ($this->analyticsExportFormat ?? '') === 'print' ? __('Open & print') : __('Download file') }}
            </span>
            <span wire:loading wire:target="downloadEmployeeAnalyticsExport">{{ __('Opening…') }}</span>
        </button>
    </div>
@endif
