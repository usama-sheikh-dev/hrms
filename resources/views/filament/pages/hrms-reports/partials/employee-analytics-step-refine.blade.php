@props([
    'designationOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'genderOptions' => [],
    'qualificationOptions' => [],
    'statusOptions' => [],
    'refineFiltersActiveCount' => 0,
])

<div class="hrms-workforce-analytics-filters">
    <x-hrms.list-box-header :title="__('Step 2: Refine filters')" layout="stacked-toolbar" class="overflow-visible border-b border-slate-200 pb-0" />

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 md:px-5">
            <i class="ri-filter-3-line text-primary shrink-0"></i>
            <span class="text-sm font-semibold text-slate-700">{{ __('Employee attributes') }}</span>
            @if($refineFiltersActiveCount > 0)
                <span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                    {{ __(':count selected', ['count' => $refineFiltersActiveCount]) }}
                </span>
            @endif
        </div>

        <div class="hrms-employee-advanced-search__body px-4 pb-4 md:px-5 md:pb-5">
            <div class="hrms-employee-advanced-search__grid">
                <x-hrms.list-filter-multiselect
                    :options="$designationOptions"
                    wireModel="designationFilters"
                    :placeholder="__('All designations')"
                    :searchPlaceholder="__('Search designations...')"
                    :label="__('Designation')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$bpsBandOptions"
                    wireModel="bpsBandFilters"
                    :placeholder="__('All BPS')"
                    :searchPlaceholder="__('Search BPS...')"
                    :label="__('BPS')"
                    :fullWidth="true"
                />
                <x-hrms.list-filter-multiselect
                    :options="$appointmentModeOptions"
                    wireModel="appointmentModeFilters"
                    :placeholder="__('All employment types')"
                    :searchPlaceholder="__('Search types...')"
                    :label="__('Employment type')"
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
                <x-hrms.list-filter-dropdown
                    :options="$statusOptions"
                    wireModel="statusFilter"
                    :placeholder="__('All statuses')"
                    :searchPlaceholder="__('Search...')"
                    :label="__('Status')"
                    :fullWidth="true"
                />
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    wire:click="previousStep"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
                </button>
                <div class="flex flex-wrap items-center gap-2">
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
                        <i class="ri-search-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                        <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                        {{ __('Generate report') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
