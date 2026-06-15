@props([
    'boxTitle',
    'postNameOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'centreOptions' => [],
    'genderOptions' => [],
    'qualificationOptions' => [],
    'advancedFiltersActiveCount' => 0,
])

<div class="hrms-workforce-analytics-filters">
    <x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible border-b border-slate-200 pb-0" />

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 md:px-5">
            <i class="ri-filter-3-line text-primary shrink-0"></i>
            <span class="text-sm font-semibold text-slate-700">{{ __('Search') }}</span>
            @if($advancedFiltersActiveCount > 0)
                <span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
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
                    :placeholder="__('All appointment types')"
                    :searchPlaceholder="__('Search appointment types...')"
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
                <x-hrms.list-filter-dropdown
                    :options="$genderOptions"
                    wireModel="genderFilter"
                    :placeholder="__('All genders')"
                    :searchPlaceholder="__('Search...')"
                    :label="__('Gender')"
                    :fullWidth="true"
                />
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
                    wire:click="resetFilters"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn"
                    title="{{ __('Clear all filters') }}"
                >
                    <i class="ri-refresh-line me-1"></i>{{ __('Clear filters') }}
                </button>
                <button
                    type="button"
                    wire:click="applyFilters"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters"
                    class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-search-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                    {{ __('Search') }}
                </button>
            </div>
        </div>
    </div>
</div>
