{{-- Sanctioned Strength filters — registration report pattern; fixed rows 4 / 3 / search --}}
@props([
    'boxTitle',
    'employeeTypeOptions' => [],
    'officeTypeOptions' => [],
    'regionalOfficeOptions' => [],
    'subOfficeOptions' => [],
    'postOptions' => [],
    'bpsOptions' => [],
    'quotaOptions' => [],
    'occupancyOptions' => [],
    'projectOptions' => [],
    'showQuotaFilter' => true,
    'showEmployeeTypeFilter' => true,
    'showOfficeHierarchyRow' => true,
    'showOfficeFilters' => true,
    'showOccupancyFilter' => true,
    'showProjectFilter' => false,
    'enableOfficeHierarchyFilters' => false,
    'showRegionalOffice' => false,
    'showSubOffice' => false,
    'showReset' => false,
    'regionalWireKey' => 'off',
    'subWireKey' => 'off',
    'isExporting' => false,
])

@php
    $showEmployeeTypeFilter = (bool) $showEmployeeTypeFilter;
    $showOfficeHierarchyRow = (bool) $showOfficeHierarchyRow;
    $showOfficeFilters = (bool) $showOfficeFilters && $showOfficeHierarchyRow;
    $showOccupancyFilter = (bool) $showOccupancyFilter;
    $showProjectFilter = (bool) $showProjectFilter;
    $enableOfficeHierarchyFilters = (bool) $enableOfficeHierarchyFilters;
    $regionalEnabled = $enableOfficeHierarchyFilters || (bool) $showRegionalOffice;
    $subEnabled = $enableOfficeHierarchyFilters || (bool) $showSubOffice;
    // When office filters are hidden, keep employment type on the catalog row (not a lone top row).
    $employmentTypeOnTopRow = $showEmployeeTypeFilter && $showOfficeFilters;
    $employmentTypeOnCatalogRow = $showEmployeeTypeFilter && ! $showOfficeFilters;
    $showTopFilterRow = $employmentTypeOnTopRow || $showOfficeFilters;
    $topFilterCount = ($employmentTypeOnTopRow ? 1 : 0) + ($showOfficeFilters ? 3 : 0);
    $officeRowClass = match ($topFilterCount) {
        4 => 'hrms-ss-report-filters__dropdowns--row4',
        3 => 'hrms-ss-report-filters__dropdowns--row3',
        2 => 'hrms-ss-report-filters__dropdowns--row2',
        default => 'hrms-ss-report-filters__dropdowns--row1',
    };
    $catalogFilterCount = ($employmentTypeOnCatalogRow ? 1 : 0)
        + 2
        + ($showProjectFilter ? 1 : 0)
        + ($showQuotaFilter ? 1 : 0)
        + ($showOccupancyFilter ? 1 : 0);
    $catalogRowClass = match ($catalogFilterCount) {
        5 => 'hrms-ss-report-filters__dropdowns--row5',
        4 => 'hrms-ss-report-filters__dropdowns--row4',
        3 => 'hrms-ss-report-filters__dropdowns--row3',
        2 => 'hrms-ss-report-filters__dropdowns--row2',
        default => 'hrms-ss-report-filters__dropdowns--row1',
    };
@endphp

<div class="box-header hrms-ss-report-filters flex flex-col gap-4 items-center w-full">
    <h5 class="box-title mb-0 w-full text-start">{{ $boxTitle }}</h5>

    @if ($showTopFilterRow)
        {{-- Row 1: employment type (with offices) + office filters --}}
        <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
            <div @class(['hrms-ss-report-filters__dropdowns', $officeRowClass])>
                @if ($employmentTypeOnTopRow)
                    <div class="hrms-ss-report-filters__dd" wire:key="ss-filter-types-{{ md5(json_encode($employeeTypeOptions)) }}">
                        <x-hrms.list-filter-multiselect
                            :options="$employeeTypeOptions"
                            wireModel="strengthTypeFilters"
                            :placeholder="__('All employment types')"
                            :searchPlaceholder="__('Search employment types...')"
                            :summarySingular="__('type')"
                            :summaryPlural="__('types')"
                            :fullWidth="true"
                        />
                    </div>
                @endif

                @if ($showOfficeFilters)
                    <div class="hrms-ss-report-filters__dd">
                        <x-reusable-dropdown
                            :options="$officeTypeOptions"
                            valueField="id"
                            displayField="name"
                            wireModel="officeTypeFilter"
                            placeholder="All Office Types"
                            searchPlaceholder="Search office types..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>

                    <div class="hrms-ss-report-filters__dd" wire:key="ss-filter-regional-{{ $regionalWireKey }}">
                        <x-reusable-dropdown
                            :options="$regionalEnabled ? $regionalOfficeOptions : []"
                            valueField="id"
                            displayField="name"
                            wireModel="orgRegionalOfficeFilter"
                            placeholder="All Regional Offices"
                            searchPlaceholder="Search regional offices..."
                            :disabled="! $regionalEnabled"
                            :reactive="true"
                            colSpan=""
                        />
                    </div>

                    <div class="hrms-ss-report-filters__dd" wire:key="ss-filter-sub-{{ $subWireKey }}">
                        <x-reusable-dropdown
                            :options="$subEnabled ? $subOfficeOptions : []"
                            valueField="id"
                            displayField="name"
                            wireModel="orgSubOfficeFilter"
                            placeholder="All Sub Offices"
                            searchPlaceholder="Search sub offices..."
                            :disabled="! $subEnabled"
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Row 2: employment type (when no offices) / post / BPS / occupancy (optional) (+ quota when enabled) --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div @class(['hrms-ss-report-filters__dropdowns', $catalogRowClass])>
            @if ($employmentTypeOnCatalogRow)
                <div class="hrms-ss-report-filters__dd" wire:key="ss-filter-types-{{ md5(json_encode($employeeTypeOptions)) }}">
                    <x-hrms.list-filter-multiselect
                        :options="$employeeTypeOptions"
                        wireModel="strengthTypeFilters"
                        :placeholder="__('All employment types')"
                        :searchPlaceholder="__('Search employment types...')"
                        :summarySingular="__('type')"
                        :summaryPlural="__('types')"
                        :fullWidth="true"
                    />
                </div>
            @endif

            <div
                class="hrms-ss-report-filters__dd"
                wire:key="ss-filter-post-{{ md5(json_encode($this->strengthTypeFilters ?: [$this->strengthTypeFilter ?: 'all'])) }}"
            >
                <x-hrms.list-filter-multiselect
                    :options="$postOptions"
                    wireModel="postFilters"
                    :placeholder="__('All designations')"
                    :searchPlaceholder="__('Search designations...')"
                    :summarySingular="__('designation')"
                    :summaryPlural="__('designations')"
                    :fullWidth="true"
                />
            </div>

            <div
                class="hrms-ss-report-filters__dd"
                wire:key="ss-filter-payscale-{{ md5(json_encode($this->strengthTypeFilters ?: [$this->strengthTypeFilter ?: 'all'])) }}"
            >
                <x-hrms.list-filter-multiselect
                    :options="$bpsOptions"
                    wireModel="bpsFilters"
                    :placeholder="__('All pay scales')"
                    :searchPlaceholder="__('Search pay scales...')"
                    :summarySingular="__('pay scale')"
                    :summaryPlural="__('pay scales')"
                    :fullWidth="true"
                />
            </div>

            @if ($showProjectFilter)
                <div
                    class="hrms-ss-report-filters__dd"
                    wire:key="ss-filter-project-{{ md5(json_encode($this->strengthTypeFilters ?: [$this->strengthTypeFilter ?: 'all'])) }}"
                >
                    <x-reusable-dropdown
                        :options="$projectOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="projectFilter"
                        :initialValue="$this->projectFilter ?? ''"
                        placeholder="All projects"
                        searchPlaceholder="Search project..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($showQuotaFilter)
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$quotaOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="quotaFilter"
                        placeholder="All Quotas"
                        searchPlaceholder="Search quotas..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($showOccupancyFilter)
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$occupancyOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="occupancyFilter"
                        placeholder="All Occupancy"
                        searchPlaceholder="Search occupancy..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif
        </div>
    </div>

    {{-- Row 3: search + reset + PDF + Excel + Print --}}
    <div class="hrms-ss-report-filters__actions-wrap w-full flex flex-wrap justify-center items-end gap-4">
        <div class="hrms-ss-report-filters__actions flex flex-col gap-2 sm:flex-row sm:flex-wrap justify-center items-center w-full sm:w-auto max-w-3xl">
            <div class="hrms-ss-report-filters__search-group flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                <div class="hrms-ss-report-filters__search w-full sm:w-[260px] lg:w-[320px] mx-auto sm:mx-0 shrink-0">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="searchInput"
                        class="form-control pr-12 w-full"
                        placeholder="{{ __('Search post, pay scale…') }}"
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
                    wire:click="exportExcel"
                    wire:loading.delay.none.attr="disabled"
                    wire:target="exportExcel"
                    class="ti-btn ti-btn-sm ti-btn-success btn-wave w-full sm:w-auto"
                    @if($isExporting) disabled @endif
                >
                    <i class="fe fe-file-text me-1" wire:loading.delay.none.remove wire:target="exportExcel"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="exportExcel"></i>
                    <span wire:loading.delay.none.remove wire:target="exportExcel">{{ __('Excel') }}</span>
                    <span wire:loading.delay.none wire:target="exportExcel">{{ __('Generating...') }}</span>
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
        </div>
    </div>
</div>
