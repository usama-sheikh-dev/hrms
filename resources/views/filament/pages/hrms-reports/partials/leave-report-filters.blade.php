@props([
    'boxTitle',
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

<x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible hrms-leave-report-filters">
    <div class="hrms-leave-report-filters__block w-full min-w-0 flex flex-col items-stretch overflow-visible" style=" padding:0px 50px 0px 50px;">
        <div class="hrms-leave-report-filters__grid w-full min-w-0 max-w-full overflow-visible">
            {{-- Row 1: Leave type | Status | Employment type --}}
            <div class="hrms-leave-report-filters__row hrms-leave-report-filters__row--dropdowns">
                <div class="hrms-leave-report-filters__item">
                    <x-hrms.list-filter-dropdown
                        :options="$leaveTypeOptions"
                        wireModel="leaveTypeFilter"
                        :placeholder="__('Leave type')"
                        :searchPlaceholder="__('Search leave types...')"
                        :compact="true"
                        :fullWidth="true"
                    />
                </div>
                <div class="hrms-leave-report-filters__item">
                    <x-hrms.list-filter-dropdown
                        :options="$statusOptions"
                        wireModel="statusFilter"
                        :placeholder="__('Status')"
                        :searchPlaceholder="__('Search statuses...')"
                        :compact="true"
                        :fullWidth="true"
                    />
                </div>
                <div class="hrms-leave-report-filters__item">
                    <x-hrms.list-filter-dropdown
                        :options="$employeeTypeOptions"
                        wireModel="employeeTypeFilter"
                        :placeholder="__('Employment type')"
                        :searchPlaceholder="__('Search employment types...')"
                        :compact="true"
                        :fullWidth="true"
                    />
                </div>
            </div>

            {{-- Row 2: Date From | Date To | Search --}}
            <div class="hrms-leave-report-filters__row hrms-leave-report-filters__row--dates">
                <div class="hrms-leave-report-filters__item">
                    <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date From') }}</label>
                    <div class="w-full min-w-0" wire:key="leave-report-date-from">
                        <x-reusable-date-picker
                            id="leave-report-date-from"
                            wireModel="dateFrom"
                            label=""
                            placeholder="dd-mm-yyyy"
                            :maxDate="null"
                            :required="false"
                            colSpan=""
                            :wireLive="true"
                        />
                    </div>
                </div>
                <div class="hrms-leave-report-filters__item">
                    <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date To') }}</label>
                    <div class="w-full min-w-0" wire:key="leave-report-date-to">
                        <x-reusable-date-picker
                            id="leave-report-date-to"
                            wireModel="dateTo"
                            label=""
                            placeholder="dd-mm-yyyy"
                            :maxDate="null"
                            minDateWireModel="dateFrom"
                            :required="false"
                            colSpan=""
                            :wireLive="true"
                        />
                    </div>
                </div>
                <div class="hrms-leave-report-filters__item hrms-leave-report-filters__item--search">
                    <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight invisible select-none" aria-hidden="true">&nbsp;</label>
                    <x-hrms.list-filter-search
                        class="hrms-leave-report-filters__search"
                        :placeholder="__('Search name, code, type, reason...')"
                        wireModel="tableSearch"
                        :compact="true"
                    />
                </div>
            </div>

            {{-- Bottom: Reset (before Excel) | exports --}}
            <div class="hrms-leave-report-filters__row hrms-leave-report-filters__row--bottom">
                <div class="hrms-leave-report-filters__item hrms-leave-report-filters__item--actions">
                    <div class="hrms-leave-report-filters__actions">
                        <div class="hrms-leave-report-filters__exports">
                            <x-hrms.list-filter-reset :show="$showReset" />
                            <x-hrms.export-excel-button
                                :show="$showExport"
                                :busy="$this->isExporting"
                                class="hrms-leave-report-filters__export hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center shrink-0"
                            />
                            <x-hrms.export-excel-button
                                :show="$showExport"
                                target="exportPdf"
                                icon="ri-file-pdf-2-line"
                                :label="__('PDF download')"
                                :loading-label="__('Exporting…')"
                                :busy="$this->isExporting"
                                class="hrms-leave-report-filters__export hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center shrink-0"
                            />
                            @if($showExport)
                                <button
                                    type="button"
                                    wire:click="printReport"
                                    wire:loading.attr="disabled"
                                    wire:target="printReport"
                                    @if($this->isExporting) disabled @endif
                                    class="ti-btn ti-btn-outline-primary btn-wave hrms-leave-report-filters__export hrms-list-filter-action-btn !w-auto !h-[38px] !min-h-[38px] !py-0 inline-flex items-center justify-center shrink-0"
                                >
                                    <i class="ri-printer-line me-1" wire:loading.remove wire:target="printReport"></i>
                                    <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="printReport"></i>
                                    <span wire:loading.remove wire:target="printReport">{{ __('Print') }}</span>
                                    <span wire:loading wire:target="printReport">{{ __('Opening…') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-hrms.list-box-header>
