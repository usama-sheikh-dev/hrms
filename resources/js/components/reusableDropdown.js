/**
 * Reusable single-select dropdown for Alpine.js.
 * Exposed globally so x-data="reusableDropdown({...})" works after Livewire DOM swaps.
 * Blade: resources/views/components/reusable-dropdown.blade.php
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

function reusableDropdown(config) {
    return {
        componentId: config.componentId || (function () {
            window.__reusableDropdownUid = (window.__reusableDropdownUid || 0) + 1;
            return 'dropdown-' + window.__reusableDropdownUid.toString(36) + '-' + Date.now().toString(36);
        })(),
        domId: (function () {
            window.__reusableDropdownDomUid = (window.__reusableDropdownDomUid || 0) + 1;
            return 'dropdownDom-' + window.__reusableDropdownDomUid.toString(36) + '-' + Date.now().toString(36);
        })(),
        isOpen: false,
        searchQuery: '',
        selectedValue: config.selectedValue || null,
        selectedTitle: '',
        options: Array.isArray(config.options) ? config.options : [],
        filteredOptions: Array.isArray(config.options) ? [...config.options] : [],
        valueField: config.valueField || 'id',
        displayField: config.displayField || 'name',
        subDisplayField: config.subDisplayField || null,
        wireModel: config.wireModel || '',
        alpineModel: config.alpineModel || null,
        onSelect: typeof config.onSelect === 'function' ? config.onSelect : null,
        hasError: false,
        showAbove: false,
        dropdownZIndex: 1050,
        initialDisabled: config.initialDisabled || false,

        get isDisabled() {
            return this.initialDisabled || !Array.isArray(this.options) || this.options.length === 0;
        },

        init() {
            this.isViewOnly = this.$el.closest('.view-only-mode') !== null;

            if (typeof window.dropdownZIndexCounter === 'undefined') {
                window.dropdownZIndexCounter = 1050;
            }
            this.dropdownZIndex = window.dropdownZIndexCounter++;

            this.filteredOptions = Array.isArray(this.options) ? [...this.options] : [];

            // Alpine-only mode: sync selectedValue/title from hidden input (x-model) value, or from initial selectedValue when using onSelect
            if (!this.wireModel && this.$refs && this.$refs.hiddenInput) {
                if (this.selectedValue !== undefined && this.selectedValue !== null && String(this.selectedValue) !== '') {
                    this.setSelectedTitle(this.selectedValue);
                }
                const syncFromHiddenInput = () => {
                    const v = this.$refs.hiddenInput.value;
                    if (v !== undefined && v !== null && String(v) !== '') {
                        this.selectedValue = v;
                        this.setSelectedTitle(v);
                    } else if (!this.alpineModel) {
                        this.selectedValue = null;
                        this.selectedTitle = '';
                    }
                };
                this.$nextTick(() => {
                    syncFromHiddenInput();
                    // When model is updated programmatically (e.g. CNIC lookup auto-fill), sync display
                    this.$refs.hiddenInput.addEventListener('input', syncFromHiddenInput);
                    this.$refs.hiddenInput.addEventListener('change', syncFromHiddenInput);
                });
            } else if (this.onSelect && this.selectedValue !== undefined && this.selectedValue !== null && this.selectedValue !== '') {
                this.setSelectedTitle(this.selectedValue);
            }

            this.$watch('options', (newOptions) => {
                this.filteredOptions = Array.isArray(newOptions) ? [...newOptions] : [];
                if (this.searchQuery) {
                    this.filterOptions();
                }
                if (this.selectedValue) {
                    this.setSelectedTitle(this.selectedValue);
                }
            });

            // Watch Livewire value to sync with Alpine ($wire missing inside some Alpine.data() roots)
            const wire = this.$wire || resolveWireFromElement(this.$el);
            if (this.wireModel && wire) {
                const syncDisplayFromWireOrHidden = () => {
                    let v = null;
                    if (this.$refs.hiddenInput) {
                        const hv = this.$refs.hiddenInput.value;
                        if (hv !== undefined && hv !== null && String(hv).trim() !== '') {
                            v = hv;
                        }
                    }
                    if (v === null || v === '') {
                        try {
                            const w = wire.get(this.wireModel);
                            if (w !== undefined && w !== null && String(w).trim() !== '') {
                                v = w;
                            }
                        } catch (_) {}
                    }
                    if (v !== undefined && v !== null && v !== '') {
                        this.selectedValue = v;
                        this.setSelectedTitle(v);
                    } else {
                        this.selectedValue = null;
                        this.selectedTitle = '';
                    }
                };

                this.$watch(() => {
                    try {
                        return wire.get(this.wireModel);
                    } catch (e) {
                        return undefined;
                    }
                }, (value) => {
                    if (value === undefined || value === null || String(value).trim() === '') {
                        this.selectedValue = null;
                        this.selectedTitle = '';
                        return;
                    }
                    if (String(value) !== String(this.selectedValue)) {
                        this.selectedValue = value;
                        this.setSelectedTitle(value);
                    }
                });

                this.$nextTick(() => {
                    syncDisplayFromWireOrHidden();
                    if (this.$refs.hiddenInput) {
                        this.$refs.hiddenInput.addEventListener('input', syncDisplayFromWireOrHidden);
                        this.$refs.hiddenInput.addEventListener('change', syncDisplayFromWireOrHidden);
                    }
                });
            }

            // Handle clicks outside
            const handleClickOutside = (event) => {
                if (!this.isOpen) return;
                if (!this.$el.contains(event.target)) {
                    this.closeDropdown();
                }
            };
            document.addEventListener('click', handleClickOutside);

            // Close when another dropdown (single or multi-select) is opened
            const handleOtherOpened = (event) => {
                if (!this.isOpen) return;
                const openedId = event?.detail?.id;
                if (openedId && openedId !== this.domId) {
                    this.closeDropdown();
                }
            };
            window.addEventListener('reusable-dropdown-opened', handleOtherOpened);

            const handleReposition = () => {
                if (this.isOpen) this.checkPosition();
            };
            window.addEventListener('scroll', handleReposition, true);
            window.addEventListener('resize', handleReposition);
        },

        setSelectedTitle(value) {
            if (value === undefined || value === null || value === '') {
                this.selectedTitle = '';
                return;
            }
            const option = this.options.find((opt) => String(opt[this.valueField]) === String(value));
            if (option) {
                this.selectedTitle = option[this.displayField];
            } else {
                this.selectedTitle = '';
            }
        },

        toggleDropdown() {
            if (this.isViewOnly || this.isDisabled) return;

            if (!this.isOpen) {
                window.dispatchEvent(
                    new CustomEvent('reusable-dropdown-opened', {
                        detail: { id: this.domId, type: 'single' },
                    })
                );
                this.isOpen = true;
                this.$nextTick(() => {
                    this.checkPosition();
                    const searchInput = document.getElementById('searchInput-' + this.domId);
                    if (searchInput) searchInput.focus();
                });
            } else {
                this.closeDropdown();
            }
        },

        checkPosition() {
            const button = this.$el.querySelector('button');
            const dropdown = document.getElementById('dropdownMenu-' + this.domId);
            if (!button || !dropdown) return;

            const buttonRect = button.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const spaceBelow = viewportHeight - buttonRect.bottom;
            const menuHeight = 280;
            this.showAbove = spaceBelow < menuHeight && buttonRect.top > spaceBelow;

            // Fixed positioning escapes overflow:hidden/auto on list headers and table wrappers.
            dropdown.style.position = 'fixed';
            dropdown.style.left = `${buttonRect.left}px`;
            dropdown.style.width = `${buttonRect.width}px`;
            dropdown.style.right = 'auto';
            dropdown.style.marginTop = '0';
            dropdown.style.marginBottom = '0';
            if (this.showAbove) {
                dropdown.style.top = 'auto';
                dropdown.style.bottom = `${viewportHeight - buttonRect.top + 4}px`;
            } else {
                dropdown.style.top = `${buttonRect.bottom + 4}px`;
                dropdown.style.bottom = 'auto';
            }
        },

        closeDropdown() {
            this.isOpen = false;
            this.searchQuery = '';
            this.filteredOptions = [...this.options];

            const dropdown = document.getElementById('dropdownMenu-' + this.domId);
            if (dropdown) {
                dropdown.style.position = '';
                dropdown.style.left = '';
                dropdown.style.top = '';
                dropdown.style.bottom = '';
                dropdown.style.width = '';
                dropdown.style.right = '';
            }
        },

        filterOptions() {
            if (!this.searchQuery.trim()) {
                this.filteredOptions = [...this.options];
                return;
            }
            const query = this.searchQuery.toLowerCase();
            this.filteredOptions = this.options.filter((option) => {
                const text = String(option[this.displayField] || '').toLowerCase();
                const subText = this.subDisplayField
                    ? String(option[this.subDisplayField] || '').toLowerCase()
                    : '';
                return text.includes(query) || subText.includes(query);
            });
        },

        selectOption(option) {
            if (this.isViewOnly || this.isDisabled) return;

            const value = option[this.valueField];
            this.selectedValue = value;
            this.selectedTitle = option[this.displayField];

            const wire = this.$wire || resolveWireFromElement(this.$el);
            if (this.wireModel && wire) {
                try {
                    wire.set(this.wireModel, value);
                } catch (_) {}
            }

            if (this.$refs.hiddenInput) {
                this.$refs.hiddenInput.value = value;
                this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (this.onSelect) this.onSelect(value);

            this.closeDropdown();
        },
    };
}

// Expose globally so x-data="reusableDropdown({...})" works after Livewire morphs the DOM
window.reusableDropdown = reusableDropdown;
