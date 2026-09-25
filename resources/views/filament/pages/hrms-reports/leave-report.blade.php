<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Leave Reports'),
            ])

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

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
