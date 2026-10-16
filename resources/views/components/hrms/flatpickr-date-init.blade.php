@once
    {{-- Inline (not @push): Livewire Filament pages often skip layout stacks. Poll until flatpickr.js is available. --}}
    <script data-navigate-track="reload">
        (function () {
            if (window.__hrmsFlatpickrDateInitBound) {
                if (typeof window.initHrmsFlatpickrDates === 'function') {
                    window.initHrmsFlatpickrDates(document);
                }
                return;
            }
            window.__hrmsFlatpickrDateInitBound = true;

            function getWireModelFromInput(input) {
                if (! input || ! input.getAttributeNames) {
                    return { model: null, live: false };
                }
                var names = input.getAttributeNames();
                var model = null;
                var live = false;
                for (var i = 0; i < names.length; i++) {
                    var name = names[i];
                    if (name === 'wire:model' || name.indexOf('wire:model.') === 0) {
                        model = input.getAttribute(name);
                        // Live wire:model must commit so server hooks (e.g. expiry sync) run.
                        if (name === 'wire:model.live' || name.indexOf('wire:model.live') === 0) {
                            live = true;
                        }
                    }
                }
                return { model: model, live: live };
            }

            function syncLivewireDateValue(input, dateStr) {
                var meta = getWireModelFromInput(input);
                if (! meta.model || typeof Livewire === 'undefined') {
                    return;
                }
                var root = input.closest('[wire\\:id]');
                if (! root) {
                    return;
                }
                try {
                    var component = Livewire.find(root.getAttribute('wire:id'));
                    if (component) {
                        // live=true for wire:model.live so updated* hooks run (joining → expiry).
                        // live=false for deferred fields to avoid remorph while the calendar closes.
                        component.set(meta.model, dateStr, meta.live);
                    }
                } catch (e) {
                    // ignore
                }
            }

            function readLivewireDateValue(input) {
                var meta = getWireModelFromInput(input);
                if (! meta.model || typeof Livewire === 'undefined') {
                    return '';
                }
                var root = input.closest('[wire\\:id]');
                if (! root) {
                    return '';
                }
                try {
                    var component = Livewire.find(root.getAttribute('wire:id'));
                    if (! component || typeof component.get !== 'function') {
                        return '';
                    }
                    var raw = component.get(meta.model);
                    if (raw === null || typeof raw === 'undefined' || raw === false) {
                        return '';
                    }
                    return String(raw).trim();
                } catch (e) {
                    return '';
                }
            }

            function syncFlatpickrValueFromInput(input) {
                if (! input || ! input._flatpickr) {
                    return;
                }
                var val = String(input.value || '').trim();
                // Flatpickr may init before Livewire hydrates — pull from wire when DOM is empty.
                if (! val) {
                    val = readLivewireDateValue(input);
                    if (val) {
                        input.value = val;
                    }
                }
                try {
                    var selected = input._flatpickr.selectedDates && input._flatpickr.selectedDates[0]
                        ? input._flatpickr.formatDate(input._flatpickr.selectedDates[0], 'd-m-Y')
                        : '';
                    if (val === selected) {
                        return;
                    }
                    if (val) {
                        input._flatpickr.setDate(val, false, 'd-m-Y');
                    } else {
                        input._flatpickr.clear(false);
                    }
                } catch (e) {
                    // ignore
                }
            }

            function initHrmsFlatpickrDates(root) {
                if (typeof flatpickr === 'undefined') {
                    return false;
                }

                const scope = root && root.querySelectorAll ? root : document;
                scope.querySelectorAll('input.hrms-flatpickr-date-input').forEach(function (input) {
                    // Alpine reusable-date-picker owns its own Flatpickr instance.
                    if (input.getAttribute('data-hrms-date-picker-owned') === '1') {
                        return;
                    }
                    if (input.getAttribute('data-hrms-dashboard-filter-picker') === '1') {
                        return;
                    }

                    if (input._flatpickr) {
                        if (input._flatpickr.input === input && document.body.contains(input)) {
                            if (! input.hasAttribute('readonly')) {
                                input.setAttribute('readonly', 'readonly');
                            }
                            // Refresh bounds when data-min/max attributes change (e.g. Livewire morph).
                            try {
                                if (input.dataset.maxDate === 'today') {
                                    input._flatpickr.set('maxDate', 'today');
                                } else if (input.dataset.maxDate) {
                                    input._flatpickr.set('maxDate', input.dataset.maxDate);
                                } else {
                                    input._flatpickr.set('maxDate', null);
                                }
                                if (input.dataset.minDate === 'today') {
                                    input._flatpickr.set('minDate', 'today');
                                } else if (input.dataset.minDate) {
                                    input._flatpickr.set('minDate', input.dataset.minDate);
                                } else {
                                    input._flatpickr.set('minDate', null);
                                }
                            } catch (e) {
                                // ignore
                            }
                            // Keep Flatpickr display in sync when Livewire updates the input value
                            // (e.g. Resource Person expiry = joining + 89 days).
                            syncFlatpickrValueFromInput(input);
                            return;
                        }
                        try {
                            input._flatpickr.destroy();
                        } catch (e) {
                            // ignore
                        }
                    }

                    const config = {
                        dateFormat: 'd-m-Y',
                        altInput: false,
                        allowInput: false,
                        clickOpens: true,
                        disableMobile: true,
                        monthSelectorType: 'static',
                        appendTo: document.body,
                    };

                    if (input.dataset.maxDate === 'today') {
                        config.maxDate = 'today';
                    } else if (input.dataset.maxDate) {
                        config.maxDate = input.dataset.maxDate;
                    }

                    if (input.dataset.minDate === 'today') {
                        config.minDate = 'today';
                    } else if (input.dataset.minDate) {
                        config.minDate = input.dataset.minDate;
                    }

                    input.setAttribute('readonly', 'readonly');

                    try {
                        flatpickr(input, Object.assign(config, {
                            onChange: function (selectedDates, dateStr, instance) {
                                instance.input.value = dateStr;
                                // Deferred sync only — do not dispatch input/change (those remorph the Edit page).
                                syncLivewireDateValue(instance.input, dateStr);
                                syncDateRangePair(instance.input);
                                instance.input.dispatchEvent(new CustomEvent('hrms-flatpickr-change', {
                                    bubbles: true,
                                    detail: { dateStr: dateStr },
                                }));
                            },
                            onReady: function (_dates, _str, instance) {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                    instance.calendarContainer.classList.add('hrms-flatpickr-calendar');
                                    instance.calendarContainer.style.pointerEvents = 'auto';
                                }
                                // After init, pull Livewire value if the input was still empty.
                                syncFlatpickrValueFromInput(instance.input);
                                syncDateRangePair(instance.input);
                            },
                            onOpen: function (_dates, _str, instance) {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                    instance.calendarContainer.style.pointerEvents = 'auto';
                                }
                                syncDateRangePair(instance.input);
                                // Opening the picker counts as touch for required-date validation.
                                instance.input.dispatchEvent(new FocusEvent('focusin', { bubbles: true }));
                            },
                            onClose: function (_dates, _str, instance) {
                                // Re-validate after close (selected or left empty).
                                instance.input.dispatchEvent(new CustomEvent('hrms-flatpickr-change', {
                                    bubbles: true,
                                    detail: { dateStr: String(instance.input.value || '') },
                                }));
                                instance.input.dispatchEvent(new FocusEvent('blur', { bubbles: true }));
                            },
                        }));
                    } catch (e) {
                        console.warn('HRMS flatpickr init failed', e);
                    }
                });

                return true;
            }

            function syncDateRangePair(input) {
                const range = input && input.closest
                    ? input.closest('.hrms-list-filter-date-range')
                    : null;
                if (! range) {
                    return;
                }

                const inputs = range.querySelectorAll('input.hrms-flatpickr-date-input');
                if (inputs.length < 2) {
                    return;
                }

                const fromInput = inputs[0];
                const toInput = inputs[1];
                const fromFp = fromInput._flatpickr;
                const toFp = toInput._flatpickr;
                if (! fromFp || ! toFp) {
                    return;
                }

                const fromVal = fromInput.value || null;

                try {
                    // Only enforce To ≥ From. Do not cap From by To — that locks the
                    // calendar to a single day when both fields share the same date.
                    if (fromVal) {
                        toFp.set('minDate', fromVal);
                    } else {
                        toFp.set('minDate', toInput.dataset.minDate === 'today'
                            ? 'today'
                            : (toInput.dataset.minDate || null));
                    }

                    if (fromInput.dataset.maxDate === 'today') {
                        fromFp.set('maxDate', 'today');
                    } else if (fromInput.dataset.maxDate) {
                        fromFp.set('maxDate', fromInput.dataset.maxDate);
                    } else {
                        fromFp.set('maxDate', null);
                    }

                    if (toInput.dataset.maxDate === 'today') {
                        toFp.set('maxDate', 'today');
                    } else if (toInput.dataset.maxDate) {
                        toFp.set('maxDate', toInput.dataset.maxDate);
                    } else {
                        toFp.set('maxDate', null);
                    }

                    if (fromInput.dataset.minDate === 'today') {
                        fromFp.set('minDate', 'today');
                    } else if (fromInput.dataset.minDate) {
                        fromFp.set('minDate', fromInput.dataset.minDate);
                    } else {
                        fromFp.set('minDate', null);
                    }
                } catch (e) {
                    // ignore
                }
            }

            window.initHrmsFlatpickrDates = initHrmsFlatpickrDates;

            function scheduleInit() {
                var attempts = 0;
                var timer = setInterval(function () {
                    attempts += 1;
                    if (initHrmsFlatpickrDates(document) || attempts >= 60) {
                        clearInterval(timer);
                    }
                }, 50);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', scheduleInit);
            } else {
                scheduleInit();
            }

            document.addEventListener('livewire:init', scheduleInit);
            document.addEventListener('livewire:navigated', scheduleInit);
            document.addEventListener('hrms-flatpickr-refresh', scheduleInit);

            document.addEventListener('livewire:init', function () {
                Livewire.hook('morph.updated', function () {
                    // Re-init destroys open calendars (month/year UI) and remorphs feel blank.
                    if (document.querySelector('.flatpickr-calendar.open')) {
                        return;
                    }
                    setTimeout(function () {
                        if (document.querySelector('.flatpickr-calendar.open')) {
                            return;
                        }
                        initHrmsFlatpickrDates(document);
                    }, 50);
                });
                Livewire.on('hrms-flatpickr-refresh', scheduleInit);
            });

            // Click fallback: if Livewire remorph left an unbound input, init then open.
            // Skip when the click is inside an already-open Flatpickr calendar (month/year UI).
            document.addEventListener('click', function (event) {
                if (event.target && event.target.closest && event.target.closest('.flatpickr-calendar')) {
                    return;
                }
                var input = event.target && event.target.closest
                    ? event.target.closest('input.hrms-flatpickr-date-input')
                    : null;
                if (! input || typeof flatpickr === 'undefined') {
                    return;
                }
                if (input.getAttribute('data-hrms-date-picker-owned') === '1') {
                    return;
                }
                if (input._flatpickr) {
                    return;
                }
                initHrmsFlatpickrDates(document);
                if (input._flatpickr) {
                    setTimeout(function () {
                        try {
                            input._flatpickr.open();
                        } catch (e) {
                            // ignore
                        }
                    }, 0);
                }
            }, true);
        })();
    </script>
    <script>
        (function () {
            if (window.hrmsExtensionFormFactory) {
                return;
            }
            window.hrmsExtensionFormFactory = function (initial) {
                initial = initial || {};
                return {
                    mode: initial.mode || '',
                    years: String(initial.years ?? '2'),
                    months: String(initial.months ?? '1'),
                    days: String(initial.days ?? '30'),
                    deputationFrom: initial.deputationFrom || '',
                    contractFrom: initial.contractFrom || '',
                    resourceFrom: initial.resourceFrom || '',
                    deputationExpiry: initial.deputationExpiry || '',
                    contractExpiry: initial.contractExpiry || '',
                    resourceExpiry: initial.resourceExpiry || '',
                    chargePeriod: initial.chargePeriod || '',
                    chargeFrom: initial.chargeFrom || '',
                    chargeTo: initial.chargeTo || '',
                    chargeDuration: initial.chargeDuration || '',

                    init() {
                        this._skipWire = true;
                        this.recalcExpiry();
                        this.recalcCharge();
                        this._skipWire = false;
                    },

                    parseDmy(value) {
                        const m = String(value || '').trim().match(/^(\d{1,2})-(\d{1,2})-(\d{4})$/);
                        if (! m) return null;
                        const d = new Date(Number(m[3]), Number(m[2]) - 1, Number(m[1]));
                        return Number.isNaN(d.getTime()) ? null : d;
                    },

                    formatDmy(date) {
                        const dd = String(date.getDate()).padStart(2, '0');
                        const mm = String(date.getMonth() + 1).padStart(2, '0');
                        return dd + '-' + mm + '-' + date.getFullYear();
                    },

                    syncWire(path, value) {
                        if (this._skipWire || ! this.$wire) return;
                        try { this.$wire.set(path, value, false); } catch (e) {}
                    },

                    onYearsChange() {
                        this.syncWire('extensionForm.deputationExtensionYears', this.years);
                        this.recalcExpiry();
                    },

                    onMonthsChange() {
                        this.syncWire('extensionForm.contractExtensionMonths', this.months);
                        this.recalcExpiry();
                    },

                    onDaysChange() {
                        this.syncWire('extensionForm.resourcePersonTermDays', this.days);
                        this.recalcExpiry();
                    },

                    onChargePeriodChange(event) {
                        const t = event && event.target;
                        if (t && t.name === 'extensionForm.chargePeriod') {
                            this.chargePeriod = t.value || '';
                        } else if (t && t.tagName === 'SELECT') {
                            this.chargePeriod = t.value || '';
                        }
                        this.syncWire('extensionForm.chargePeriod', this.chargePeriod);
                        this.recalcCharge();
                    },

                    recalcExpiry() {
                        if (this.mode === 'deputation') {
                            const from = this.parseDmy(this.deputationFrom);
                            const years = parseInt(this.years, 10) || 0;
                            if (from && years > 0) {
                                const d = new Date(from.getTime());
                                d.setFullYear(d.getFullYear() + years);
                                this.deputationExpiry = this.formatDmy(d);
                            } else {
                                this.deputationExpiry = '';
                            }
                            this.syncWire('extensionForm.deputationExpiryDate', this.deputationExpiry);
                        } else if (this.mode === 'contract') {
                            const from = this.parseDmy(this.contractFrom);
                            const months = parseInt(this.months, 10) || 0;
                            if (from && months > 0) {
                                const d = new Date(from.getTime());
                                d.setMonth(d.getMonth() + months);
                                this.contractExpiry = this.formatDmy(d);
                            } else {
                                this.contractExpiry = '';
                            }
                            this.syncWire('extensionForm.contractExpiryDate', this.contractExpiry);
                        } else if (this.mode === 'fixed_term') {
                            const from = this.parseDmy(this.resourceFrom);
                            const days = parseInt(this.days, 10) || 0;
                            if (from && days > 0) {
                                const d = new Date(from.getTime());
                                d.setDate(d.getDate() + days);
                                this.resourceExpiry = this.formatDmy(d);
                            } else {
                                this.resourceExpiry = '';
                            }
                            this.syncWire('extensionForm.resourcePersonExpiryDate', this.resourceExpiry);
                        }
                    },

                    hasDurationPreset() {
                        const period = this.chargePeriod;
                        return !! period && period !== 'other';
                    },

                    periodEndFromStart(from) {
                        const period = this.chargePeriod;
                        if (! from || ! this.hasDurationPreset()) return null;
                        const d = new Date(from.getTime());
                        if (period === '89_days') d.setDate(d.getDate() + 88);
                        else if (period === '3_months') { d.setMonth(d.getMonth() + 3); d.setDate(d.getDate() - 1); }
                        else if (period === '6_months') { d.setMonth(d.getMonth() + 6); d.setDate(d.getDate() - 1); }
                        else if (period === '1_year') { d.setFullYear(d.getFullYear() + 1); d.setDate(d.getDate() - 1); }
                        else return null;
                        return d;
                    },

                    applyExpiryFromChargePeriod() {
                        this.chargeFrom = this.readExtField('chargeFrom') || this.chargeFrom;
                        if (! this.chargeFrom) return false;
                        this.syncWire('extensionForm.chargePeriodFrom', this.chargeFrom);
                        const from = this.parseDmy(this.chargeFrom);
                        const end = this.periodEndFromStart(from);
                        if (! end) return false;
                        this.chargeTo = this.formatDmy(end);
                        this.setExtDate('chargeTo', this.chargeTo);
                        this.syncWire('extensionForm.chargePeriodTo', this.chargeTo);
                        return true;
                    },

                    setExtDate(name, value) {
                        const el = this.$el.querySelector('[data-hrms-ext-field="' + name + '"]');
                        if (! el) return;
                        el.value = value || '';
                        if (el._flatpickr) {
                            try {
                                if (value) {
                                    el._flatpickr.setDate(value, false, 'd-m-Y');
                                } else {
                                    el._flatpickr.clear(false);
                                }
                            } catch (e) {}
                        }
                    },

                    inclusiveDays(start, end) {
                        const a = Date.UTC(start.getFullYear(), start.getMonth(), start.getDate());
                        const b = Date.UTC(end.getFullYear(), end.getMonth(), end.getDate());
                        return Math.round((b - a) / 86400000) + 1;
                    },

                    updateDurationFromDates() {
                        this.chargeFrom = this.readExtField('chargeFrom') || this.chargeFrom;
                        this.chargeTo = this.readExtField('chargeTo') || this.chargeTo;
                        const start = this.parseDmy(this.chargeFrom);
                        const end = this.parseDmy(this.chargeTo);
                        if (start && end && end >= start) {
                            const days = this.inclusiveDays(start, end);
                            this.chargeDuration = days === 1 ? '1 day' : (days + ' days');
                            this.syncWire('extensionForm.chargeDuration', this.chargeDuration);
                            return;
                        }
                        this.chargeDuration = '';
                        this.syncWire('extensionForm.chargeDuration', '');
                    },

                    recalcCharge() {
                        this.chargeFrom = this.readExtField('chargeFrom') || this.chargeFrom;
                        if (this.hasDurationPreset()) {
                            this.applyExpiryFromChargePeriod();
                        } else {
                            this.chargeTo = this.readExtField('chargeTo') || this.chargeTo;
                        }
                        this.updateDurationFromDates();
                    },

                    onFlatpickrChange(event) {
                        const input = event.target;
                        if (! input || ! input.getAttribute) return;
                        const field = input.getAttribute('data-hrms-ext-field');
                        const dateStr = (event.detail && event.detail.dateStr) || input.value || '';
                        if (! field) return;

                        if (field === 'deputationFrom') { this.deputationFrom = dateStr; this.recalcExpiry(); }
                        else if (field === 'contractFrom') { this.contractFrom = dateStr; this.recalcExpiry(); }
                        else if (field === 'resourceFrom') { this.resourceFrom = dateStr; this.recalcExpiry(); }
                        else if (field === 'chargeFrom') {
                            this.chargeFrom = dateStr;
                            this.syncWire('extensionForm.chargePeriodFrom', this.chargeFrom);
                            this.recalcCharge();
                        }
                        else if (field === 'chargeTo') {
                            this.chargeTo = dateStr;
                            this.syncWire('extensionForm.chargePeriodTo', this.chargeTo);
                            this.updateDurationFromDates();
                        }
                    },

                    readExtField(name) {
                        const el = this.$el.querySelector('[data-hrms-ext-field="' + name + '"]');
                        return el ? String(el.value || '').trim() : '';
                    },

                    async flushAndSave() {
                        if (! this.$wire) return;

                        this.deputationFrom = this.readExtField('deputationFrom') || this.deputationFrom;
                        this.contractFrom = this.readExtField('contractFrom') || this.contractFrom;
                        this.resourceFrom = this.readExtField('resourceFrom') || this.resourceFrom;
                        this.chargeFrom = this.readExtField('chargeFrom') || this.chargeFrom;
                        this.chargeTo = this.readExtField('chargeTo') || this.chargeTo;

                        this.recalcExpiry();
                        this.recalcCharge();

                        const pairs = [
                            ['extensionForm.deputationExtensionYears', this.years],
                            ['extensionForm.deputationExtendedFrom', this.deputationFrom],
                            ['extensionForm.deputationExpiryDate', this.deputationExpiry],
                            ['extensionForm.contractExtensionMonths', this.months],
                            ['extensionForm.contractExtendedFrom', this.contractFrom],
                            ['extensionForm.contractExpiryDate', this.contractExpiry],
                            ['extensionForm.resourcePersonTermDays', this.days],
                            ['extensionForm.resourcePersonExtendedFrom', this.resourceFrom],
                            ['extensionForm.resourcePersonExpiryDate', this.resourceExpiry],
                            ['extensionForm.chargePeriod', this.chargePeriod],
                            ['extensionForm.chargePeriodFrom', this.chargeFrom],
                            ['extensionForm.chargePeriodTo', this.chargeTo],
                            ['extensionForm.chargeDuration', this.chargeDuration],
                        ];

                        for (let i = 0; i < pairs.length; i++) {
                            try {
                                await this.$wire.set(pairs[i][0], pairs[i][1], false);
                            } catch (e) {}
                        }

                        await this.$wire.saveExtensionAction();
                    },
                };
            };
        })();
    </script>
@endonce
