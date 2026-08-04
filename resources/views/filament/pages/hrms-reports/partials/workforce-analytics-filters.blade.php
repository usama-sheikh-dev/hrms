{{-- Employee analytics filters — same box-header / toolbar pattern as attendance reports --}}
@props([
    'boxTitle',
    'postNameOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'centreOptions' => [],
    'genderOptions' => [],
    'qualificationOptions' => [],
    'advancedFiltersActiveCount' => 0,
    'showReset' => false,
    'showExport' => true,
])

<div class="box-header flex items-center justify-between flex-wrap gap-3">
    <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
    <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
        <div class="relative w-full max-w-[300px] sm:w-[300px]">
            <input
                type="search"
                wire:model.live.debounce.300ms="searchInput"
                class="form-control pr-12 w-full"
                placeholder="{{ __('Search employee name, code, email...') }}"
                style="padding: 0.6rem 0.75rem !important;"
            >
        </div>

        @if($showReset)
            <button
                type="button"
                wire:click="resetFilters"
                class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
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
                class="ti-btn ti-btn-outline-primary btn-wave"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                <span wire:loading.remove wire:target="exportCsv">{{ __('Export Excel') }}</span>
                <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
            </button>
        @endif
    </div>
</div>

<div class="hrms-workforce-analytics-filters border-b border-defaultborder dark:border-defaultborder/10">
    <div class="hrms-employee-advanced-search">
        <div class="flex flex-wrap items-center gap-2 px-4 pt-3 md:px-5">
            <i class="ri-filter-3-line text-primary shrink-0"></i>
            <span class="text-sm font-semibold text-defaulttextcolor">{{ __('Filters') }}</span>
            @if($advancedFiltersActiveCount > 0)
                <span class="badge bg-primary/10 text-primary">
                    {{ __(':count selected', ['count' => $advancedFiltersActiveCount]) }}
                </span>
            @endif
        </div>

        <div class="hrms-employee-advanced-search__body px-4 pb-4 md:px-5 md:pb-5">
            <div class="hrms-employee-advanced-search__grid">
                <x-hrms.list-filter-multiselect
                    :options="$postNameOptions"
                    wireModel="postNameFilters"
                    :placeholder="__('All posts')"
                    :searchPlaceholder="__('Search posts...')"
                    :label="__('Post / designation')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$bpsBandOptions"
                    wireModel="bpsBandFilters"
                    :placeholder="__('All BPS bands')"
                    :searchPlaceholder="__('Search BPS...')"
                    :label="__('BPS')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$appointmentModeOptions"
                    wireModel="appointmentModeFilters"
                    :placeholder="__('All Employee types')"
                    :searchPlaceholder="__('Search Employee types...')"
                    :label="__('Mode of appointment')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$centreOptions"
                    wireModel="centreFilters"
                    :placeholder="__('All centres')"
                    :searchPlaceholder="__('Search centres...')"
                    :label="__('Centre / office')"
                    :fullWidth="true"
                />
                <div class="w-full relative">
                    <label class="ti-form-label mb-1">{{ __('Gender') }}</label>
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
                <x-hrms.list-filter-multiselect
                    :options="$qualificationOptions"
                    wireModel="qualificationFilters"
                    :placeholder="__('All qualifications')"
                    :searchPlaceholder="__('Search qualifications...')"
                    :label="__('Qualification')"
                    :fullWidth="true"
                />
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                <button
                    type="button"
                    wire:click="applyFilters"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters"
                    class="ti-btn ti-btn-primary !border-0 btn-wave"
                >
                    <i class="ri-search-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                    <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                    {{ __('Apply Filters') }}
                </button>
            </div>
        </div>
    </div>
</div>
