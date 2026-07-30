{{-- HRMS dashboard filters — mutual exclusivity mirrors registration_sys master filter. --}}
@php
    $hrmsFilterQuickOptions = method_exists($this, 'getMasterFilterQuickRangeOptions')
        ? $this->getMasterFilterQuickRangeOptions()
        : [
            ['id' => 'today', 'name' => 'Today'],
            ['id' => 'last_7_days', 'name' => 'Last 7 Days'],
            ['id' => 'last_30_days', 'name' => 'Last 30 Days'],
            ['id' => 'this_month', 'name' => 'This Month'],
            ['id' => 'last_month', 'name' => 'Last Month'],
            ['id' => 'this_quarter', 'name' => 'This Quarter'],
            ['id' => 'last_quarter', 'name' => 'Last Quarter'],
            ['id' => 'this_year', 'name' => 'This Year'],
            ['id' => 'last_year', 'name' => 'Last Year'],
        ];
    $hrmsFilterPanelConfig = [
        'draft' => method_exists($this, 'getMasterFilterDraftPayload')
            ? $this->getMasterFilterDraftPayload()
            : ['quickRange' => '', 'monthYear' => '', 'customFrom' => '', 'customTo' => ''],
        'appliedSummary' => method_exists($this, 'getMasterFilterSummary')
            ? $this->getMasterFilterSummary()
            : 'All values',
        'isDefault' => method_exists($this, 'isMasterFilterAtDefault')
            ? $this->isMasterFilterAtDefault()
            : true,
    ];
@endphp
<div id="hrms-dashboard-filter-panel"
    class="hs-overlay hidden ti-offcanvas ti-offcanvas-right hrms-dashboard-filter-panel !z-[10160]"
    tabindex="-1"
    aria-labelledby="hrms-dashboard-filter-panel-title"
    aria-hidden="true"
    data-hs-overlay-keyboard="true"
    wire:ignore
    data-hrms-dashboard-filter-config='@json($hrmsFilterPanelConfig)'
    x-data="window.hrmsDashboardFilterPanel ? window.hrmsDashboardFilterPanel() : {
        draft: { quickRange: '', monthYear: '', customFrom: '', customTo: '' },
        appliedSummary: 'All values',
        criteriaSummary: 'All values',
        isDefault: true,
        isApplying: false,
        errors: {},
        initFromConfig() {},
        closePanel() { if (window.closeHrmsDashboardFilterPanel) window.closeHrmsDashboardFilterPanel(); },
        applyFilters() {},
        resetFilters() {}
    }"
    x-init="typeof initFromConfig === 'function' && initFromConfig()">
    <div class="ti-offcanvas-header border-b border-defaultborder dark:border-defaultborder/10 px-4 py-3 shrink-0">
        <h6 id="hrms-dashboard-filter-panel-title" class="ti-offcanvas-title !text-[1.125rem] !font-semibold mb-0 text-defaulttextcolor dark:text-defaulttextcolor/90">
            {{ __('Dashboard Filters') }}
        </h6>
            <button type="button"
                class="ti-btn ti-btn-sm ti-btn-icon ti-btn-light"
                data-hrms-filter-close
                @click.prevent="closePanel()"
                aria-label="{{ __('Close filters') }}">
                <i class="ri-close-line text-lg"></i>
            </button>
    </div>

    <div class="hrms-dashboard-filter-content flex-1 min-h-0 overflow-y-auto">
        <div class="hrms-dashboard-filter-criteria px-4 py-3 border-b border-defaultborder dark:border-defaultborder/10"
            role="status"
            aria-live="polite">
            <p class="hrms-dashboard-filter-criteria__label mb-1">{{ __('Active criteria') }}</p>
            <p class="hrms-dashboard-filter-criteria__value mb-0" x-text="criteriaSummary"></p>
        </div>

        <div class="px-4 py-4 space-y-5 hrms-dashboard-filter-fields">
            <div>
                <label class="ti-form-label" for="hrms-dashboard-filter-quick-range">{{ __('Quick Date Range') }}</label>
                <select id="hrms-dashboard-filter-quick-range"
                    class="ti-form-select form-control hrms-dashboard-filter-select"
                    x-model="draft.quickRange">
                    <option value="">{{ __('Select preset') }}</option>
                    @foreach ($hrmsFilterQuickOptions as $option)
                        <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                    @endforeach
                </select>
                <p class="text-danger text-xs mt-1" x-show="errors.quickRange" x-text="errors.quickRange" x-cloak></p>
            </div>

            <div>
                <label class="ti-form-label" for="hrms-dashboard-filter-month-year">{{ __('Month & Year') }}</label>
                <div class="relative">
                    <input type="month"
                        id="hrms-dashboard-filter-month-year"
                        class="form-control hrms-dashboard-filter-month-input"
                        max="{{ now()->format('Y-m') }}"
                        x-model="draft.monthYear"
                        x-ref="monthYearInput">
                    <span class="hrms-dashboard-filter-input-icon" aria-hidden="true">
                        <i class="ri-calendar-line"></i>
                    </span>
                </div>
                <p class="text-danger text-xs mt-1" x-show="errors.monthYear" x-text="errors.monthYear" x-cloak></p>
            </div>

            <div>
                <p class="ti-form-label mb-2">{{ __('Custom Date Range') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="hrms-dashboard-filter-custom-from">{{ __('From Date') }}</label>
                        <input type="text"
                            id="hrms-dashboard-filter-custom-from"
                            class="form-control hrms-dashboard-filter-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            x-ref="customFromInput">
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="hrms-dashboard-filter-custom-to">{{ __('To Date') }}</label>
                        <input type="text"
                            id="hrms-dashboard-filter-custom-to"
                            class="form-control hrms-dashboard-filter-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            x-ref="customToInput">
                    </div>
                </div>
                <p class="text-danger text-xs mt-1" x-show="errors.customFrom" x-text="errors.customFrom" x-cloak></p>
                <p class="text-danger text-xs mt-1" x-show="errors.customTo" x-text="errors.customTo" x-cloak></p>
            </div>
        </div>
    </div>

    <div class="ti-offcanvas-footer hrms-dashboard-filter-footer !px-4 !py-3">
        <div class="grid grid-cols-2 gap-3 w-full">
            <button type="button"
                class="ti-btn ti-btn-outline-primary btn-wave w-full"
                data-hrms-filter-reset
                id="hrms-dashboard-filter-reset-btn">
                <i class="ri-refresh-line me-1"></i>{{ __('Reset') }}
            </button>
            <button type="button"
                class="ti-btn ti-btn-primary btn-wave w-full"
                data-hrms-filter-apply
                id="hrms-dashboard-filter-apply-btn">
                <i class="ri-filter-3-line me-1"></i>{{ __('Apply Filters') }}
            </button>
        </div>
    </div>
</div>

<div id="hrms-dashboard-filter-loading-overlay"
    class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/30"
    style="display: none;"
    aria-live="polite"
    aria-busy="true">
    <div class="rounded-xl bg-white dark:bg-bodybg px-5 py-4 shadow-lg flex items-center gap-3">
        <span class="nvqf-overlay-spin h-5 w-5 rounded-full border-2 border-primary border-t-transparent shrink-0" aria-hidden="true"></span>
        <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">{{ __('Updating dashboard...') }}</span>
    </div>
</div>
