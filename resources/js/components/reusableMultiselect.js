/**
 * Reusable multi-select dropdown for Alpine.js.
 * Exposed globally so x-data="reusableMultiselect({...})" works after Livewire DOM swaps.
 * Blade: resources/views/components/reusable-multiselect-dropdown.blade.php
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

        init() {
            this.filteredOptions = Array.isArray(this.options) ? [...this.options] : [];
            this.filteredOptgroups = Array.isArray(this.optgroups) ? [...this.optgroups] : [];

            if (this.wireModel) {
                this.$nextTick(() => {
                    try {
                        if (this.$wire) {
                            const wirePath = this.wireModel.split('.');
                            let wireValue = wirePath.reduce((obj, key) => {
                                if (obj === undefined || obj === null) return undefined;
                                return obj[key];
                            }, this.$wire);

                            if (Array.isArray(wireValue)) {
                                this.selectedValues = wireValue.map((v) => String(v));
                            } else if (wireValue !== undefined && wireValue !== null && wireValue !== '') {
                                this.selectedValues = [String(wireValue)];
                            }
                        }
                    } catch (e) {
                        console.warn('Error getting initial multiselect value:', e);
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

            this.filteredOptgroups = this.optgroups
                .map((group) => ({
                    label: group.label,
                    options: group.options.filter((option) => {
                        if (!option || typeof option !== 'object') return false;
                        const displayText = String(option[this.displayField] || '').toLowerCase();
                        return displayText.includes(query);
                    }),
                }))
                .filter((group) => group.options.length > 0);
        },

        toggleOption(option) {
            const value = String(option[this.valueField]);
            const index = this.selectedValues.indexOf(value);

            if (index > -1) {
                this.selectedValues = this.selectedValues.filter((v) => v !== value);
            } else {
                this.selectedValues = [...this.selectedValues, value];
            }

            if (this.wireModel && this.$wire && !this.defer) {
                const valuesToSend = this.selectedValues.map((v) => {
                    const num = Number(v);
                    return isNaN(num) ? v : num;
                });
                this.$wire.set(this.wireModel, valuesToSend);
            }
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
                const opt = group.options.find((o) => String(o[this.valueField]) === String(value));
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

                if (this.wireModel && this.$wire && !this.defer) {
                    const valuesToSend = this.selectedValues.map((v) => {
                        const num = Number(v);
                        return isNaN(num) ? v : num;
                    });
                    this.$wire.set(this.wireModel, valuesToSend);
                }
            }
        },
    };
}

window.reusableMultiselect = reusableMultiselect;
