{{-- Employee analytics filters — Visit Pipeline style, centered --}}
@props([
    'postNameOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'centreOptions' => [],
    'genderOptions' => [],
    'qualificationOptions' => [],
    'showReset' => false,
    'showExport' => true,
])

<div class="box-header">
    <div class="hrms-report-filters hrms-report-filters--centered w-full overflow-visible">
        {{-- Row 1: 5 dropdowns --}}
        <div class="hrms-report-filters__row hrms-report-filters__row--center">
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$postNameOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="postNameFilter"
                    placeholder="{{ __('All posts') }}"
                    searchPlaceholder="{{ __('Search posts...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$bpsBandOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="bpsBandFilter"
                    placeholder="{{ __('All BPS bands') }}"
                    searchPlaceholder="{{ __('Search BPS...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$appointmentModeOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="appointmentModeFilter"
                    placeholder="{{ __('All Employee types') }}"
                    searchPlaceholder="{{ __('Search Employee types...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$centreOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="centreFilter"
                    placeholder="{{ __('All centres') }}"
                    searchPlaceholder="{{ __('Search centres...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$genderOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="genderFilter"
                    placeholder="{{ __('All genders') }}"
                    searchPlaceholder="{{ __('Search...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
        </div>

        {{-- Row 2: qualification + search + reset + export --}}
        <div class="hrms-report-filters__row hrms-report-filters__row--center hrms-report-filters__row--second">
            <div class="hrms-report-filters__field shrink-0">
                <x-reusable-dropdown
                    :options="$qualificationOptions"
                    valueField="id"
                    displayField="name"
                    wireModel="qualificationFilter"
                    placeholder="{{ __('All qualifications') }}"
                    searchPlaceholder="{{ __('Search qualifications...') }}"
                    :reactive="true"
                    colSpan=""
                />
            </div>
            <div class="hrms-report-filters__search shrink-0">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="tableSearch"
                    class="form-control w-full"
                    placeholder="{{ __('Search employee name, code, email...') }}"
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
