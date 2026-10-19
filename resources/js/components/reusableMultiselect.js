/**
 * Reusable multi-select dropdown for Alpine.js.
 * Exposed globally so x-data="reusableMultiselect({...})" works after Livewire DOM swaps.
 * Blade: resources/views/components/reusable-multiselect-dropdown.blade.php
 *
 * Cascading Livewire filters must keep options in sync via data-dropdown-options
 * (same pattern as reusableDropdown) — Alpine does not re-init x-data on morph.
 */
function resolveWireFromElement(el) {
    if (!el || typeof window.Livewire === 'undefined' || !window.Livewire.find) {
        return null;
    }

    const root = el.closest?.('[wire\\:id]');
    if (!root) {
        return null;
    }

    const id = root.getAttribute('wire:id');
    if (!id) {
        return null;
    }

    try {
        return window.Livewire.find(id);
    } catch (_) {
        return null;
    }
}

/** Alpine $wire throws when the node is detached / outside Livewire — never read it bare. */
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

function reusableMultiselect(config) {
    return {
        componentId: config.componentId || 'multiselect-' + Math.random().toString(36).substr(2, 9),
        isOpen: false,
        searchQuery: '',
        selectedValues: Array.isArray(config.selectedValues) ? config.selectedValues : [],
        options: Array.isArray(config.options) ? config.options : [],
        optgroups: Array.isArray(config.optgroups) ? config.optgroups : [],
        filteredOptions: Array.isArray(config.options) ? [...config.options] : [],
        filteredOptgroups: Array.isArray(config.optgroups) ? [...config.optgroups] : [],
        valueField: config.valueField || 'id',
        displayField: config.displayField || 'name',
        wireModel: config.wireModel || '',
        placeholder: config.placeholder || 'Select Options',
        defer: config.defer !== undefined ? config.defer : true,
        hasError: false,

        normalizeOptions(list) {
            if (!Array.isArray(list)) {
                return [];
            }

            return list
                .filter((option) => option && typeof option === 'object')
                .map((option) => ({
                    ...option,
                    [this.valueField]:
                        option[this.valueField] !== undefined && option[this.valueField] !== null
                            ? String(option[this.valueField])
                            : '',
                    [this.displayField]: String(option[this.displayField] ?? '').trim(),
                }))
                .filter((option) => option[this.valueField] !== '' && option[this.displayField] !== '');
        },

        applyOptions(list, groups) {
            this.options = this.normalizeOptions(list);
            this.optgroups = Array.isArray(groups)
                ? groups
                      .map((group) => ({
                          label: group?.label ?? '',
                          options: this.normalizeOptions(group?.options ?? []),
                      }))
                      .filter((group) => (group.options || []).length > 0)
                : [];
            this.pruneSelectedToAvailable();
            this.filterOptions();
        },

        mergeOptionsFromDataset() {
            try {
                let nextOptions = null;
                let nextGroups = null;

                const raw = this.$el?.dataset?.dropdownOptions;
                if (raw && typeof raw === 'string') {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        nextOptions = parsed;
                    }
                }

                const rawGroups = this.$el?.dataset?.dropdownOptgroups;
                if (rawGroups && typeof rawGroups === 'string') {
                    const parsedGroups = JSON.parse(rawGroups);
                    if (Array.isArray(parsedGroups)) {
                        nextGroups = parsedGroups;
                    }
                }

                if (nextOptions !== null || nextGroups !== null) {
                    this.applyOptions(
                        nextOptions !== null ? nextOptions : this.options,
                        nextGroups !== null ? nextGroups : this.optgroups,
                    );
                }
            } catch (_) {}
        },

        availableValueSet() {
            const ids = new Set(
                this.options.map((opt) => String(opt[this.valueField])),
            );

            for (const group of this.optgroups) {
                for (const opt of group.options || []) {
                    ids.add(String(opt[this.valueField]));
                }
            }

            return ids;
        },

        pruneSelectedToAvailable(pushToWire = false) {
            const available = this.availableValueSet();
            if (available.size === 0) {
                // Options mid-morph / empty catalog — keep selection until options arrive.
                return;
            }

            const next = this.selectedValues.filter((v) => available.has(String(v)));
            if (
                next.length !== this.selectedValues.length ||
                next.some((v, i) => String(v) !== String(this.selectedValues[i]))
            ) {
                this.selectedValues = next;
                if (pushToWire) {
                    this.pushSelectedToWire();
                }
            }
        },

        readWireValue(wire) {
            if (!wire || !this.wireModel) {
                return undefined;
            }

            try {
                if (typeof wire.get === 'function') {
                    return wire.get(this.wireModel);
                }

                return this.wireModel.split('.').reduce((obj, key) => {
                    if (obj === undefined || obj === null) return undefined;
                    return obj[key];
                }, wire);
            } catch (_) {
                return undefined;
            }
        },

        syncSelectedFromLivewire() {
            if (!this.wireModel) {
                return;
            }

            const wire = safeLivewireComponent(this);
            if (!wire) {
                return;
            }

            try {
                const wireValue = this.readWireValue(wire);

                if (Array.isArray(wireValue)) {
                    this.selectedValues = wireValue.map((v) => String(v));
                } else if (wireValue !== undefined && wireValue !== null && wireValue !== '') {
                    this.selectedValues = [String(wireValue)];
                } else {
                    this.selectedValues = [];
                }

                this.pruneSelectedToAvailable();
            } catch (e) {
                console.warn('Error syncing multiselect value:', e);
            }
        },

        refreshFromDom() {
            this.mergeOptionsFromDataset();
            this.syncSelectedFromLivewire();
        },

        pushSelectedToWire() {
            if (!this.wireModel) {
                return;
            }

            const wire = safeLivewireComponent(this);
            if (!wire || typeof wire.set !== 'function') {
                return;
            }

            const valuesToSend = this.selectedValues.map((v) => {
                const num = Number(v);
                return isNaN(num) ? v : num;
            });

            try {
                wire.set(this.wireModel, valuesToSend);
            } catch (_) {}
        },

        init() {
            this.applyOptions(this.options, this.optgroups);
            this.mergeOptionsFromDataset();

            if (this.wireModel) {
                this.$nextTick(() => {
                    this.syncSelectedFromLivewire();
                });

                const updateOptions = () => {
                    this.$nextTick(() => {
                        this.refreshFromDom();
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
                            this.refreshFromDom();
                        }
                    });
                }

                // Attribute-only updates (wire:ignore.self) may not always bubble as morph.updated
                // on this node — observe data-dropdown-options directly.
                let optionsObserver = null;
                if (typeof MutationObserver !== 'undefined' && this.$el) {
                    optionsObserver = new MutationObserver(() => updateOptions());
                    optionsObserver.observe(this.$el, {
                        attributes: true,
                        attributeFilter: ['data-dropdown-options', 'data-dropdown-optgroups'],
                    });
                }

                const handleFiltersReset = (e) => {
                    const immediate = !!(e && (e.immediate || (e.detail && e.detail.immediate)));
                    this.$nextTick(() => {
                        if (immediate && typeof this.clearWireSelection === 'function') {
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
                    if (typeof removeMorphHook === 'function') {
                        removeMorphHook();
                    }
                    if (optionsObserver) {
                        optionsObserver.disconnect();
                    }
                });

                if (!this.defer) {
                    this.$watch(
                        () => {
                            const wire = safeLivewireComponent(this);
                            if (!wire) {
                                return null;
                            }

                            const wireValue = this.readWireValue(wire);
                            if (!Array.isArray(wireValue)) {
                                return null;
                            }

                            return wireValue.map((v) => String(v)).sort().join('|');
                        },
                        (signature) => {
                            if (signature === null) {
                                return;
                            }

                            const wire = safeLivewireComponent(this);
                            const wireValue = this.readWireValue(wire);
                            if (!Array.isArray(wireValue)) {
                                return;
                            }

                            const newValues = wireValue.map((v) => String(v));
                            if (
                                JSON.stringify([...newValues].sort()) !==
                                JSON.stringify([...this.selectedValues].sort())
                            ) {
                                this.selectedValues = newValues;
                                this.pruneSelectedToAvailable();
                            }
                        }
                    );
                }
            }

            const handleOtherOpened = (event) => {
                if (!this.isOpen) return;
                const openedId = event?.detail?.id;
                if (openedId && openedId !== this.componentId) {
                    this.closeDropdown();
                }
            };
            window.addEventListener('reusable-dropdown-opened', handleOtherOpened);
        },

        toggleDropdown() {
            const nextOpen = !this.isOpen;
            if (nextOpen) {
                // Always refresh options when opening — catches cascade updates that
                // morph.updated may have missed on a sibling-only remorph.
                this.refreshFromDom();
                window.dispatchEvent(
                    new CustomEvent('reusable-dropdown-opened', {
                        detail: { id: this.componentId, type: 'multi' },
                    })
                );
            }

            this.isOpen = nextOpen;
            if (this.isOpen) {
                this.$nextTick(() => {
                    const searchInput = document.getElementById('searchInput-' + this.componentId);
                    if (searchInput) {
                        searchInput.focus();
                    }
                });
            }
        },

        closeDropdown() {
            this.isOpen = false;
            this.searchQuery = '';
            this.filterOptions();
        },

        filterOptions() {
            const query = this.searchQuery.toLowerCase().trim();

            if (!query) {
                this.filteredOptions = [...this.options];
                this.filteredOptgroups = [...this.optgroups];
                return;
            }

            this.filteredOptions = this.options.filter((option) => {
                if (!option || typeof option !== 'object') return false;
                const displayText = String(option[this.displayField] || '').toLowerCase();
                return displayText.includes(query);
            });

            this.filteredOptgroups = this.optgroups.map((group) => ({
                label: group.label,
                options: (group.options || []).filter((option) => {
                    if (!option || typeof option !== 'object') return false;
                    const displayText = String(option[this.displayField] || '').toLowerCase();
                    return displayText.includes(query);
                }),
            }));
        },

        notifyCascadeSelect() {
            // Same signal as reusableDropdown — cascade loaders listen for this (detail.wireModel = source).
            try {
                this.$el?.dispatchEvent?.(new CustomEvent('hrms-cascade-select', {
                    bubbles: true,
                    detail: { wireModel: this.wireModel || '' },
                }));
            } catch (_) {}
        },

        toggleOption(option) {
            const value = String(option[this.valueField]);

            if (this.isSelected(value)) {
                this.selectedValues = this.selectedValues
                    .map((v) => String(v))
                    .filter((v) => v !== value);
            } else {
                this.selectedValues = [
                    ...this.selectedValues.map((v) => String(v)),
                    value,
                ];
            }

            this.notifyCascadeSelect();
            this.pushSelectedToWire();
        },

        isSelected(value) {
            const needle = String(value);
            return this.selectedValues.some((v) => String(v) === needle);
        },

        getSelectedText() {
            return '';
        },

        getOptionName(value) {
            const option = this.options.find((opt) => String(opt[this.valueField]) === String(value));
            if (option) {
                return option[this.displayField];
            }

            for (const group of this.optgroups) {
                const opt = (group.options || []).find(
                    (o) => String(o[this.valueField]) === String(value),
                );
                if (opt) {
                    return opt[this.displayField];
                }
            }

            return value;
        },

        removeOption(value) {
            const needle = String(value);
            const next = this.selectedValues
                .map((v) => String(v))
                .filter((v) => v !== needle);

            if (next.length !== this.selectedValues.length) {
                this.selectedValues = next;
                this.notifyCascadeSelect();
                this.pushSelectedToWire();
            }
        },
    };
}

window.reusableMultiselect = reusableMultiselect;
window.resolveWireFromElement = window.resolveWireFromElement || resolveWireFromElement;
