{{-- Leave report filters — same 3-row layout as Attendance / Sanctioned Strength reports --}}
@php
    $boxTitle = $boxTitle ?? __('Leave');
    $leaveTypeOptions = $leaveTypeOptions ?? [];
    $statusOptions = $statusOptions ?? [];
    $employeeTypeOptions = $employeeTypeOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
    $isExporting = (bool) ($isExporting ?? ($this->isExporting ?? false));
    $filtersUiKey = $filtersUiKey ?? ($this->filtersUiKey ?? 0);
@endphp

<div class="box-header hrms-ss-report-filters flex flex-col gap-4 items-center w-full">
    <h5 class="box-title mb-0 w-full text-start">{{ $boxTitle }}</h5>

    {{-- Row 1: dropdowns --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full" wire:ignore>
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row3">
            <div class="hrms-ss-report-filters__dd" wire:key="leave-filter-emp-type-{{ $filtersUiKey }}">
                <x-reusable-dropdown
                    :options="$employeeTypeOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="employeeTypeFilter"
                    :initialValue="$this->employeeTypeFilter"
                    placeholder="{{ __('All Employment Types') }}"
                    searchPlaceholder="{{ __('Search employment types...') }}"
                    :reactive="true"
                    :liveDebounceMs="200"
                    colSpan=""
                />
            </div>
            <div class="hrms-ss-report-filters__dd" wire:key="leave-filter-type-{{ $filtersUiKey }}">
                <x-reusable-dropdown
                    :options="$leaveTypeOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="leaveTypeFilter"
                    :initialValue="$this->leaveTypeFilter"
                    placeholder="{{ __('All Leave Types') }}"
                    searchPlaceholder="{{ __('Search leave types...') }}"
                    :reactive="true"
                    :liveDebounceMs="200"
                    colSpan=""
                />
            </div>
            <div class="hrms-ss-report-filters__dd" wire:key="leave-filter-status-{{ $filtersUiKey }}">
                <x-reusable-dropdown
                    :options="$statusOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="statusFilter"
                    :initialValue="$this->statusFilter"
                    placeholder="{{ __('All Status') }}"
                    searchPlaceholder="{{ __('Search statuses...') }}"
                    :reactive="true"
                    :liveDebounceMs="200"
                    colSpan=""
                />
            </div>
        </div>
    </div>

    {{-- Row 2: dates --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full" wire:ignore>
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row2">
            <div class="hrms-ss-report-filters__dd hrms-ss-report-filters__dd--date">
                <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date From') }}</label>
                <div class="w-full min-w-0" wire:key="leave-report-date-from-{{ $filtersUiKey }}">
                    <x-reusable-date-picker
                        :id="'leave-report-date-from-'.$filtersUiKey"
                        wireModel="dateFrom"
                        label=""
                        placeholder="dd-mm-yyyy"
                        :maxDate="'today'"
                        :required="false"
                        colSpan=""
                        :wireLive="true"
                    />
                </div>
            </div>
            <div class="hrms-ss-report-filters__dd hrms-ss-report-filters__dd--date">
                <label class="ti-form-label !mb-0 !text-xs text-textmuted block w-full text-start leading-tight">{{ __('Date To') }}</label>
                <div class="w-full min-w-0" wire:key="leave-report-date-to-{{ $filtersUiKey }}">
                    <x-reusable-date-picker
                        :id="'leave-report-date-to-'.$filtersUiKey"
                        wireModel="dateTo"
                        label=""
                        placeholder="dd-mm-yyyy"
                        :maxDate="'today'"
                        minDateWireModel="dateFrom"
                        :required="false"
                        colSpan=""
                        :wireLive="true"
                    />
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: search + reset + PDF + Excel + Print --}}
    <div class="hrms-ss-report-filters__actions-wrap w-full flex flex-wrap justify-center items-end gap-4">
        <div class="hrms-ss-report-filters__actions flex flex-col gap-2 sm:flex-row sm:flex-wrap justify-center items-center w-full sm:w-auto max-w-3xl">
            <div class="hrms-ss-report-filters__search-group flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                <div class="hrms-ss-report-filters__search w-full sm:w-[260px] lg:w-[320px] mx-auto sm:mx-0 shrink-0">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="tableSearch"
                        class="form-control pr-12 w-full"
                        placeholder="{{ __('Search name, code, type, reason...') }}"
                        style="padding: 0.6rem 0.75rem !important;"
                    >
                </div>
                @if($showReset)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave w-full sm:w-auto shrink-0"
                        title="{{ __('Reset all filters') }}"
                    >
                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                    </button>
                @endif
            </div>

            @if($showExport)
                <div class="hrms-ss-report-filters__exports flex flex-wrap justify-center items-center gap-2 w-full sm:w-auto">
                    <button
                        type="button"
                        wire:click="exportPdf"
                        wire:loading.delay.none.attr="disabled"
                        wire:target="exportPdf"
                        class="ti-btn ti-btn-sm ti-btn-danger btn-wave w-full sm:w-auto"
                        @if($isExporting) disabled @endif
                    >
                        <i class="fe fe-file-text me-1" wire:loading.delay.none.remove wire:target="exportPdf"></i>
                        <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="exportPdf"></i>
                        <span wire:loading.delay.none.remove wire:target="exportPdf">{{ __('PDF') }}</span>
                        <span wire:loading.delay.none wire:target="exportPdf">{{ __('Generating...') }}</span>
                    </button>
                    <button
                        type="button"
                        wire:click="exportCsv"
                        wire:loading.delay.none.attr="disabled"
                        wire:target="exportCsv"
                        class="ti-btn ti-btn-sm ti-btn-success btn-wave w-full sm:w-auto"
                        @if($isExporting) disabled @endif
                    >
                        <i class="fe fe-file-text me-1" wire:loading.delay.none.remove wire:target="exportCsv"></i>
                        <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="exportCsv"></i>
                        <span wire:loading.delay.none.remove wire:target="exportCsv">{{ __('Excel') }}</span>
                        <span wire:loading.delay.none wire:target="exportCsv">{{ __('Generating...') }}</span>
                    </button>
                    <button
                        type="button"
                        wire:click="printReport"
                        wire:loading.delay.none.attr="disabled"
                        wire:target="printReport"
                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave w-full sm:w-auto"
                        @if($isExporting) disabled @endif
                    >
                        <i class="ri-printer-line me-1" wire:loading.delay.none.remove wire:target="printReport"></i>
                        <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="printReport"></i>
                        <span wire:loading.delay.none.remove wire:target="printReport">{{ __('Print') }}</span>
                        <span wire:loading.delay.none wire:target="printReport">{{ __('Opening…') }}</span>
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
