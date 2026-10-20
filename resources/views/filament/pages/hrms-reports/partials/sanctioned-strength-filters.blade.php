@props([
    'boxTitle',
    'donorOptions' => [],
    'cadreGroupOptions' => [],
    'occupancyOptions' => [],
    'activeFilterCount' => 0,
])

<div class="hrms-workforce-analytics-filters">
    <x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible border-b border-slate-200 pb-0" />

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 md:px-5">
            <i class="ri-filter-3-line text-primary shrink-0"></i>
            <span class="text-sm font-semibold text-slate-700">{{ __('Analyze sanctioned strength') }}</span>
            @if($activeFilterCount > 0)
                <span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                    {{ __(':count selected', ['count' => $activeFilterCount]) }}
                </span>
            @endif
            <div class="ms-auto">
                <x-hrms.list-filter-reset :show="$activeFilterCount > 0" />
            </div>
        </div>

        <div class="hrms-employee-advanced-search__body px-4 pb-4 md:px-5 md:pb-5">
            <div class="hrms-employee-advanced-search__grid">
                <div class="flex flex-col gap-1.5 min-w-0">
                    <label class="text-xs font-medium text-slate-600">{{ __('Search') }}</label>
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="searchInput"
                        placeholder="{{ __('Post, BPS, donor…') }}"
                        class="ti-form-input w-full"
                    />
                </div>

                <x-hrms.list-filter-multiselect
                    :options="$donorOptions"
                    wireModel="donorFilters"
                    :placeholder="__('All donors')"
                    :searchPlaceholder="__('Search donors...')"
                    :label="__('Donor')"
                    :fullWidth="true"
                />

                <x-hrms.list-filter-dropdown
                    :options="$cadreGroupOptions"
                    wireModel="cadreGroupFilter"
                    :placeholder="__('All cadre groups')"
                    :searchPlaceholder="__('Search cadre groups...')"
                    :label="__('Cadre group')"
                    :fullWidth="true"
                />

                <x-hrms.list-filter-dropdown
                    :options="$occupancyOptions"
                    wireModel="occupancyFilter"
                    :placeholder="__('All occupancy')"
                    :searchPlaceholder="__('Search occupancy...')"
                    :label="__('Occupancy')"
                    :fullWidth="true"
                />
            </div>
        </div>
    </div>
</div>
