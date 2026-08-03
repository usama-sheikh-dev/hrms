@props([
    'orgHeadOptions' => [],
    'orgRegionalOfficeOptions' => [],
    'orgSubOfficeOptions' => [],
    'orgWingOptions' => [],
    'orgSectionOptions' => [],
    'orgSubSection1Options' => [],
    'orgSubSection2Options' => [],
    'orgFiltersActiveCount' => 0,
])

<div class="hrms-workforce-analytics-filters">
    <x-hrms.list-box-header :title="__('Step 1: Organization hierarchy')" layout="stacked-toolbar" class="overflow-visible border-b border-slate-200 pb-0" />

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 md:px-5">
            <i class="ri-organization-chart text-primary shrink-0"></i>
            <span class="text-sm font-semibold text-slate-700">{{ __('Select organization units') }}</span>
            @if($orgFiltersActiveCount > 0)
                <span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                    {{ __(':count selected', ['count' => $orgFiltersActiveCount]) }}
                </span>
            @endif
            <span class="text-xs text-slate-500">{{ __('Leave blank to include all units at that level.') }}</span>
        </div>

        <div class="hrms-employee-advanced-search__body px-4 pb-4 md:px-5 md:pb-5">
            <div class="hrms-employee-advanced-search__grid">
                <x-hrms.list-filter-multiselect
                    :options="$orgHeadOptions"
                    wireModel="orgHeadFilters"
                    :placeholder="__('All heads')"
                    :searchPlaceholder="__('Search heads...')"
                    :label="__('Head')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgRegionalOfficeOptions"
                    wireModel="orgRegionalOfficeFilters"
                    :placeholder="__('All regional offices')"
                    :searchPlaceholder="__('Search regional offices...')"
                    :label="__('Regional office')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgSubOfficeOptions"
                    wireModel="orgSubOfficeFilters"
                    :placeholder="__('All sub offices')"
                    :searchPlaceholder="__('Search sub offices...')"
                    :label="__('Sub office')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgWingOptions"
                    wireModel="orgWingFilters"
                    :placeholder="__('All wings')"
                    :searchPlaceholder="__('Search wings...')"
                    :label="__('Wing')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgSectionOptions"
                    wireModel="orgSectionFilters"
                    :placeholder="__('All sections')"
                    :searchPlaceholder="__('Search sections...')"
                    :label="__('Section')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgSubSection1Options"
                    wireModel="orgSubSection1Filters"
                    :placeholder="__('All sub-sections 1')"
                    :searchPlaceholder="__('Search...')"
                    :label="__('Sub-section 1 (DD)')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$orgSubSection2Options"
                    wireModel="orgSubSection2Filters"
                    :placeholder="__('All sub-sections 2')"
                    :searchPlaceholder="__('Search...')"
                    :label="__('Sub-section 2 (AD)')"
                    :fullWidth="true"
                />
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    wire:click="resetFilters"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-refresh-line me-1"></i>{{ __('Clear all') }}
                </button>
                <button
                    type="button"
                    wire:click="applyFilters"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters"
                    class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-arrow-right-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                    {{ __('Next: Refine filters') }}
                </button>
            </div>
        </div>
    </div>
</div>
