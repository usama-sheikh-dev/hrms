@once
    {{-- Always load on attendance pages (not only when Monthly filters mount). Livewire morph does not execute injected <script> tags. --}}
    <style>
        .hrms-month-picker-trigger {
            cursor: pointer;
            background-color: #fff;
        }
        .hrms-month-picker-panel button:disabled {
            cursor: not-allowed;
        }
        .hrms-month-picker-month {
            color: #1e293b;
        }
        .hrms-month-picker-month:hover:not(:disabled) {
            background: rgb(241 245 249);
        }
        .hrms-month-picker-month.is-selected {
            background: rgb(37 99 235);
            color: #fff;
            box-shadow: 0 0 0 2px rgb(37 99 235 / 0.18);
        }
        .hrms-month-picker-month.is-disabled {
            color: #cbd5e1;
            background: transparent;
        }
        .hrms-month-picker-month.is-current:not(.is-selected) {
            box-shadow: inset 0 0 0 1px rgb(147 197 253);
            color: rgb(29 78 216);
        }
    </style>
    <script data-navigate-track="reload">
        (function () {
            const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const MONTH_FULL = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

            window.hrmsMonthPicker = function (config) {
                const maxMonth = (config && config.maxMonth) ? String(config.maxMonth) : null;
                const wireModel = (config && config.wireModel) ? String(config.wireModel) : 'calendarMonth';

                return {
                    open: false,
                    value: '',
                    viewYear: new Date().getFullYear(),
                    wireModel: wireModel,
                    maxMonth: maxMonth,

                    init() {
                        this.value = this.normalize(config.initialValue || '');
                        if (this.value) {
                            this.viewYear = parseInt(this.value.slice(0, 4), 10) || this.viewYear;
                        }

                        if (this.$wire && typeof this.$wire.$watch === 'function') {
                            this.$wire.$watch(this.wireModel, (next) => {
                                const normalized = this.normalize(next || '');
                                if (normalized !== this.value) {
                                    this.value = normalized;
                                    if (normalized) {
                                        this.viewYear = parseInt(normalized.slice(0, 4), 10) || this.viewYear;
                                    }
                                }
                            });
                        }
                    },

                    get displayLabel() {
                        if (! this.value) {
                            return 'Select month';
                        }
                        const parts = this.value.split('-');
                        const monthIndex = Math.max(0, Math.min(11, (parseInt(parts[1], 10) || 1) - 1));

                        return MONTH_FULL[monthIndex] + ' ' + parts[0];
                    },

                    get months() {
                        const max = this.maxParts();

                        return MONTH_LABELS.map((label, index) => {
                            const num = index + 1;
                            const ym = this.viewYear + '-' + String(num).padStart(2, '0');

                            return {
                                num: num,
                                label: label,
                                ym: ym,
                                disabled: max !== null && ym > max.ym,
                            };
                        });
                    },

                    get canGoPrevYear() {
                        return this.viewYear > 2000;
                    },

                    get canGoNextYear() {
                        const max = this.maxParts();
                        if (! max) {
                            return true;
                        }

                        return this.viewYear < max.year;
                    },

                    maxParts() {
                        if (! this.maxMonth || ! /^\d{4}-\d{2}$/.test(this.maxMonth)) {
                            return null;
                        }
                        const bits = this.maxMonth.split('-');

                        return {
                            year: parseInt(bits[0], 10),
                            month: parseInt(bits[1], 10),
                            ym: this.maxMonth,
                        };
                    },

                    normalize(value) {
                        const raw = String(value || '').trim();

                        return /^\d{4}-\d{2}$/.test(raw) ? raw : '';
                    },

                    toggle() {
                        this.open = ! this.open;
                        if (this.open && this.value) {
                            this.viewYear = parseInt(this.value.slice(0, 4), 10) || this.viewYear;
                        }
                    },

                    shiftYear(delta) {
                        const next = this.viewYear + delta;
                        if (next < 2000) {
                            return;
                        }
                        const max = this.maxParts();
                        if (max && next > max.year) {
                            return;
                        }
                        this.viewYear = next;
                    },

                    monthButtonClass(month) {
                        const classes = ['hrms-month-picker-month'];
                        if (month.disabled) {
                            classes.push('is-disabled');
                        }
                        if (this.value === month.ym) {
                            classes.push('is-selected');
                        }
                        const now = new Date();
                        const currentYm = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
                        if (month.ym === currentYm) {
                            classes.push('is-current');
                        }

                        return classes.join(' ');
                    },

                    selectMonth(num) {
                        const ym = this.viewYear + '-' + String(num).padStart(2, '0');
                        const max = this.maxParts();
                        if (max && ym > max.ym) {
                            return;
                        }
                        this.value = ym;
                        this.open = false;
                        this.syncWire();
                    },

                    selectThisMonth() {
                        const now = new Date();
                        let ym = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
                        const max = this.maxParts();
                        if (max && ym > max.ym) {
                            ym = max.ym;
                        }
                        this.value = ym;
                        this.viewYear = parseInt(ym.slice(0, 4), 10);
                        this.open = false;
                        this.syncWire();
                    },

                    clear() {
                        this.value = '';
                        this.open = false;
                        this.syncWire();
                    },

                    syncWire() {
                        if (! this.$wire || ! this.wireModel) {
                            return;
                        }
                        try {
                            this.$wire.set(this.wireModel, this.value, true);
                        } catch (e) {
                            // ignore
                        }
                    },
                };
            };

            function bootMonthPickers(root) {
                if (! window.Alpine || typeof window.Alpine.initTree !== 'function') {
                    return;
                }
                try {
                    window.Alpine.initTree(root && root.nodeType === 1 ? root : document.body);
                } catch (e) {
                    // ignore
                }
            }

            document.addEventListener('livewire:init', function () {
                if (typeof Livewire === 'undefined' || typeof Livewire.hook !== 'function') {
                    return;
                }
                Livewire.hook('morph.updated', ({ el }) => {
                    queueMicrotask(function () {
                        bootMonthPickers(el);
                    });
                });
            });

            document.addEventListener('livewire:navigated', function () {
                queueMicrotask(function () {
                    bootMonthPickers(document.body);
                });
            });
        })();
    </script>
@endonce
