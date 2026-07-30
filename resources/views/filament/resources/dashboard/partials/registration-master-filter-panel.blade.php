@if ($this->canShowMasterFilter())
@php
    $masterFilterQuickOptions = $this->getMasterFilterQuickRangeOptions();
    $masterFilterInitialDraft = [
        'quickRange' => $masterFilterQuickRange ?? '',
        'monthYear' => $masterFilterMonthYear ?? '',
        'customFrom' => $masterFilterCustomFrom ?? '',
        'customTo' => $masterFilterCustomTo ?? '',
    ];
    $masterFilterPanelConfig = [
        'draft' => $masterFilterInitialDraft,
        'appliedSummary' => $this->getMasterFilterSummary(),
        'isDefault' => $this->isMasterFilterAtDefault(),
    ];
@endphp
<div id="registration-master-filter-panel"
    class="hs-overlay hidden ti-offcanvas ti-offcanvas-right registration-master-filter-panel !z-[110]"
    tabindex="-1"
    aria-labelledby="registration-master-filter-panel-title"
    data-hs-overlay-keyboard="true"
    wire:ignore
    data-registration-master-filter-config='@json($masterFilterPanelConfig)'
    x-data="registrationMasterFilterPanel()"
    x-init="initFromConfig()">
    <div class="ti-offcanvas-header border-b border-defaultborder dark:border-defaultborder/10 px-4 py-3 shrink-0">
        <h6 id="registration-master-filter-panel-title" class="ti-offcanvas-title !text-[1.125rem] !font-semibold mb-0 text-defaulttextcolor dark:text-defaulttextcolor/90">
            {{ __('Dashboard Filters') }}
        </h6>
        <button type="button"
            class="ti-btn ti-btn-sm ti-btn-icon ti-btn-light"
            @click.prevent="closePanel()"
            aria-label="{{ __('Close filters') }}">
            <i class="ri-close-line text-lg"></i>
        </button>
    </div>

    <div class="registration-master-filter-content flex-1 min-h-0 overflow-y-auto">
        <div class="registration-master-filter-criteria px-4 py-3 border-b border-defaultborder dark:border-defaultborder/10"
            role="status"
            aria-live="polite">
            <p class="registration-master-filter-criteria__label mb-1">{{ __('Active criteria') }}</p>
            <p class="registration-master-filter-criteria__value mb-0" x-text="criteriaSummary"></p>
        </div>

        <div class="px-4 py-4 space-y-5 registration-master-filter-fields">
            <div>
                <label class="ti-form-label" for="registration-master-filter-quick-range">{{ __('Quick Date Range') }}</label>
                <div id="registration-master-filter-quick-range-dropdown">
                    <x-reusable-dropdown
                        :options="$masterFilterQuickOptions"
                        valueField="id"
                        displayField="name"
                        placeholder="Select preset"
                        searchPlaceholder="Search presets..."
                        alpineModel="draft.quickRange"
                        :initialValue="$masterFilterQuickRange ?? ''"
                        colSpan=""
                    />
                </div>
                <p class="text-danger text-xs mt-1" x-show="errors.quickRange" x-text="errors.quickRange" x-cloak></p>
            </div>

            <div>
                <label class="ti-form-label" for="registration-master-filter-month-year">{{ __('Month & Year') }}</label>
                <div class="relative">
                    <input type="text"
                        id="registration-master-filter-month-year"
                        class="form-control registration-master-filter-month-input"
                        placeholder="--------- ----"
                        readonly
                        x-ref="monthYearInput">
                    <span class="registration-master-filter-input-icon" aria-hidden="true">
                        <i class="ri-calendar-line"></i>
                    </span>
                </div>
                <p class="text-danger text-xs mt-1" x-show="errors.monthYear" x-text="errors.monthYear" x-cloak></p>
            </div>

            <div>
                <p class="ti-form-label mb-2">{{ __('Custom Date Range') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="registration-master-filter-custom-from">{{ __('From Date') }}</label>
                        <input type="text"
                            id="registration-master-filter-custom-from"
                            class="form-control registration-master-filter-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            x-ref="customFromInput">
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="registration-master-filter-custom-to">{{ __('To Date') }}</label>
                        <input type="text"
                            id="registration-master-filter-custom-to"
                            class="form-control registration-master-filter-date-input"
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

    <div class="ti-offcanvas-footer registration-master-filter-footer !px-4 !py-3">
        <div class="grid grid-cols-2 gap-3 w-full">
            <button type="button"
                class="ti-btn ti-btn-outline-primary btn-wave w-full"
                @click="resetFilters()"
                :disabled="isApplying || isDefault"
                :class="{ 'opacity-50 pointer-events-none': isDefault }">
                <i class="ri-refresh-line me-1"></i>{{ __('Reset') }}
            </button>
            <button type="button"
                class="ti-btn ti-btn-primary btn-wave w-full"
                @click="applyFilters()"
                :disabled="isApplying">
                <span x-show="!isApplying" x-cloak class="inline-flex items-center justify-center gap-1">
                    <i class="ri-filter-3-line"></i>{{ __('Apply Filters') }}
                </span>
                <span x-show="isApplying" x-cloak class="inline-flex items-center justify-center gap-2">
                    <span class="nvqf-overlay-spin h-4 w-4 rounded-full border-2 border-white border-t-transparent shrink-0" aria-hidden="true"></span>
                    {{ __('Applying...') }}
                </span>
            </button>
        </div>
    </div>
</div>
@endif
