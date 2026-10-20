/**
 * Single source reusable dropdown runtime (module-only).
 * Mirrors previously inlined logic from reusable-dropdown-runtime.blade.php.
 */
function resolveWireFromElement(el) {
    if (!el || typeof window.Livewire === 'undefined' || !window.Livewire.find) return null;
    const root = el.closest?.('[wire\\:id]');
    if (!root) return null;
    const id = root.getAttribute('wire:id');
    if (!id) return null;
    try {
        return window.Livewire.find(id);
    } catch (_) {
        return null;
    }
}

function writeAlpineModel(component, path, value) {
    if (!component || !path) return;
    const expression = String(path);

    // Bracket / dynamic paths (e.g. rows[key].gender): drive via hidden input + x-model.
    if (/[\[\]]/.test(expression)) {
        const hidden = component.$refs?.hiddenInput;
        if (hidden) {
            hidden.value = value == null ? '' : String(value);
            hidden.dispatchEvent(new Event('input', { bubbles: true }));
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }
        return;
    }

    const parts = expression.split('.');
    const rootKey = parts[0];

    const apply = (root) => {
        if (!root || typeof root !== 'object') return false;
        if (!Object.prototype.hasOwnProperty.call(root, rootKey) && !(rootKey in root)) {
            return false;
        }
        let obj = root;
        for (let i = 0; i < parts.length - 1; i++) {
            const key = parts[i];
            if (obj[key] == null || typeof obj[key] !== 'object') return false;
            obj = obj[key];
        }
        obj[parts[parts.length - 1]] = value;
        return true;
    };

    const stacks = [];
    if (component.$el && Array.isArray(component.$el._x_dataStack)) {
        stacks.push(component.$el._x_dataStack);
    }
    let node = component.$el ? component.$el.parentElement : null;
    while (node) {
        if (Array.isArray(node._x_dataStack)) stacks.push(node._x_dataStack);
        node = node.parentElement;
    }

    for (const stack of stacks) {
        for (let i = 0; i < stack.length; i++) {
            if (apply(stack[i])) return;
        }
    }
}

function readAlpineModel(component, path) {
    if (!component || !path || !component.$el) return undefined;
    try {
        if (typeof window.Alpine?.evaluate === 'function') {
            return window.Alpine.evaluate(component.$el, String(path));
        }
    } catch (_) {}
    return undefined;
}

function safeLivewireComponent(alpineComponent) {
    const fromDom = resolveWireFromElement(alpineComponent?.$el);
    if (fromDom) {
        return fromDom;
    }

    try {
        return alpineComponent?.$wire ?? null;
    } catch (_) {
        return null;
    }
}

window.reusableDropdown = function reusableDropdown(config) {
    const generatedId = 'dropdown-' + Math.random().toString(36).substring(2, 11);
    const resolvedId = config.componentId || config.domId || generatedId;

    return {
        componentId: resolvedId,
        domId: config.domId || resolvedId,
        alpineModel: config.alpineModel || null,
        onSelect: typeof config.onSelect === 'function' ? config.onSelect : null,
        isOpen: false,
        searchQuery: '',
        selectedValue: (config.selectedValue === undefined || config.selectedValue === null || config.selectedValue === '')
            ? null
            : config.selectedValue,
        selectedTitle: '',
        options: Array.isArray(config.options) ? config.options : [],
        filteredOptions: Array.isArray(config.options) ? [...config.options] : [],
        optgroups: Array.isArray(config.optgroups) ? config.optgroups : [],
        filteredOptgroups: Array.isArray(config.optgroups) ? [...config.optgroups] : [],
        placeholder: config.placeholder || 'Select Option',
        valueField: config.valueField || 'id',
        displayField: config.displayField || 'name',
        subDisplayField: config.subDisplayField || null,
        disabledField: config.disabledField || 'disabled',
        badgeField: config.badgeField || 'badge',
        wireModel: config.wireModel || '',
        showAbove: false,
        floatingMenu: false,
        menuTop: 0,
        menuLeft: 0,
        menuWidth: 0,
        dropdownZIndex: 1050,
        initialDisabled: config.initialDisabled || false,
        isViewOnly: false,
        // Never start in Loading — empty cascade children show the placeholder / "No options found".
        // Mid-request UX uses opacity on the wrapper, not this flag (hrms-cascade-loading-active was too aggressive).
        isHydrating: false,
        deferred: config.deferred || false,
        /** When true, hidden input uses wire:model.live — sync via DOM input only so Livewire wire:loading targets match. */
        reactive: !!config.reactive,
        required: !!config.required,
        fieldName: config.fieldName || '',
        fieldId: config.fieldId || '',
        validationType: config.validationType || null,
        validationFunction: config.validationFunction || null,
        errorCheckTrigger: 0,

        get isDisabled() {
            // Do not disable when options.length === 0 — user should open and see "No options found".
            return this.initialDisabled || !Array.isArray(this.options);
        },

        /** Touch-gated when parent form exposes showErr (registration_sys parity). */
        get hasError() {
            this.errorCheckTrigger;
            const field = this.fieldName;
            if (!field) {
                return false;
            }
            try {
                const stack = this.$el?._x_dataStack || [];
                for (const data of stack) {
                    if (data && typeof data.showErr === 'function') {
                        return !!data.showErr(field);
                    }
                }
            } catch (_) {
                /* ignore */
            }
            const err = this.getParentErrors()[field];
            return !!err;
        },

        get showLoader() {
            if (this.isHydrating) return true;
            if (this._cascadeLoading) return true;
            try {
                if (this.$el?.closest?.('.hrms-cascade-loading-active')) return true;
            } catch (_) {}
            return false;
        },

        get menuPanelStyle() {
            if (this.floatingMenu) {
                return [
                    `z-index: ${this.dropdownZIndex}`,
                    'position: fixed',
                    `top: ${this.menuTop}px`,
                    `left: ${this.menuLeft}px`,
                    `width: ${this.menuWidth}px`,
                    'right: auto',
                ].join('; ');
            }

            return `z-index: ${this.dropdownZIndex}; position: absolute; left: 0; right: 0;`;
        },

        /** Refresh options from server-rendered data attribute after Livewire morph (Alpine x-data keeps stale @js). */
        mergeOptionsFromDataset() {
            try {
                const raw = this.$el?.dataset?.dropdownOptions;
                if (raw && typeof raw === 'string') {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        this.options = parsed;
                        this.filteredOptions = [...parsed];
                    }
                }

                const rawGroups = this.$el?.dataset?.dropdownOptgroups;
                if (rawGroups && typeof rawGroups === 'string') {
                    const parsedGroups = JSON.parse(rawGroups);
                    if (Array.isArray(parsedGroups)) {
                        this.optgroups = parsedGroups;
                        this.filteredOptgroups = [...parsedGroups];
                    }
                }

                if (this.searchQuery && this.searchQuery.trim()) {
                    this.filterOptions();
                } else if (!this.searchQuery.trim()) {
                    this.filteredOptgroups = Array.isArray(this.optgroups) ? [...this.optgroups] : [];
                }
            } catch (_) {}
        },

        emptyOptionsLabel() {
            try {
                if (this.$el?.closest?.('.hrms-cascade-loading-active')) {
                    return 'Loading…';
                }
            } catch (_) {}

            return 'No options found';
        },

        /**
         * Closed trigger label.
         * Prefer placeholder when nothing is selected (e.g. cascade child waiting on parent
         * — "Select Penalty" not "No options found"). Empty list copy is for the open menu.
         */
        closedButtonLabel() {
            if (this.selectedTitle && String(this.selectedTitle).trim() !== '') {
                return this.selectedTitle;
            }
            if (this.placeholder && String(this.placeholder).trim() !== '') {
                return this.placeholder;
            }
            if (Array.isArray(this.options) && this.options.length === 0) {
                return this.emptyOptionsLabel();
            }

            return 'Select Option';
        },

        /** Force re-read options + selection (used after dependent Livewire updates). */
        refreshFromDom() {
            this.mergeOptionsFromDataset();
            this.syncSelectedFromLivewire();
            if ((!this.selectedTitle || String(this.selectedTitle).trim() === '') && this.selectedValue) {
                this.setSelectedTitle(this.selectedValue);
            }
            // Never auto-pick the first option when the current value is missing from the
            // (possibly mid-morph) options list — that silently rewrites sibling selects
            // on Livewire remorph (e.g. Transfer Regional Office Multan → Lahore).
            // Keep the known selection; the label may briefly be empty until options catch up.
            if (
                this.selectedValue !== undefined
                && this.selectedValue !== null
                && String(this.selectedValue).trim() !== ''
            ) {
                const h = this.$refs?.hiddenInput;
                if (h && String(h.value).trim() === '') {
                    h.value = String(this.selectedValue);
                }
            }
        },

        findOptionByValue(value) {
            if (value === undefined || value === null || value === '') {
                return null;
            }

            const match = (option) =>
                option
                && typeof option === 'object'
                && String(option[this.valueField]) === String(value);

            const flat = this.options.find(match);
            if (flat) {
                return flat;
            }

            for (const group of this.optgroups) {
                const opt = group.options?.find(match);
                if (opt) {
                    return opt;
                }
            }

            return null;
        },

        /**
         * Resolve current value.
         * Reactive (wire:model.live): Livewire is source of truth so resetFilters clears the UI.
         * Deferred: hidden input first, then $wire.get.
         */
        getCurrentWireValue() {
            const wire = safeLivewireComponent(this);

            if (!this.wireModel || !wire) {
                try {
                    const hidden = this.$refs?.hiddenInput;
                    if (hidden) {
                        return hidden.value;
                    }
                } catch (_) {}
                return undefined;
            }

            let wireValue;
            try {
                if (typeof wire.get === 'function') {
                    wireValue = wire.get(this.wireModel);
                } else {
                    wireValue = this.wireModel
                        .split('.')
                        .reduce((obj, key) => (obj == null ? undefined : obj[key]), wire);
                }
            } catch (_) {
                wireValue = undefined;
            }

            if (this.reactive) {
                return wireValue ?? '';
            }

            try {
                const hidden = this.$refs?.hiddenInput;
                if (hidden) {
                    const hv = hidden.value;
                    if (hv !== undefined && hv !== null && String(hv).trim() !== '') {
                        return hv;
                    }
                }
            } catch (_) {}

            if (wireValue !== undefined && wireValue !== null) {
                return wireValue;
            }

            return wireValue;
        },

        init() {
            this.isViewOnly = this.$el.closest('.view-only-mode') !== null;
            this._cascadeLoading = false;

            if (typeof window.dropdownZIndexCounter === 'undefined') {
                window.dropdownZIndexCounter = 9999;
            }
            this.dropdownZIndex = window.dropdownZIndexCounter++;

            if (!Array.isArray(this.options)) this.options = [];
            if (!Array.isArray(this.optgroups)) this.optgroups = [];
            this.filteredOptions = [...this.options];
            this.filteredOptgroups = [...this.optgroups];
            this.mergeOptionsFromDataset();

            // Watch the closest cascade wrapper for the hrms-cascade-loading-active class.
            // Delay attaching the observer until after the initial Livewire hydration commit
            // so that the page-load render does not trigger _cascadeLoading on all dropdowns.
            const cascadeWrapper = this.$el?.closest?.('[wire\\:loading\\.class~="hrms-cascade-loading-active"]')
                ?? this.$el?.closest?.('.hrms-cascade-loading-active')?.parentElement;

            if (cascadeWrapper) {
                // Defer observer attachment past initial hydration (Livewire fires its first
                // commit synchronously during page load; 400ms covers slow connections too).
                const attachObserver = () => {
                    const cascadeObserver = new MutationObserver((mutations) => {
                        for (const mutation of mutations) {
                            if (mutation.type !== 'attributes' || mutation.attributeName !== 'class') continue;
                            const el = mutation.target;
                            const isLoading = el.classList.contains('hrms-cascade-loading-active');
                            if (isLoading) {
                                // Livewire request started — mark this dropdown as loading and
                                // close the menu if it happens to be open.
                                this._cascadeLoading = true;
                                if (this.isOpen) this.closeDropdown();
                            } else if (this._cascadeLoading) {
                                // Request finished — refresh options then clear the loading flag.
                                this._cascadeLoading = false;
                                this.$nextTick(() => {
                                    this.mergeOptionsFromDataset();
                                    this.syncSelectedFromLivewire();
                                });
                            }
                        }
                    });

                    cascadeObserver.observe(cascadeWrapper, { attributes: true });
                    this.$el.addEventListener('alpine:destroyed', () => cascadeObserver.disconnect());
                };

                // Wait until Livewire has completed its initial hydration pass before
                // watching for cascade class changes to avoid false loading states on load.
                if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function') {
                    let initialized = false;
                    const removeHook = Livewire.hook('commit', ({ component, commit, respond, succeed, fail }) => {
                        succeed(({ snapshot, effect }) => {
                            if (!initialized) {
                                initialized = true;
                                removeHook();
                                // Give the DOM one more tick to settle before watching.
                                setTimeout(attachObserver, 0);
                            }
                        });
                    });
                } else {
                    setTimeout(attachObserver, 500);
                }
            }

            if (safeLivewireComponent(this)) {
                const updateOptions = () => {
                    this.$nextTick(() => {
                        this.mergeOptionsFromDataset();
                        this.syncSelectedFromLivewire();
                    });
                };
                document.addEventListener('livewire:update', updateOptions);
                document.addEventListener('livewire:navigated', updateOptions);

                let removeMorphHook = null;
                if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function') {
                    removeMorphHook = Livewire.hook('morph.updated', ({ el }) => {
                        if (el === this.$el || (this.$el && this.$el.contains(el))) {
                            updateOptions();
                        } else if (this.$el && el && el.contains && el.contains(this.$el)) {
                            // Parent remorphed (e.g. Extension charge type) — refresh this dropdown.
                            this.refreshFromDom();
                        }
                    });
                }

                const handleChargeOptionsUpdated = () => {
                    this.$nextTick(() => this.refreshFromDom());
                };
                if (typeof Livewire !== 'undefined' && typeof Livewire.on === 'function') {
                    Livewire.on('hrms-extension-charge-options-updated', handleChargeOptionsUpdated);
                }
                document.addEventListener('hrms-extension-charge-options-updated', handleChargeOptionsUpdated);

                const handleFiltersReset = () => {
                    this.$nextTick(() => {
                        this.mergeOptionsFromDataset();
                        const v = this.getCurrentWireValue();
                        const empty = v === undefined || v === null || String(v).trim() === '';
                        if (empty) {
                            // Explicit reset action: clear stale UI selection even if previous
                            // transient-empty protection would otherwise keep the old label.
                            this.clearWireSelection({ silent: true });
                            return;
                        }
                        this.syncSelectedFromLivewire();
                    });
                };
                if (typeof Livewire !== 'undefined' && typeof Livewire.on === 'function') {
                    Livewire.on('filters-reset', handleFiltersReset);
                }
                document.addEventListener('filters-reset', handleFiltersReset);

                this.$el.addEventListener('alpine:destroyed', () => {
                    document.removeEventListener('livewire:update', updateOptions);
                    document.removeEventListener('livewire:navigated', updateOptions);
                    document.removeEventListener('filters-reset', handleFiltersReset);
                    document.removeEventListener('hrms-extension-charge-options-updated', handleChargeOptionsUpdated);
                    if (typeof removeMorphHook === 'function') {
                        removeMorphHook();
                    }
                });
            }

            if (this.wireModel && !this.deferred) {
                // Show label immediately from server-rendered initialValue (edit forms).
                if (this.selectedValue !== undefined && this.selectedValue !== null && String(this.selectedValue).trim() !== '') {
                    this.setSelectedTitle(this.selectedValue);
                    this.$nextTick(() => {
                        const h = this.$refs?.hiddenInput;
                        if (h && String(h.value).trim() === '') {
                            h.value = this.selectedValue;
                        }
                    });
                }

                const runInitialSync = () => {
                    this.syncSelectedFromLivewire();
                };
                this.$nextTick(() => {
                    runInitialSync();
                    requestAnimationFrame(runInitialSync);
                    setTimeout(runInitialSync, 0);
                    setTimeout(runInitialSync, 50);
                    setTimeout(runInitialSync, 150);
                    setTimeout(runInitialSync, 400);
                });

                this.$watch(
                    () => {
                        try {
                            return this.getCurrentWireValue();
                        } catch (_) {
                            return undefined;
                        }
                    },
                    (value) => {
                        let resolved = value;
                        if (
                            !this.reactive
                            && (resolved === undefined || resolved === null || String(resolved).trim() === '')
                        ) {
                            const hidden = this.$refs?.hiddenInput;
                            const hv = hidden ? hidden.value : '';
                            if (hv !== undefined && hv !== null && String(hv).trim() !== '') {
                                resolved = hv;
                            }
                        }
                        const empty = resolved === undefined || resolved === null || String(resolved).trim() === '';
                        if (empty) {
                            // Reactive filters (wire:model.live) must trust server clears on tab/reset.
                            // Deferred form fields still protect against a transient empty hydrate.
                            if (
                                !this.reactive
                                && this.selectedValue !== undefined
                                && this.selectedValue !== null
                                && String(this.selectedValue).trim() !== ''
                            ) {
                                this.setSelectedTitle(this.selectedValue);
                                return;
                            }
                            this.clearWireSelection({ silent: true });
                            return;
                        }
                        if (String(resolved) !== String(this.selectedValue ?? '')) {
                            this.selectedValue = resolved;
                            this.setSelectedTitle(resolved);
                        }
                    },
                );
            } else if (this.deferred && this.selectedValue) {
                this.setSelectedTitle(this.selectedValue);
            }

            if (!this.wireModel && this.$refs && this.$refs.hiddenInput) {
                if (this.selectedValue !== undefined && this.selectedValue !== null && String(this.selectedValue) !== '') {
                    this.setSelectedTitle(this.selectedValue);
                }
                const syncFromHiddenInput = () => {
                    const v = this.$refs.hiddenInput.value;
                    if (v !== undefined && v !== null && String(v) !== '') {
                        this.selectedValue = v;
                        this.setSelectedTitle(v);
                    } else {
                        this.selectedValue = null;
                        this.selectedTitle = '';
                    }
                };
                const syncFromAlpineModel = () => {
                    if (!this.alpineModel) {
                        syncFromHiddenInput();
                        return;
                    }
                    const v = readAlpineModel(this, this.alpineModel);
                    if (v !== undefined && v !== null && String(v) !== '') {
                        this.selectedValue = v;
                        this.setSelectedTitle(v);
                        if (this.$refs.hiddenInput) {
                            this.$refs.hiddenInput.value = String(v);
                        }
                    } else {
                        this.selectedValue = null;
                        this.selectedTitle = '';
                    }
                };
                this.$nextTick(() => {
                    syncFromAlpineModel();
                    this.$refs.hiddenInput.addEventListener('input', syncFromHiddenInput);
                    this.$refs.hiddenInput.addEventListener('change', syncFromHiddenInput);
                });
                if (this.alpineModel && typeof this.$watch === 'function') {
                    this.$watch(
                        () => {
                            try {
                                return readAlpineModel(this, this.alpineModel);
                            } catch (_) {
                                return undefined;
                            }
                        },
                        (value) => {
                            const next = value === undefined || value === null || String(value).trim() === ''
                                ? null
                                : value;
                            if (String(next ?? '') === String(this.selectedValue ?? '')) {
                                return;
                            }
                            this.selectedValue = next;
                            this.setSelectedTitle(next);
                            if (this.$refs?.hiddenInput) {
                                this.$refs.hiddenInput.value = next == null ? '' : String(next);
                            }
                        },
                    );
                }
            } else if (this.onSelect && this.selectedValue !== undefined && this.selectedValue !== null && this.selectedValue !== '') {
                this.setSelectedTitle(this.selectedValue);
            }

            this.$nextTick(() => {
                this.mergeOptionsFromDataset();
                if (this.selectedValue !== undefined && this.selectedValue !== null && String(this.selectedValue).trim() !== '') {
                    this.setSelectedTitle(this.selectedValue);
                }
                this.isHydrating = false;
            });

            if (this.fieldName) {
                this.lastError = '';

                const handleValidation = (event) => {
                    if (event.detail && event.detail.fieldName === this.fieldName) {
                        this.lastError = event.detail.error || '';
                        this.errorCheckTrigger++;
                    }
                };
                document.addEventListener('dropdown-validation', handleValidation);

                const errorCheckInterval = setInterval(() => {
                    try {
                        let currentError = '';
                        const stack = this.$el?._x_dataStack || [];
                        for (const data of stack) {
                            if (data && typeof data.showErr === 'function') {
                                currentError = data.showErr(this.fieldName) || '';
                                break;
                            }
                        }
                        if (!currentError) {
                            currentError = this.getParentErrors()[this.fieldName] || '';
                        }
                        if (currentError !== this.lastError) {
                            this.lastError = currentError;
                            this.errorCheckTrigger++;
                        }
                    } catch (_) {}
                }, 200);

                this.$el.addEventListener('alpine:destroyed', () => {
                    document.removeEventListener('dropdown-validation', handleValidation);
                    clearInterval(errorCheckInterval);
                });
            }

            const handleResize = () => {
                if (!this.isOpen) return;
                this.$nextTick(() => this.positionMenu());
            };
            window.addEventListener('resize', handleResize);

            const handleScroll = () => {
                if (this.isOpen) this.positionMenu();
            };
            window.addEventListener('scroll', handleScroll, true);

            const handleCloseAll = (event) => {
                if (event.detail && event.detail.except !== this.componentId && this.isOpen) {
                    this.closeDropdown();
                }
            };
            document.addEventListener('closeAllDropdowns', handleCloseAll);

            const handleClickOutside = (event) => {
                if (!this.isOpen) return;
                const clicked = event.target;
                const root = this.$el;
                if (root && !root.contains(clicked)) {
                    const other = clicked.closest('[x-data*="reusableDropdown"]');
                    if (!other || other !== root) this.closeDropdown();
                }
            };
            setTimeout(() => document.addEventListener('click', handleClickOutside, false), 100);

            // Close when focusing another field (e.g. Passport) so a floating menu
            // cannot steal the click and change Dual Nationality / other selects.
            const handleFocusIn = (event) => {
                if (!this.isOpen) return;
                const target = event.target;
                if (this.$el && this.$el.contains(target)) return;
                const menu = document.getElementById('dropdownMenu-' + this.componentId);
                if (menu && target && menu.contains(target)) return;
                this.closeDropdown();
            };
            document.addEventListener('focusin', handleFocusIn, false);

            this.$el.addEventListener('alpine:destroyed', () => {
                window.removeEventListener('resize', handleResize);
                window.removeEventListener('scroll', handleScroll, true);
                document.removeEventListener('closeAllDropdowns', handleCloseAll);
                document.removeEventListener('click', handleClickOutside, false);
                document.removeEventListener('focusin', handleFocusIn, false);
            });
        },

        setSelectedTitle(value) {
            if (value === undefined || value === null || value === '') {
                this.selectedTitle = '';
                return;
            }
            const option = this.findOptionByValue(value);
            this.selectedTitle = option ? option[this.displayField] : '';
        },

        /**
         * Clear Alpine + hidden input when Livewire resets filter props (e.g. resetFilters).
         * @param {{ silent?: boolean }} [opts] silent=true skips input events (UI sync from server only).
         */
        clearWireSelection(opts = {}) {
            const silent = !!(opts && opts.silent);
            const h = this.$refs?.hiddenInput;
            if (h && String(h.value).trim() !== '') {
                h.value = '';
                // Never dispatch input while syncing FROM Livewire — that retriggers wire:model.live
                // and remorphs the page (wipes deferred text inputs / flickers domicile).
                if (!silent) {
                    h.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            this.selectedValue = null;
            this.selectedTitle = '';
            this.searchQuery = '';
            this.filterOptions();
        },

        /** Keep button label in sync with Livewire (edit forms): $wire can hydrate after Alpine init. */
        syncSelectedFromLivewire() {
            if (!this.wireModel || this.deferred) {
                return;
            }
            try {
                let v = this.getCurrentWireValue();
                const empty = v === undefined || v === null || String(v).trim() === '';
                if (empty) {
                    // Reactive filters must clear when Livewire is empty (tab switch / resetFilters).
                    if (
                        !this.reactive
                        && this.selectedValue !== undefined
                        && this.selectedValue !== null
                        && String(this.selectedValue).trim() !== ''
                    ) {
                        this.setSelectedTitle(this.selectedValue);
                        const keepHidden = this.$refs?.hiddenInput;
                        if (keepHidden && String(keepHidden.value).trim() === '') {
                            keepHidden.value = this.selectedValue;
                        }
                        return;
                    }
                    // Silent: mirror server empty state without firing another Livewire commit.
                    this.clearWireSelection({ silent: true });
                    return;
                }
                if (String(v) !== String(this.selectedValue ?? '')) {
                    this.selectedValue = v;
                }
                const h = this.$refs?.hiddenInput;
                if (h && String(h.value) !== String(v)) {
                    h.value = v;
                    // Silent sync — do not dispatch input (would loop wire:model.live).
                }
                this.setSelectedTitle(v);
            } catch (_) {}
        },

        toggleDropdown() {
            if (this.showLoader) {
                this.isHydrating = false;
            }
            if (this.showLoader) return;
            if (this.isViewOnly || this.isDisabled || this.$el.closest('.view-only-mode') !== null) {
                this.isViewOnly = true;
                return;
            }

            if (!this.isOpen) {
                // Parent cascade remounts can leave Alpine briefly stale; re-read options before open.
                this.refreshFromDom();

                window.dispatchEvent(
                    new CustomEvent('reusable-dropdown-opened', {
                        detail: { id: this.componentId, type: 'single' },
                    })
                );

                document.dispatchEvent(new CustomEvent('closeAllDropdowns', { detail: { except: this.componentId } }));

                if (typeof window.dropdownZIndexCounter === 'undefined') window.dropdownZIndexCounter = 1050;
                this.dropdownZIndex = window.dropdownZIndexCounter++;

                this.isOpen = true;
                this.$nextTick(() => {
                    this.refreshFromDom();
                    requestAnimationFrame(() => {
                        this.positionMenu();
                        const list = document.querySelector(`#dropdownMenu-${this.componentId} ul`);
                        if (list) list.style.maxHeight = '240px';
                        const searchInput = document.getElementById('searchInput-' + this.componentId);
                        if (searchInput) searchInput.focus();
                    });
                });
                setTimeout(() => {
                    if (this.isOpen) this.refreshFromDom();
                }, 120);
                setTimeout(() => {
                    if (this.isOpen) this.refreshFromDom();
                }, 320);
            } else {
                this.closeDropdown();
            }
        },

        shouldUseFloatingMenu() {
            if (this.$el.closest('.nvqf-table-loading-shell, .schedule-form-table-wrap, .data-table-wrapper, table, .hrms-list-box-header, .hrms-list-filter-toolbar, .box-header, .hrms-dashboard-filter-panel')) {
                return true;
            }

            let currentElement = this.$el.parentElement;
            let depth = 0;
            while (currentElement && currentElement !== document.body && depth < 15) {
                const computedStyle = window.getComputedStyle(currentElement);
                const overflowValues = [computedStyle.overflow, computedStyle.overflowX, computedStyle.overflowY];
                if (overflowValues.some((value) => ['hidden', 'auto', 'scroll', 'clip'].includes(value))) {
                    return true;
                }
                currentElement = currentElement.parentElement;
                depth++;
            }

            return false;
        },

        positionMenu() {
            const button = this.$el.querySelector('button');
            const dropdown = document.getElementById('dropdownMenu-' + this.componentId);
            if (!button || !dropdown) {
                return;
            }

            const originalDisplay = dropdown.style.display;
            const originalVisibility = dropdown.style.visibility;
            dropdown.style.visibility = 'hidden';
            dropdown.style.display = 'block';

            const buttonRect = button.getBoundingClientRect();
            const dropdownRect = dropdown.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const dropdownHeight = dropdownRect.height || 280;
            const spaceBelow = viewportHeight - buttonRect.bottom;
            const spaceAbove = buttonRect.top;

            dropdown.style.display = originalDisplay;
            dropdown.style.visibility = originalVisibility;

            this.showAbove = spaceBelow < dropdownHeight + 20 && spaceAbove > spaceBelow && spaceAbove > dropdownHeight;
            this.floatingMenu = this.shouldUseFloatingMenu();

            if (this.floatingMenu) {
                this.menuWidth = Math.max(buttonRect.width, 220);
                this.menuLeft = buttonRect.left;
                this.menuTop = this.showAbove
                    ? Math.max(8, buttonRect.top - dropdownHeight - 8)
                    : buttonRect.bottom + 8;

                return;
            }

            this.menuTop = 0;
            this.menuLeft = 0;
            this.menuWidth = 0;
            this.relaxOverflowAncestors();
        },

        relaxOverflowAncestors() {
            let currentElement = this.$el.parentElement;
            let depth = 0;
            const modifiedElements = [];
            while (currentElement && currentElement !== document.body && depth < 12) {
                const computedStyle = window.getComputedStyle(currentElement);
                if (
                    computedStyle.overflow === 'hidden'
                    || computedStyle.overflowY === 'hidden'
                    || computedStyle.overflowX === 'hidden'
                ) {
                    if (!currentElement.dataset.dropdownOverflowFixed) {
                        currentElement.dataset.dropdownOverflowFixed = 'true';
                        currentElement.dataset.originalOverflow = currentElement.style.overflow || '';
                        currentElement.dataset.originalOverflowY = currentElement.style.overflowY || '';
                        currentElement.style.overflow = 'visible';
                        currentElement.style.overflowY = 'visible';
                        modifiedElements.push(currentElement);
                    }
                }
                currentElement = currentElement.parentElement;
                depth++;
            }

            if (modifiedElements.length > 0) {
                this.$el.dataset.modifiedOverflowElements = JSON.stringify(
                    modifiedElements.map((el) => el.id || el.className),
                );
            }
        },

        /** @deprecated Use positionMenu() */
        checkPosition() {
            this.positionMenu();
        },

        closeDropdown() {
            this.isOpen = false;
            this.searchQuery = '';
            this.filterOptions();
            this.showAbove = false;
            this.floatingMenu = false;
            this.menuTop = 0;
            this.menuLeft = 0;
            this.menuWidth = 0;

            setTimeout(() => {
                let currentElement = this.$el.parentElement;
                while (currentElement && currentElement !== document.body) {
                    if (currentElement.dataset.dropdownOverflowFixed) {
                        const originalOverflow = currentElement.dataset.originalOverflow || '';
                        const originalOverflowY = currentElement.dataset.originalOverflowY || '';
                        if (originalOverflow !== 'visible' || originalOverflowY !== 'visible') {
                            currentElement.style.overflow = originalOverflow;
                            currentElement.style.overflowY = originalOverflowY;
                        }
                        delete currentElement.dataset.dropdownOverflowFixed;
                        delete currentElement.dataset.originalOverflow;
                        delete currentElement.dataset.originalOverflowY;
                    }
                    currentElement = currentElement.parentElement;
                }
            }, 300);
        },

        optionIsDisabled(option) {
            if (!option || typeof option !== 'object') {
                return false;
            }
            const flag = option[this.disabledField];
            return flag === true || flag === 1 || flag === '1' || flag === 'true';
        },

        optionBadge(option) {
            if (!option || typeof option !== 'object') {
                return '';
            }
            const badge = option[this.badgeField];
            return badge ? String(badge) : '';
        },

        filterOptions() {
            if (!Array.isArray(this.options)) this.options = [];
            if (!Array.isArray(this.optgroups)) this.optgroups = [];

            const query = this.searchQuery.toLowerCase().trim();
            if (!query) {
                this.filteredOptions = [...this.options];
                this.filteredOptgroups = [...this.optgroups];
                return;
            }

            const matchesOption = (option) => {
                if (!option || typeof option !== 'object') return false;
                const displayText = String(option[this.displayField] || '').toLowerCase();
                const subText = this.subDisplayField && option[this.subDisplayField]
                    ? String(option[this.subDisplayField]).toLowerCase()
                    : '';
                const badgeText = this.optionBadge(option).toLowerCase();
                return displayText.includes(query) || subText.includes(query) || badgeText.includes(query);
            };

            this.filteredOptions = this.options.filter(matchesOption);
            this.filteredOptgroups = this.optgroups
                .map((group) => ({
                    label: group.label,
                    options: Array.isArray(group.options) ? group.options.filter(matchesOption) : [],
                }));
        },

        hasFilteredResults() {
            return this.filteredOptions.length > 0 || this.filteredOptgroups.length > 0;
        },

        async selectOption(option) {
            if (this._selectLock) {
                return;
            }
            if (this.optionIsDisabled(option)) {
                return;
            }

            if (this.isViewOnly || this.isDisabled || this.$el.closest('.view-only-mode') !== null) {
                this.isViewOnly = true;
                this.closeDropdown();
                return;
            }

            this._selectLock = true;
            this.selectedValue = option[this.valueField];
            this.selectedTitle = option[this.displayField];

            // Notify cascade loaders immediately (before Livewire round-trip / delay).
            if (this.reactive) {
                try {
                    this.$el?.dispatchEvent?.(new CustomEvent('hrms-cascade-select', {
                        bubbles: true,
                        detail: { wireModel: this.wireModel || '' },
                    }));
                } catch (_) {}
            }

            // Close immediately — do not leave the menu open while Livewire loads dependents
            // (e.g. Wings Office type → Head / Regional–Sub picker).
            this.closeDropdown();

            const hiddenInput = this.$refs.hiddenInput;
            if (hiddenInput) {
                hiddenInput.value = this.selectedValue == null ? '' : String(this.selectedValue);
            }

            if (this.alpineModel) {
                writeAlpineModel(this, this.alpineModel, this.selectedValue);
            }

            const wire = safeLivewireComponent(this);
            // Inside wire:ignore, wire:model.live cannot remorph Alpine — must await $wire.set.
            // Outside wire:ignore, dispatch input so wire:model.live owns the request and
            // wire:loading wire:target lights up immediately ( $wire.set often does not ).
            // Only full wire:ignore (not wire:ignore.self on accordion shells).
            const insideWireIgnore = !! this.$el?.closest?.('[wire\\:ignore]');

            // Do not set _cascadeLoading here — that flashes "Loading..." inside the trigger.
            try {
                if (this.wireModel && wire && this.reactive) {
                    try {
                        if (insideWireIgnore && typeof wire.set === 'function') {
                            await wire.set(this.wireModel, this.selectedValue);
                        } else if (hiddenInput) {
                            hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                        } else if (typeof wire.set === 'function') {
                            await wire.set(this.wireModel, this.selectedValue);
                        }
                    } catch (_) {
                        if (hiddenInput) {
                            hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }
                } else if (hiddenInput) {
                    hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                    if (!this.reactive) {
                        // Deferred / non-live: also fire change so wire:model.defer / blur picks up.
                        hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                // Do not wire.set here for deferred selects — that remorphs the page and wipes
                // in-progress text inputs (passport, place of birth, etc.).
                if (this.wireModel && wire && this.deferred) {
                    try {
                        if (typeof wire.set === 'function') {
                            wire.set(this.wireModel, this.selectedValue);
                        }
                        if (typeof wire.$commit === 'function') {
                            wire.$commit();
                        }
                    } catch (_) {}
                }

                if (this.onSelect) {
                    this.onSelect(this.selectedValue);
                }

                if (this.deferred && this.fieldName) {
                    try {
                        const stack = this.$el?._x_dataStack || [];
                        for (const data of stack) {
                            if (data && data.errors && Object.prototype.hasOwnProperty.call(data.errors, this.fieldName)) {
                                data.errors[this.fieldName] = '';
                                break;
                            }
                        }
                    } catch (_) {}

                    this.$nextTick(() => {
                        document.dispatchEvent(new CustomEvent('dropdown-validation', {
                            detail: { fieldName: this.fieldName, error: '' },
                        }));
                    });

                    this.runValidation();
                }
            } finally {
                this._selectLock = false;
            }
        },

        getParentErrors() {
            try {
                const stack = this.$el?._x_dataStack || [];
                for (const data of stack) {
                    if (data && data.errors && typeof data.errors === 'object') {
                        return data.errors;
                    }
                }
            } catch (_) {}
            return {};
        },

        runValidation() {
            if (!this.deferred || !this.fieldName) return;

            const formData = (() => {
                try {
                    const stack = this.$el?._x_dataStack || [];
                    for (const data of stack) {
                        if (data && data.errors && typeof data.errors === 'object') {
                            return data;
                        }
                    }
                } catch (_) {}
                return null;
            })();

            if (!formData) return;

            if (!this.required) {
                try {
                    formData.errors[this.fieldName] = '';
                    document.dispatchEvent(new CustomEvent('dropdown-validation', {
                        detail: { fieldName: this.fieldName, error: '' },
                    }));
                } catch (_) {}
                return;
            }

            let validationFn = null;
            if (this.validationFunction && formData[this.validationFunction]) {
                validationFn = formData[this.validationFunction];
            } else if (this.validationType) {
                const inferred = 'validate' + this.validationType.charAt(0).toUpperCase() + this.validationType.slice(1);
                if (formData[inferred]) validationFn = formData[inferred];
            }

            if (validationFn && typeof validationFn === 'function') {
                const valueToValidate = String(this.selectedValue || '').trim();
                const error = validationFn(valueToValidate);
                const errorMessage = error || '';
                formData.errors[this.fieldName] = errorMessage;

                requestAnimationFrame(() => {
                    document.dispatchEvent(new CustomEvent('dropdown-validation', {
                        detail: { fieldName: this.fieldName, error: errorMessage },
                    }));
                });
            }
        },
    };
};

