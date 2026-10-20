{{-- Employee Records filters — Sanctioned Strength structure + module-specific rows --}}
@props([
    'boxTitle',
    'employmentTypeOptions' => [],
    'officeTypeOptions' => [],
    'regionalOfficeOptions' => [],
    'subOfficeOptions' => [],
    'designationOptions' => [],
    'payScaleOptions' => [],
    'statusOptions' => [],
    'orgHeadOptions' => [],
    'wingOptions' => [],
    'directorOptions' => [],
    'deputyDirectorOptions' => [],
    'assistantDirectorOptions' => [],
    'showRegionalOffice' => false,
    'showSubOffice' => false,
    'showReset' => false,
    'showExport' => true,
    'isExporting' => false,
    'regionalWireKey' => 'off',
    'subWireKey' => 'off',
    'orgCascadeWireKey' => 'all',
])

@php
    $showSharedProfileFilters = $this->showSharedProfileFilters();
    $showOrgHierarchyFilters = $this->showOrgHierarchyFilters();
    $showOfficeLocationFilters = $this->showOfficeLocationFilters();
    $showModuleSelect = $this->showModuleSelectFilter();
    $showModuleSelect2 = $this->showModuleSelect2Filter();
    $showModuleFlag = $this->showModuleFlagFilter();
    $showModuleText = $this->showModuleTextFilter();
    $showModuleDates = $this->showModuleDateRange();
    $showModuleAmount = $this->showModuleAmountRange();
    $showModuleScope = $this->showModuleOfficeScopeFilter();
    $showStatusInModuleRow = $this->showStatusInModuleFilterRow();
    $showStatusInProfileRow = $showSharedProfileFilters && ! $showStatusInModuleRow;
    $moduleFilterCount = (int) $showModuleSelect + (int) $showModuleSelect2 + (int) $showModuleFlag + (int) $showModuleText + (int) $showModuleScope + (int) $showStatusInModuleRow;
    $adModuleCount = (int) $showOrgHierarchyFilters + $moduleFilterCount;
    $adModuleRowClass = $adModuleCount >= 4
        ? 'hrms-ss-report-filters__dropdowns--row4'
        : ($adModuleCount === 3
            ? 'hrms-ss-report-filters__dropdowns--row3'
            : 'hrms-ss-report-filters__dropdowns--row2');
    $isPostingModule = $this->module === 'posting';
    $isChargesModule = $this->module === 'charges';
    // Posting: designation sits on the office row; pay scale sits with module filters.
    $showPostingDesignationInOfficeRow = $isPostingModule && $showModuleSelect2;
    // Charges: charge type sits at the start of the office row.
    $showChargeTypeInOfficeRow = $isChargesModule && $showModuleSelect;
    // Employment type sits with designation / pay scale / status (not on the office row).
    $showOfficeFilterRow = $showOfficeLocationFilters || $showPostingDesignationInOfficeRow || $showChargeTypeInOfficeRow;
    $officeRowSlots = (int) $showOfficeLocationFilters * 3
        + (int) $showPostingDesignationInOfficeRow
        + (int) $showChargeTypeInOfficeRow;
    $officeRowClass = $officeRowSlots >= 4
        ? 'hrms-ss-report-filters__dropdowns--row4'
        : ($officeRowSlots === 3
            ? 'hrms-ss-report-filters__dropdowns--row3'
            : 'hrms-ss-report-filters__dropdowns--row2');
    $profileRowSlots = (int) $showSharedProfileFilters * 3 + (int) $showStatusInProfileRow;
    $profileRowClass = $profileRowSlots >= 4
        ? 'hrms-ss-report-filters__dropdowns--row4'
        : ($profileRowSlots === 3
            ? 'hrms-ss-report-filters__dropdowns--row3'
            : 'hrms-ss-report-filters__dropdowns--row2');
    if ($isPostingModule) {
        // Office-row designation is excluded; pay scale is included instead.
        $adModuleCount = (int) $showOrgHierarchyFilters
            + (int) $showModuleSelect
            + (int) $showModuleFlag
            + (int) $showModuleText
            + (int) $showModuleScope
            + 1; // pay scale
        $adModuleRowClass = $adModuleCount >= 4
            ? 'hrms-ss-report-filters__dropdowns--row4'
            : ($adModuleCount === 3
                ? 'hrms-ss-report-filters__dropdowns--row3'
                : 'hrms-ss-report-filters__dropdowns--row2');
    }
    if ($isChargesModule && $showChargeTypeInOfficeRow) {
        // Office-row charge type is excluded from the module filter row.
        $adModuleCount = (int) $showOrgHierarchyFilters
            + (int) $showModuleSelect2
            + (int) $showModuleFlag
            + (int) $showModuleText
            + (int) $showModuleScope
            + (int) $showStatusInModuleRow;
        $adModuleRowClass = $adModuleCount >= 4
            ? 'hrms-ss-report-filters__dropdowns--row4'
            : ($adModuleCount === 3
                ? 'hrms-ss-report-filters__dropdowns--row3'
                : 'hrms-ss-report-filters__dropdowns--row2');
    }
@endphp

<div class="box-header hrms-ss-report-filters flex flex-col gap-4 items-center w-full">
    <h5 class="box-title mb-0 w-full text-start">{{ $boxTitle }}</h5>

    @if ($showSharedProfileFilters)
        {{-- Row: employment type / designation / pay scale (+ status unless moved to module row) --}}
        <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
            <div @class(['hrms-ss-report-filters__dropdowns', $profileRowClass])>
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$employmentTypeOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="employmentTypeFilter"
                        placeholder="All employment types"
                        searchPlaceholder="Search employment types..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-desig-{{ $this->employmentTypeFilter ?: 'all' }}">
                    <x-reusable-dropdown
                        :options="$designationOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="designationFilter"
                        placeholder="All Designations"
                        searchPlaceholder="Search designations..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$payScaleOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="payScaleFilter"
                        placeholder="All Pay Scales"
                        searchPlaceholder="Search pay scales..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                @if ($showStatusInProfileRow)
                    <div class="hrms-ss-report-filters__dd">
                        <x-reusable-dropdown
                            :options="$statusOptions"
                            valueField="id"
                            displayField="name"
                            wireModel="statusFilter"
                            placeholder="All Status"
                            searchPlaceholder="Search status..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($showOrgHierarchyFilters)
        {{-- Row: Head → Wing → Director → DD --}}
        <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
            <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row4">
                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-head-{{ $orgCascadeWireKey }}">
                    <x-reusable-dropdown
                        :options="$orgHeadOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="orgHeadFilter"
                        placeholder="All Heads"
                        searchPlaceholder="Search heads..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-wing-{{ $orgCascadeWireKey }}-{{ $this->orgHeadFilter ?: 'all' }}">
                    <x-reusable-dropdown
                        :options="$wingOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="wingFilter"
                        placeholder="All Wings"
                        searchPlaceholder="Search wings..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-director-{{ $this->wingFilter ?: 'all' }}">
                    <x-reusable-dropdown
                        :options="$directorOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="directorFilter"
                        placeholder="All Directors"
                        searchPlaceholder="Search directors..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-dd-{{ $this->directorFilter ?: 'all' }}">
                    <x-reusable-dropdown
                        :options="$deputyDirectorOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="deputyDirectorFilter"
                        placeholder="All Deputy Directors"
                        searchPlaceholder="Search deputy directors..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            </div>
        </div>
    @endif

    @if ($showOfficeFilterRow)
        {{-- Office type / regional / sub (before module filters); omitted on Deputation --}}
        <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
            <div @class(['hrms-ss-report-filters__dropdowns', $officeRowClass])>
                @if ($showChargeTypeInOfficeRow)
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-select-office-{{ $this->module }}">
                        <x-reusable-dropdown
                            :options="$this->moduleSelectOptions()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleSelectFilter"
                            :placeholder="$this->moduleSelectPlaceholder()"
                            searchPlaceholder="Search charge types..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif

                @if ($showOfficeLocationFilters)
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

                    <div class="hrms-ss-report-filters__dd" wire:key="er-filter-regional-{{ $regionalWireKey }}">
                        <x-reusable-dropdown
                            :options="$showRegionalOffice ? $regionalOfficeOptions : []"
                            valueField="id"
                            displayField="name"
                            wireModel="orgRegionalOfficeFilter"
                            placeholder="All Regional Offices"
                            searchPlaceholder="Search regional offices..."
                            :disabled="! $showRegionalOffice"
                            :reactive="true"
                            colSpan=""
                        />
                    </div>

                    <div class="hrms-ss-report-filters__dd" wire:key="er-filter-sub-{{ $subWireKey }}">
                        <x-reusable-dropdown
                            :options="$showSubOffice ? $subOfficeOptions : []"
                            valueField="id"
                            displayField="name"
                            wireModel="orgSubOfficeFilter"
                            placeholder="All Sub Offices"
                            searchPlaceholder="Search sub offices..."
                            :disabled="! $showSubOffice"
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif

                @if ($showPostingDesignationInOfficeRow)
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-select2-office-{{ $this->module }}">
                        <x-reusable-dropdown
                            :options="$this->moduleSelect2Options()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleSelectFilter2"
                            :placeholder="$this->moduleSelect2Placeholder()"
                            searchPlaceholder="Search posting designations..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($showOrgHierarchyFilters || $moduleFilterCount > 0 || $isPostingModule)
    {{-- Row: AD (when organogram shown) + module-specific selects / flags / text --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div @class(['hrms-ss-report-filters__dropdowns', $adModuleRowClass])>
            @if ($showOrgHierarchyFilters)
                <div class="hrms-ss-report-filters__dd" wire:key="er-filter-ad-{{ $this->deputyDirectorFilter ?: 'all' }}">
                    <x-reusable-dropdown
                        :options="$assistantDirectorOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="assistantDirectorFilter"
                        placeholder="All Assistant Directors"
                        searchPlaceholder="Search assistant directors..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @php
                // Medical / Death: Status first. Disciplinary keeps Status after penalty selects.
                $statusBeforeModuleSelects = $showStatusInModuleRow
                    && in_array($this->module, ['medical_reimbursement', 'death_case'], true);
                $statusAfterModuleSelects = $showStatusInModuleRow && ! $statusBeforeModuleSelects;
            @endphp

            @if ($statusBeforeModuleSelects)
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$statusOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="statusFilter"
                        placeholder="All Status"
                        searchPlaceholder="Search status..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($isPostingModule)
                {{-- Posting: pay scale → emp. type → flag (designation is on office row) --}}
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$payScaleOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="payScaleFilter"
                        placeholder="All Pay Scales"
                        searchPlaceholder="Search pay scales..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>

                @if ($showModuleSelect)
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-select-{{ $this->module }}">
                        <x-reusable-dropdown
                            :options="$this->moduleSelectOptions()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleSelectFilter"
                            :placeholder="$this->moduleSelectPlaceholder()"
                            searchPlaceholder="Search posting emp. types..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif
            @else
                @if ($showModuleSelect && ! $showChargeTypeInOfficeRow)
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-select-{{ $this->module }}">
                        <x-reusable-dropdown
                            :options="$this->moduleSelectOptions()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleSelectFilter"
                            :placeholder="$this->moduleSelectPlaceholder()"
                            searchPlaceholder="Search..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif

                {{-- House: Allotted By sits between Accommodation Type and Hiring Type. --}}
                @if ($showModuleFlag && $this->module === 'house_requisition')
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-flag-house">
                        <x-reusable-dropdown
                            :options="$this->moduleFlagOptions()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleFlagFilter"
                            :placeholder="$this->moduleFlagPlaceholder()"
                            searchPlaceholder="Search..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif

                @if ($showModuleSelect2)
                    <div class="hrms-ss-report-filters__dd" wire:key="er-mod-select2-{{ $this->module }}-{{ $this->moduleSelectFilter ?: 'all' }}">
                        <x-reusable-dropdown
                            :options="$this->moduleSelect2Options()"
                            valueField="id"
                            displayField="name"
                            wireModel="moduleSelectFilter2"
                            :placeholder="$this->moduleSelect2Placeholder()"
                            searchPlaceholder="Search..."
                            :reactive="true"
                            colSpan=""
                        />
                    </div>
                @endif
            @endif

            @if ($statusAfterModuleSelects)
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$statusOptions"
                        valueField="id"
                        displayField="name"
                        wireModel="statusFilter"
                        placeholder="All Status"
                        searchPlaceholder="Search status..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($showModuleFlag && $this->module !== 'house_requisition')
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$this->moduleFlagOptions()"
                        valueField="id"
                        displayField="name"
                        wireModel="moduleFlagFilter"
                        :placeholder="$this->moduleFlagPlaceholder()"
                        searchPlaceholder="Search..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($showModuleScope)
                <div class="hrms-ss-report-filters__dd">
                    <x-reusable-dropdown
                        :options="$this->moduleOfficeScopeOptions()"
                        valueField="id"
                        displayField="name"
                        wireModel="moduleTextFilter"
                        placeholder="All office scopes"
                        searchPlaceholder="Search office scopes..."
                        :reactive="true"
                        colSpan=""
                    />
                </div>
            @endif

            @if ($showModuleText)
                <div class="hrms-ss-report-filters__dd">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="moduleTextFilter"
                        class="form-control w-full"
                        placeholder="{{ $this->moduleTextPlaceholder() }}"
                        style="padding: 0.6rem 0.75rem !important;"
                    >
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Module date / amount ranges --}}
    @if ($showModuleDates || $showModuleAmount)
        <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
            <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row{{ $showModuleAmount ? '4' : '2' }}">
                @if ($showModuleDates)
                    <div class="hrms-ss-report-filters__dd hrms-ss-report-filters__dd--date">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="moduleDateFrom"
                            class="form-control hrms-flatpickr-date-input w-full"
                            placeholder="{{ __('Date from') }}"
                            autocomplete="off"
                            style="padding: 0.6rem 0.75rem !important;"
                        >
                    </div>
                    <div class="hrms-ss-report-filters__dd hrms-ss-report-filters__dd--date">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="moduleDateTo"
                            class="form-control hrms-flatpickr-date-input w-full"
                            placeholder="{{ __('Date to') }}"
                            autocomplete="off"
                            style="padding: 0.6rem 0.75rem !important;"
                        >
                    </div>
                @endif
                @if ($showModuleAmount)
                    <div class="hrms-ss-report-filters__dd">
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model.live.debounce.300ms="moduleAmountMin"
                            class="form-control w-full"
                            placeholder="{{ __('Min amount') }}"
                            style="padding: 0.6rem 0.75rem !important;"
                        >
                    </div>
                    <div class="hrms-ss-report-filters__dd">
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model.live.debounce.300ms="moduleAmountMax"
                            class="form-control w-full"
                            placeholder="{{ __('Max amount') }}"
                            style="padding: 0.6rem 0.75rem !important;"
                        >
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Row 5: search + reset + PDF + Excel + Print --}}
    <div class="hrms-ss-report-filters__actions-wrap w-full flex flex-wrap justify-center items-end gap-4">
        <div class="hrms-ss-report-filters__actions flex flex-col gap-2 sm:flex-row sm:flex-wrap justify-center items-center w-full sm:w-auto max-w-3xl">
            <div class="hrms-ss-report-filters__search-group flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                <div class="hrms-ss-report-filters__search w-full sm:w-[260px] lg:w-[320px] mx-auto sm:mx-0 shrink-0">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="searchInput"
                        class="form-control pr-12 w-full"
                        placeholder="{{ $this->mainSearchPlaceholder() }}"
                        title="{{ $this->mainSearchTitle() }}"
                        style="padding: 0.6rem 0.75rem !important;"
                    >
                </div>
                <x-hrms.list-filter-reset :show="$showReset" :clear-dates-on-reset="true" />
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
            @endif
        </div>
    </div>
</div>
