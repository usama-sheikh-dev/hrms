<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', ['reportTitle' => __('Employee Analytics')])

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible mb-6">
                @include('filament.pages.hrms-reports.partials.employee-analytics-filters', [
                    'officeTypeOptions' => $officeTypeOptions,
                    'orgRegionalOfficeOptions' => $orgRegionalOfficeOptions,
                    'orgSubOfficeOptions' => $orgSubOfficeOptions,
                    'orgWingOptions' => $orgWingOptions,
                    'orgSectionOptions' => $orgSectionOptions,
                    'orgSubSection1Options' => $orgSubSection1Options,
                    'orgSubSection2Options' => $orgSubSection2Options,
                    'designationOptions' => $designationOptions,
                    'bpsBandOptions' => $bpsBandOptions,
                    'appointmentModeOptions' => $appointmentModeOptions,
                    'qualificationOptions' => $qualificationOptions,
                    'statusCheckboxOptions' => $statusCheckboxOptions,
                    'inactiveReasonCheckboxOptions' => $inactiveReasonCheckboxOptions,
                ])
            </div>

            @if($this->showExportColumns)
                @include('filament.pages.hrms-reports.partials.employee-analytics-export-fields', [
                    'exportColumnCatalog' => $exportColumnCatalog,
                ])
            @endif

            @if($this->filtersApplied)
                <div class="grid grid-cols-12 gap-6">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-list', [
                        'exportColumnCatalog' => $exportColumnCatalog,
                    ])
                </div>
            @endif
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
