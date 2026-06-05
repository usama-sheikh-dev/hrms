@props([
    'statusOptions' => [],
    'showStatus' => true,
    'showSingleDate' => false,
    'showDateRange' => true,
    'searchPlaceholder' => 'Search…',
    'exportTarget' => 'exportCsv',
    'showExport' => true,
    'extraFilterRow' => null,
])

@php
    $hasActiveFilters = filled($tableSearch ?? null)
        || filled($statusFilter ?? null)
        || filled($employeeTypeFilter ?? null)
        || filled($sortColumn ?? null)
        || filled($dateFrom ?? null)
        || filled($dateTo ?? null)
        || filled($reportDate ?? null);
@endphp

<div class="hrms-report-filters w-full overflow-visible">
    {{-- Row 1: dropdown filters (aligned like Visit Pipeline / Evaluation Summary) --}}
    <div class="w-full">
        <div class="hrms-report-filters__row flex flex-wrap items-end justify-start gap-2 w-full">
            @if($showStatus)
                <div class="hrms-report-filters__field shrink-0">
                    <x-reusable-dropdown
                        :options="$statusOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="statusFilter"
                        placeholder="All Statuses"
                        searchPlaceholder="Search status…"
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif
            @if($extraFilterRow)
                {!! $extraFilterRow !!}
            @endif
        </div>
    </div>

    {{-- Row 2: dates, search, reset, export --}}
    <div class="hrms-report-filters__row flex flex-wrap items-end justify-start gap-4 w-full mt-4">
        @if($showSingleDate)
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start">{{ __('Report date') }}</label>
                <x-reusable-date-picker
                    id="hrms-report-date"
                    wireModel="reportDate"
                    label=""
                    placeholder="dd-mm-yyyy"
                    :maxDate="'today'"
                    :required="false"
                    colSpan=""
                />
            </div>
        @endif
        @if($showDateRange)
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start">{{ __('Date From') }}</label>
                <x-reusable-date-picker
                    id="hrms-report-date-from"
                    wireModel="dateFrom"
                    label=""
                    placeholder="dd-mm-yyyy"
                    :maxDate="'today'"
                    :required="false"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start">{{ __('Date To') }}</label>
                <x-reusable-date-picker
                    id="hrms-report-date-to"
                    wireModel="dateTo"
                    label=""
                    placeholder="dd-mm-yyyy"
                    :maxDate="'today'"
                    :required="false"
                    colSpan=""
                />
            </div>
        @endif

        <div class="hrms-report-filters__actions flex flex-col gap-2 sm:flex-row sm:flex-wrap items-stretch sm:items-end w-full sm:w-auto sm:flex-1 sm:min-w-[280px]">
            <div class="hrms-report-filters__search w-full sm:max-w-[320px] shrink-0">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="tableSearch"
                    class="form-control w-full"
                    placeholder="{{ $searchPlaceholder }}"
                    style="padding: 0.6rem 0.75rem !important;"
                >
            </div>
            @if($hasActiveFilters)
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
                    wire:click="{{ $exportTarget }}"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-success btn-wave shrink-0"
                >
                    <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="{{ $exportTarget }}"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="{{ $exportTarget }}"></i>
                    <span wire:loading.remove wire:target="{{ $exportTarget }}">{{ __('Excel') }}</span>
                    <span wire:loading wire:target="{{ $exportTarget }}">{{ __('Exporting…') }}</span>
                </button>
            @endif
        </div>
    </div>
</div>
