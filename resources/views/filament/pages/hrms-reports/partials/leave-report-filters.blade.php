{{-- Leave report filters — same centered design as employee analytics --}}
@props([
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

<div class="box-header">
    <div class="hrms-report-filters hrms-report-filters--centered w-full overflow-visible">
        {{-- Row 1: dates + dropdowns --}}
        <div class="hrms-report-filters__row hrms-report-filters__row--center">
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start">{{ __('Date From') }}</label>
                <x-reusable-date-picker
                    id="hrms-leave-report-date-from"
                    wireModel="dateFrom"
                    label=""
                    placeholder="dd-mm-yyyy"
                    maxDate="today"
                    :required="false"
                    :wireLive="true"
                    colSpan="w-full"
                />
            </div>
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start">{{ __('Date To') }}</label>
                <x-reusable-date-picker
                    id="hrms-leave-report-date-to"
                    wireModel="dateTo"
                    label=""
                    placeholder="dd-mm-yyyy"
                    maxDate="today"
                    minDateWireModel="dateFrom"
                    :required="false"
                    :wireLive="true"
                    colSpan="w-full"
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$leaveTypeOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="leaveTypeFilter"
                    placeholder="{{ __('All leave types') }}"
                    searchPlaceholder="{{ __('Search leave types...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$statusOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="statusFilter"
                    placeholder="{{ __('All statuses') }}"
                    searchPlaceholder="{{ __('Search statuses...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$employeeTypeOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="employeeTypeFilter"
                    placeholder="{{ __('All employment types') }}"
                    searchPlaceholder="{{ __('Search employment types...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
        </div>

        {{-- Row 2: search + reset + export --}}
        <div class="hrms-report-filters__row hrms-report-filters__row--center hrms-report-filters__row--second">
            <div class="hrms-report-filters__search shrink-0">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="tableSearch"
                    class="form-control w-full"
                    placeholder="{{ __('Search name, code, type, reason...') }}"
                    style="padding: 0.6rem 0.75rem !important;"
                >
            </div>
            @if($showReset)
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                    title="{{ __('Reset all filters') }}"
                >
                    <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                </button>
            @endif
            @if($showExport)
                <button
                    wire:click="exportCsv"
                    wire:loading.attr="disabled"
                    type="button"
                    class="ti-btn ti-btn-sm ti-btn-success btn-wave shrink-0"
                >
                    <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                    <span wire:loading.remove wire:target="exportCsv">{{ __('Excel') }}</span>
                    <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
                </button>
            @endif
        </div>
    </div>
</div>
