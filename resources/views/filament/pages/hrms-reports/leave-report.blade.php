<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div
        wire:loading.flex.delay.none
        wire:target="exportCsv,exportPdf"
        class="fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="{{ __('Preparing export') }}"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0">{{ __('Preparing your export…') }}</p>
        </div>
    </div>

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Leave Reports'),
            ])

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                @include('filament.pages.hrms-reports.partials.leave-report-filters', [
                    'boxTitle' => $listBoxTitle,
                    'leaveTypeOptions' => $leaveTypeOptions,
                    'statusOptions' => $statusOptions,
                    'employeeTypeOptions' => $employeeTypeOptions,
                    'showReset' => $showFiltersReset,
                    'showExport' => true,
                ])

                <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white border-t border-slate-100">
                    @include('filament.pages.hrms-reports.partials.leave-report-table')
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
