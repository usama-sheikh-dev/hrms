/**
 * Reusable multi-select dropdown for Alpine.js.
 * Exposed globally so x-data="reusableMultiselect({...})" works after Livewire DOM swaps.
 * Blade: resources/views/components/reusable-multiselect-dropdown.blade.php
 *
 * Cascading Livewire filters must keep options in sync via data-dropdown-options
 * (same pattern as reusableDropdown) — Alpine does not re-init x-data on morph.
 */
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

        syncSelectedFromLivewire() {
            if (!this.wireModel || !this.$wire) {
                return;
            }

            try {
                const wirePath = this.wireModel.split('.');
                let wireValue = wirePath.reduce((obj, key) => {
                    if (obj === undefined || obj === null) return undefined;
                    return obj[key];
                }, this.$wire);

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
            if (!this.wireModel || !this.$wire) {
                return;
            }

            const valuesToSend = this.selectedValues.map((v) => {
                const num = Number(v);
                return isNaN(num) ? v : num;
            });
            this.$wire.set(this.wireModel, valuesToSend);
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

                const handleFiltersReset = () => {
                    this.$nextTick(() => this.syncSelectedFromLivewire());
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
                            if (this.$wire) {
                                const wirePath = this.wireModel.split('.');
                                let wireValue = wirePath.reduce((obj, key) => {
                                    if (obj === undefined || obj === null) return undefined;
                                    return obj[key];
                                }, this.$wire);

                                if (Array.isArray(wireValue)) {
                                    const newValues = wireValue.map((v) => String(v));
                                    if (
                                        JSON.stringify([...newValues].sort()) !==
                                        JSON.stringify([...this.selectedValues].sort())
                                    ) {
                                        this.selectedValues = newValues;
                                        this.pruneSelectedToAvailable();
                                    }
                                }
                            }
                        },
                        () => {}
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

        toggleOption(option) {
            const value = String(option[this.valueField]);
            const index = this.selectedValues.indexOf(value);

            if (index > -1) {
                this.selectedValues = this.selectedValues.filter((v) => v !== value);
            } else {
                this.selectedValues = [...this.selectedValues, value];
            }

            this.pushSelectedToWire();
        },

        isSelected(value) {
            return this.selectedValues.includes(String(value));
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
            const index = this.selectedValues.indexOf(String(value));
            if (index > -1) {
                this.selectedValues.splice(index, 1);
                this.pushSelectedToWire();
            }
        },
    };
}

window.reusableMultiselect = reusableMultiselect;
