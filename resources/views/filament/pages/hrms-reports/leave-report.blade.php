<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div class="main-content app-content">
        <div class="container-fluid">
            @include('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Leave Reports'),
                'showAccessSyncButton' => true,
            ])

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="leave-report-box">
                        <div wire:key="leave-report-filters-{{ $filtersUiKey ?? $this->filtersUiKey ?? 0 }}">
                            @include('filament.pages.hrms-reports.partials.leave-report-filters', [
                                'boxTitle' => $listBoxTitle,
                                'leaveTypeOptions' => $leaveTypeOptions,
                                'statusOptions' => $statusOptions,
                                'employeeTypeOptions' => $employeeTypeOptions,
                                'showReset' => $showFiltersReset,
                                'showExport' => true,
                                'filtersUiKey' => $filtersUiKey ?? $this->filtersUiKey ?? 0,
                                'isExporting' => $this->isExporting ?? false,
                            ])
                        </div>

                        <div class="box-body relative min-h-[120px]" id="hrms-leave-report-box-body">
                            @include('filament.pages.hrms-reports.partials.leave-report-table')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.pages.hrms-reports.partials.access-sync-modal')
    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
