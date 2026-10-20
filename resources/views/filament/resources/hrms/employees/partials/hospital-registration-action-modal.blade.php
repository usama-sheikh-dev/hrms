@php
    $dedicatedPage = (bool) ($dedicatedPage ?? false);
    $form = $this->hospitalRegistrationForm ?? [];
    $canDownload = \App\Support\Hrms::canDownloadStoredFiles();
    $downloadUrl = ($canDownload && filled($form['employeeId'] ?? null))
        ? route('hrms.employees.hospital-registration.download', ['employee' => $form['employeeId']])
        : null;
@endphp

<style>
    @media print {
        body * { visibility: hidden !important; }
        #hospital-registration-print-root,
        #hospital-registration-print-root * { visibility: visible !important; }
        #hospital-registration-print-root {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            max-height: none !important;
            overflow: visible !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            background: #fff !important;
            z-index: 9999 !important;
        }
        .hrms-hospital-form-toolbar { display: none !important; }
    }
</style>

<div class="flex flex-wrap items-start justify-between gap-3 mb-4 hrms-hospital-form-toolbar">
    <div class="min-w-0">
        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Hospital Registration Form') }}</h3>
        @if(filled($this->actionEmployeeLabel ?? null))
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center justify-end gap-2">
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" onclick="window.print()">
            <i class="ri-printer-line me-1"></i>{{ __('Print') }}
        </button>
        @if($downloadUrl)
            <a href="{{ $downloadUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave" target="_blank" rel="noopener">
                <i class="ri-download-2-line me-1"></i>{{ __('Download') }}
            </a>
        @endif
        @unless($dedicatedPage)
            <button
                type="button"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                wire:click="closeEmployeeActionModal"
                title="{{ __('Close') }}"
                aria-label="{{ __('Close') }}"
            >
                <i class="ri-close-line text-xl"></i>
            </button>
        @endunless
    </div>
</div>

<div id="hospital-registration-print-root" @class([
    'rounded-lg border border-slate-200 bg-white overflow-auto p-3',
    'max-h-[65vh]' => ! $dedicatedPage,
])>
    @include('filament.resources.hrms.employees.partials.hospital-registration-form-content', array_merge($form, ['forPdf' => false]))
</div>

@unless($dedicatedPage)
    <div class="flex justify-end gap-2 mt-4 hrms-hospital-form-toolbar">
        <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
    </div>
@endunless
