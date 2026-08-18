{{-- HRMS dashboard filters — mutual exclusivity mirrors registration_sys master filter. --}}
@php
    // Included from layouts/header (not a Livewire view), so avoid bare $this.
    $hrmsFilterHost = class_exists(\Livewire\Livewire::class) ? \Livewire\Livewire::current() : null;

    $hrmsFilterQuickOptions = ($hrmsFilterHost && method_exists($hrmsFilterHost, 'getMasterFilterQuickRangeOptions'))
        ? $hrmsFilterHost->getMasterFilterQuickRangeOptions()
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
        'draft' => ($hrmsFilterHost && method_exists($hrmsFilterHost, 'getMasterFilterDraftPayload'))
            ? $hrmsFilterHost->getMasterFilterDraftPayload()
            : ['quickRange' => '', 'monthYear' => '', 'customFrom' => '', 'customTo' => ''],
        'appliedSummary' => ($hrmsFilterHost && method_exists($hrmsFilterHost, 'getMasterFilterSummary'))
            ? $hrmsFilterHost->getMasterFilterSummary()
            : 'All values',
        'isDefault' => ($hrmsFilterHost && method_exists($hrmsFilterHost, 'isMasterFilterAtDefault'))
            ? $hrmsFilterHost->isMasterFilterAtDefault()
            : true,
        'quickRangeOptions' => $hrmsFilterQuickOptions,
    ];
@endphp
@once
{{-- Alpine component must exist before this panel is initialized (Vite may load later). --}}
<script>
    window.hrmsDashboardFilterPanel = window.hrmsDashboardFilterPanel || function () {
        return {
            draft: { quickRange: '', monthYear: '', customFrom: '', customTo: '' },
            appliedSummary: 'All values',
            criteriaSummary: 'All values',
            isDefault: true,
            isApplying: false,
            errors: {},
            _clearing: false,
            quickRangeOpen: false,
            quickRangeSearch: '',
            quickRangeOptions: [],
            initFromConfig() {
                var raw = this.$el && this.$el.getAttribute('data-hrms-dashboard-filter-config');
                if (!raw) return;
                try {
                    var parsed = JSON.parse(raw);
                    if (!this.draft || typeof this.draft !== 'object') this.draft = {};
                    this.draft.quickRange = (parsed.draft && parsed.draft.quickRange) || '';
                    this.draft.monthYear = (parsed.draft && parsed.draft.monthYear) || '';
                    this.draft.customFrom = (parsed.draft && parsed.draft.customFrom) || '';
                    this.draft.customTo = (parsed.draft && parsed.draft.customTo) || '';
                    this.appliedSummary = parsed.appliedSummary || 'All values';
                    this.isDefault = !!parsed.isDefault;
                    this.criteriaSummary = this.appliedSummary;
                    if (Array.isArray(parsed.quickRangeOptions)) this.quickRangeOptions = parsed.quickRangeOptions;
                } catch (e) {}
            },
            quickRangeLabel() {
                var id = this.draft && this.draft.quickRange;
                if (!id) return '';
                var opts = this.quickRangeOptions || [];
                for (var i = 0; i < opts.length; i++) {
                    if (String(opts[i].id) === String(id)) return opts[i].name;
                }
                return String(id);
            },
            filteredQuickRangeOptions() {
                var q = String(this.quickRangeSearch || '').toLowerCase();
                var opts = this.quickRangeOptions || [];
                if (!q) return opts;
                return opts.filter(function (o) {
                    return String(o.name || '').toLowerCase().indexOf(q) !== -1;
                });
            },
            toggleQuickRange() {
                this.quickRangeOpen = !this.quickRangeOpen;
                if (this.quickRangeOpen) {
                    this._quickRangeOpenedAt = Date.now();
                    var self = this;
                    if (typeof this.positionQuickRangeMenu === 'function') {
                        this.$nextTick(function () { self.positionQuickRangeMenu(); });
                    }
                }
            },
            selectQuickRange(id) {
                this.draft.quickRange = id || '';
                this.quickRangeOpen = false;
                this.quickRangeSearch = '';
                this.isDefault = !(this.draft.quickRange || this.draft.monthYear || this.draft.customFrom || this.draft.customTo);
                if (typeof this.updateCriteriaPreview === 'function') this.updateCriteriaPreview();
            },
            positionQuickRangeMenu() {
                var btn = this.$refs && this.$refs.quickRangeButton;
                var menu = this.$refs && this.$refs.quickRangeMenu;
                if (!btn || !menu) return;
                var r = btn.getBoundingClientRect();
                menu.style.position = 'fixed';
                menu.style.top = (r.bottom + 4) + 'px';
                menu.style.left = r.left + 'px';
                menu.style.width = r.width + 'px';
                menu.style.zIndex = '99999';
            },
            closePanel() { if (window.closeHrmsDashboardFilterPanel) window.closeHrmsDashboardFilterPanel(); },
            applyFilters() { if (window.applyHrmsDashboardFilters) window.applyHrmsDashboardFilters(); },
            resetFilters() { if (window.resetHrmsDashboardFilters) window.resetHrmsDashboardFilters(); },
            updateCriteriaPreview() {
                var hasDraft = this.draft && (this.draft.quickRange || this.draft.monthYear || this.draft.customFrom || this.draft.customTo);
                this.isDefault = !hasDraft && (!this.appliedSummary || this.appliedSummary === 'All values');
            },
        };
    };
    document.addEventListener('alpine:init', function () {
        if (!window.Alpine || window.__hrmsDashboardFilterAlpineInlineRegistered) return;
        window.__hrmsDashboardFilterAlpineInlineRegistered = true;
        window.Alpine.data('hrmsDashboardFilterPanel', window.hrmsDashboardFilterPanel);
    });

    (function () {
        if (window.__hrmsDashboardFilterInlineBound) return;
        window.__hrmsDashboardFilterInlineBound = true;

        var PANEL_ID = 'hrms-dashboard-filter-panel';
        var TRIGGER_ID = 'hrms-dashboard-filter-trigger';

        function panelEl() { return document.getElementById(PANEL_ID); }

        function isPanelOpen() {
            var panel = panelEl();
            if (!panel) return false;
            if (!(panel.classList.contains('open') || panel.classList.contains('opened'))) return false;
            if (panel.classList.contains('hidden') || panel.style.display === 'none') return false;
            return true;
        }

        function setBodyFilterOpen(open) {
            document.body.classList.toggle('hrms-dashboard-filter-open', !!open);
        }

        function eventIsOnFilterTrigger(event) {
            var target = event.target;
            if (target && target.closest && target.closest('#hrms-dashboard-filter-trigger, .hrms-dashboard-filter-trigger')) {
                return true;
            }
            var x = event.clientX;
            var y = event.clientY;
            if (typeof x !== 'number' || typeof y !== 'number') return false;
            var nodes = document.querySelectorAll('.hrms-dashboard-filter-trigger');
            for (var i = 0; i < nodes.length; i++) {
                var r = nodes[i].getBoundingClientRect();
                if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) return true;
            }
            return false;
        }

        function ensureBackdrop() {
            var backdropId = PANEL_ID + '-backdrop';
            if (document.getElementById(backdropId)) return;
            var backdrop = document.createElement('div');
            backdrop.id = backdropId;
            backdrop.className = 'hs-overlay-backdrop fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-80 dark:bg-neutral-900';
            backdrop.style.zIndex = '10270';
            backdrop.style.inset = '0';
            backdrop.style.top = '0';
            backdrop.style.left = '0';
            backdrop.style.right = '0';
            backdrop.style.bottom = '0';
            backdrop.style.insetInlineStart = '0';
            backdrop.addEventListener('click', function () {
                if (window.closeHrmsDashboardFilterPanel) window.closeHrmsDashboardFilterPanel();
                else inlineClose();
            });
            document.body.appendChild(backdrop);
            document.body.classList.add('overflow-hidden');
        }

        function releasePanelFocus(panel) {
            var active = document.activeElement;
            if (active && panel && panel.contains(active) && typeof active.blur === 'function') {
                active.blur();
            }
        }

        function inlineClose() {
            var panel = panelEl();
            if (!panel) return;
            releasePanelFocus(panel);
            panel.classList.remove('open', 'opened');
            panel.classList.add('hidden');
            try { panel.inert = false; } catch (e) {}
            panel.removeAttribute('inert');
            panel.setAttribute('aria-hidden', 'true');
            panel.style.display = 'none';
            panel.style.pointerEvents = 'none';
            setBodyFilterOpen(false);
            var backdrop = document.getElementById(PANEL_ID + '-backdrop');
            if (backdrop) backdrop.remove();
            document.body.classList.remove('hrms-dashboard-filter-open');
            if (!document.querySelector('.fi-modal, .fi-modal-close-overlay, .hs-overlay.open, .hs-overlay.opened')) {
                document.body.classList.remove('overflow-hidden', 'hs-overlay-open', 'overlay-open');
            }
            var trigger = document.getElementById(TRIGGER_ID);
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
                trigger.classList.remove('active', 'show');
                try { trigger.blur(); } catch (e) {}
            }
        }

        function inlineOpen() {
            var panel = panelEl();
            if (!panel) return;
            if (panel.parentElement !== document.body) {
                document.body.appendChild(panel);
            }
            try { panel.inert = false; } catch (e) {}
            panel.removeAttribute('inert');
            panel.classList.remove('hidden');
            panel.classList.add('open', 'opened');
            panel.setAttribute('aria-hidden', 'false');
            panel.style.display = 'flex';
            panel.style.pointerEvents = 'auto';
            panel.style.transform = 'none';
            panel.style.overflow = 'visible';
            panel.style.top = '0';
            panel.style.height = '100%';
            panel.style.zIndex = '10280';
            setBodyFilterOpen(true);
            ensureBackdrop();
            var trigger = document.getElementById(TRIGGER_ID);
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
        }

        function onTriggerClick(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            if (window.toggleHrmsDashboardFilterPanel) {
                window.toggleHrmsDashboardFilterPanel();
                return;
            }
            if (isPanelOpen()) {
                (window.closeHrmsDashboardFilterPanel || inlineClose)();
            } else {
                (window.openHrmsDashboardFilterPanel || inlineOpen)();
            }
        }

        document.addEventListener('click', function (event) {
            if (!eventIsOnFilterTrigger(event)) return;
            onTriggerClick(event);
        }, true);

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || !target.closest) return;
            if (target.closest('[data-hrms-filter-close]')) {
                event.preventDefault();
                event.stopPropagation();
                (window.closeHrmsDashboardFilterPanel || inlineClose)();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isPanelOpen()) {
                var panel = panelEl();
                if (panel && panel._x_dataStack && panel._x_dataStack[0] && panel._x_dataStack[0].quickRangeOpen) {
                    panel._x_dataStack[0].quickRangeOpen = false;
                    return;
                }
                if (window.closeHrmsDashboardFilterPanel) window.closeHrmsDashboardFilterPanel();
                else inlineClose();
            }
        });

        document.addEventListener('click', function (event) {
            var panel = panelEl();
            if (!panel || !panel._x_dataStack || !panel._x_dataStack[0] || !panel._x_dataStack[0].quickRangeOpen) return;
            if (panel._x_dataStack[0]._quickRangeOpenedAt && Date.now() - panel._x_dataStack[0]._quickRangeOpenedAt < 150) return;
            var wrap = document.getElementById('hrms-dashboard-filter-quick-range-dropdown');
            var menu = document.getElementById('hrms-dashboard-filter-quick-range-menu');
            if ((wrap && wrap.contains(event.target)) || (menu && menu.contains(event.target))) return;
            panel._x_dataStack[0].quickRangeOpen = false;
        });
    })();
</script>
<div id="hrms-dashboard-filter-panel"
    class="hidden hrms-dashboard-filter-panel !z-[10280]"
    tabindex="-1"
    aria-labelledby="hrms-dashboard-filter-panel-title"
    aria-hidden="true"
    wire:ignore
    data-hrms-dashboard-filter-config='@json($hrmsFilterPanelConfig)'
    x-data="hrmsDashboardFilterPanel()"
    x-init="initFromConfig()">
    <div class="ti-offcanvas-header border-b border-defaultborder dark:border-defaultborder/10 px-4 py-3 shrink-0 flex items-center justify-between gap-3">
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
                <label class="ti-form-label">{{ __('Quick Date Range') }}</label>
                <div id="hrms-dashboard-filter-quick-range-dropdown" class="relative">
                    <button type="button"
                        x-ref="quickRangeButton"
                        @click.stop="toggleQuickRange()"
                        style="box-sizing: border-box; height: 38px; min-height: 38px; max-height: 38px; padding: 0 0.75rem !important;"
                        class="w-full form-control text-left flex items-center gap-2 overflow-hidden bg-white border border-defaultborder dark:border-defaultborder/10 dark:bg-bodybg"
                        :class="{ 'border-primary': quickRangeOpen }">
                        <span class="min-w-0 flex-1 truncate text-start leading-none text-defaulttextcolor dark:text-white"
                            x-text="quickRangeLabel() || 'Select preset'"></span>
                        <svg class="h-4 w-4 shrink-0 transition-transform text-textmuted" :class="{ 'rotate-180': quickRangeOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <template x-teleport="body">
                        <div x-ref="quickRangeMenu"
                            id="hrms-dashboard-filter-quick-range-menu"
                            class="w-full bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded shadow-lg"
                            x-show="quickRangeOpen"
                            x-cloak
                            @click.stop
                            @keydown.escape.window="quickRangeOpen = false">
                            <input type="text"
                                placeholder="{{ __('Search presets...') }}"
                                class="w-full px-3 py-2 border-b border-defaultborder dark:border-defaultborder/10 focus:outline-none form-control bg-transparent"
                                x-model="quickRangeSearch"
                                @keydown.escape.stop="quickRangeOpen = false">
                            <ul class="reusable-dropdown-options-list max-h-60 overflow-y-auto" style="max-height: 240px;">
                                <template x-for="opt in filteredQuickRangeOptions()" :key="opt.id">
                                    <li class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                                        :data-value="opt.id"
                                        @click.stop="selectQuickRange(opt.id)">
                                        <div class="text-defaulttextcolor dark:text-white" x-text="opt.name"></div>
                                    </li>
                                </template>
                                <template x-if="filteredQuickRangeOptions().length === 0">
                                    <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center">{{ __('No options found') }}</li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>
                <input type="hidden" id="hrms-dashboard-filter-quick-range" x-model="draft.quickRange">
                <p class="text-danger text-xs mt-1" x-show="errors.quickRange" x-text="errors.quickRange" x-cloak></p>
            </div>

            <div>
                <label class="ti-form-label" for="hrms-dashboard-filter-month-year">{{ __('Month & Year') }}</label>
                <div class="relative">
                    <input type="text"
                        id="hrms-dashboard-filter-month-year"
                        class="form-control hrms-dashboard-filter-month-input"
                        placeholder="--------- ----"
                        readonly
                        autocomplete="off"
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
                            class="form-control hrms-dashboard-filter-date-input hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            autocomplete="off"
                            x-ref="customFromInput">
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1" for="hrms-dashboard-filter-custom-to">{{ __('To Date') }}</label>
                        <input type="text"
                            id="hrms-dashboard-filter-custom-to"
                            class="form-control hrms-dashboard-filter-date-input hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            autocomplete="off"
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
                id="hrms-dashboard-filter-reset-btn"
                data-hrms-filter-reset
                @click.prevent="resetFilters()"
                :disabled="isApplying || isDefault"
                :class="{ 'opacity-50': isDefault }">
                <i class="ri-refresh-line me-1"></i>{{ __('Reset') }}
            </button>
            <button type="button"
                class="ti-btn ti-btn-primary btn-wave w-full"
                id="hrms-dashboard-filter-apply-btn"
                data-hrms-filter-apply
                @click.prevent="applyFilters()"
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

<div id="hrms-dashboard-filter-loading-overlay"
    class="fixed inset-0 z-[10290] hidden items-center justify-center bg-black/30"
    style="display: none;"
    aria-live="polite"
    aria-busy="false">
    <div class="rounded-xl bg-white dark:bg-bodybg px-5 py-4 shadow-lg flex items-center gap-3">
        <span class="nvqf-overlay-spin h-5 w-5 rounded-full border-2 border-primary border-t-transparent shrink-0" aria-hidden="true"></span>
        <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">{{ __('Updating dashboard...') }}</span>
    </div>
</div>
@endonce
