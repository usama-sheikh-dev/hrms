<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Leave Reports'),
            ])

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="leave-report-box">
                        @include('filament.pages.hrms-reports.partials.leave-report-filters', [
                            'leaveTypeOptions' => $leaveTypeOptions,
                            'statusOptions' => $statusOptions,
                            'employeeTypeOptions' => $employeeTypeOptions,
                            'showReset' => $showFiltersReset,
                            'showExport' => true,
                        ])

                        <div class="box-body" id="hrms-leave-report-box-body">
                            @include('filament.pages.hrms-reports.partials.leave-report-table')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
