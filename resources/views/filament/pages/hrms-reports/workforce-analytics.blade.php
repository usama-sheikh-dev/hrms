<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            @include('filament.pages.hrms-reports.partials.header', ['reportTitle' => __('Employee Analytics')])

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="employee-analytics-box">
                        @include('filament.pages.hrms-reports.partials.workforce-analytics-filters', [
                            'boxTitle' => __('Employee Analytics'),
                            'postNameOptions' => $postNameOptions,
                            'bpsBandOptions' => $bpsBandOptions,
                            'appointmentModeOptions' => $appointmentModeOptions,
                            'centreOptions' => $centreOptions,
                            'genderOptions' => $genderOptions,
                            'qualificationOptions' => $qualificationOptions,
                            'advancedFiltersActiveCount' => $advancedFiltersActiveCount,
                            'showReset' => $showFiltersReset,
                            'showExport' => true,
                        ])

                        <div class="box-body" id="hrms-employee-analytics-box-body">
                            @include('filament.pages.hrms-reports.partials.employee-analytics-list')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
