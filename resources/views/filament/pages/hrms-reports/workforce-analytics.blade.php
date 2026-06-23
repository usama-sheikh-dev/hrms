<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', ['reportTitle' => __('Employee Analytics')])

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible mb-6">
                @include('filament.pages.hrms-reports.partials.workforce-analytics-filters', [
                    'boxTitle' => __('Employee analytics'),
                    'postNameOptions' => $postNameOptions,
                    'bpsBandOptions' => $bpsBandOptions,
                    'appointmentModeOptions' => $appointmentModeOptions,
                    'centreOptions' => $centreOptions,
                    'genderOptions' => $genderOptions,
                    'qualificationOptions' => $qualificationOptions,
                    'advancedFiltersActiveCount' => $advancedFiltersActiveCount,
                ])
            </div>

            <div class="grid grid-cols-12 gap-6">
                @include('filament.pages.hrms-reports.partials.employee-analytics-list')
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
