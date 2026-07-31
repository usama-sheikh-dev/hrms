{{-- UI-only dashboard filter drawer (open/close mirrors registration_sys). --}}
<div id="hrms-dashboard-filter-panel"
    class="hs-overlay hidden ti-offcanvas ti-offcanvas-right hrms-dashboard-filter-panel !z-[210]"
    tabindex="-1"
    aria-labelledby="hrms-dashboard-filter-panel-title"
    aria-hidden="true"
    data-hs-overlay-keyboard="true">
    <div class="ti-offcanvas-header border-b border-defaultborder dark:border-defaultborder/10 px-4 py-3 shrink-0">
        <h6 id="hrms-dashboard-filter-panel-title" class="ti-offcanvas-title !text-[1.125rem] !font-semibold mb-0 text-defaulttextcolor dark:text-defaulttextcolor/90">
            {{ __('Dashboard Filters') }}
        </h6>
        <button type="button"
            class="ti-btn ti-btn-sm ti-btn-icon ti-btn-light"
            data-hrms-filter-close
            aria-label="{{ __('Close filters') }}">
            <i class="ri-close-line text-lg"></i>
        </button>
    </div>

    <div class="hrms-dashboard-filter-content flex-1 min-h-0 overflow-y-auto">
        <div class="hrms-dashboard-filter-criteria px-4 py-3 border-b border-defaultborder dark:border-defaultborder/10"
            role="status"
            aria-live="polite">
            <p class="hrms-dashboard-filter-criteria__label mb-1">{{ __('Active criteria') }}</p>
            <p class="hrms-dashboard-filter-criteria__value mb-0">{{ __('All values') }}</p>
        </div>

        <div class="px-4 py-4 space-y-5 hrms-dashboard-filter-fields">
            <div>
                <label class="ti-form-label" for="hrms-dashboard-filter-quick-range">{{ __('Quick Date Range') }}</label>
                <select id="hrms-dashboard-filter-quick-range"
                    class="ti-form-select form-control hrms-dashboard-filter-select">
                    <option value="" selected>{{ __('Select preset') }}</option>
                    <option value="today">{{ __('Today') }}</option>
                    <option value="this_week">{{ __('This week') }}</option>
                    <option value="this_month">{{ __('This month') }}</option>
                    <option value="last_30">{{ __('Last 30 days') }}</option>
                    <option value="this_year">{{ __('This year') }}</option>
                </select>
            </div>

            <div>
                <label class="ti-form-label" for="hrms-dashboard-filter-month-year">{{ __('Month & Year') }}</label>
                <div class="relative">
                    <input type="text"
                        id="hrms-dashboard-filter-month-year"
                        class="form-control hrms-dashboard-filter-month-input"
                        placeholder="--------- ----"
                        readonly>
                    <span class="hrms-dashboard-filter-input-icon" aria-hidden="true">
                        <i class="ri-calendar-line"></i>
                    </span>
                </div>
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
                            readonly>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="hrms-dashboard-filter-custom-to">{{ __('To Date') }}</label>
                        <input type="text"
                            id="hrms-dashboard-filter-custom-to"
                            class="form-control hrms-dashboard-filter-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ti-offcanvas-footer hrms-dashboard-filter-footer !px-4 !py-3">
        <div class="grid grid-cols-2 gap-3 w-full">
            <button type="button"
                class="ti-btn ti-btn-outline-primary btn-wave w-full"
                data-hrms-filter-close>
                <i class="ri-refresh-line me-1"></i>{{ __('Reset') }}
            </button>
            <button type="button"
                class="ti-btn ti-btn-primary btn-wave w-full"
                data-hrms-filter-close>
                <i class="ri-filter-3-line me-1"></i>{{ __('Apply Filters') }}
            </button>
        </div>
    </div>
</div>
