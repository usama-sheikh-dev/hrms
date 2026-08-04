@props([
    'wireModel' => 'calendarMonth',
    'label' => 'Month',
    'maxMonth' => null,
])

@php
    $inputId = 'hrms-month-'.str_replace(['.', '[', ']'], '-', $wireModel);
    $maxMonthYm = filled($maxMonth) ? (string) $maxMonth : now()->format('Y-m');
    $initialValue = '';
    if (isset($this) && is_object($this) && isset($this->{$wireModel})) {
        $initialValue = (string) $this->{$wireModel};
    }
@endphp

@once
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
            if (window.hrmsMonthPicker) {
                return;
            }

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
        })();
    </script>
@endonce

<div
    class="hrms-list-filter-month shrink-0 w-[11rem] min-w-[10.5rem] max-w-[12rem] relative"
    wire:ignore.self
    x-data="hrmsMonthPicker({
        wireModel: @js($wireModel),
        maxMonth: @js($maxMonthYm),
        initialValue: @js($initialValue),
    })"
    @keydown.escape.window="open = false"
>
    <label class="sr-only" for="{{ $inputId }}">{{ $label }}</label>

    <button
        type="button"
        id="{{ $inputId }}"
        class="form-control hrms-list-filter-control hrms-month-picker-trigger w-full text-start flex items-center justify-between gap-2"
        title="{{ $label }}"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-haspopup="dialog"
    >
        <span class="truncate" x-text="displayLabel"></span>
        <i class="ti ti-calendar text-slate-400 text-base shrink-0" aria-hidden="true"></i>
    </button>

    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        @click.outside="open = false"
        class="hrms-month-picker-panel absolute left-0 top-[calc(100%+0.35rem)] z-[99998] w-[16.5rem] rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden"
        role="dialog"
        aria-label="{{ __('Select month') }}"
        style="display: none;"
    >
        <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-100 bg-slate-50/80">
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 transition-colors"
                @click="shiftYear(-1)"
                :disabled="! canGoPrevYear"
                :class="{ 'opacity-40 cursor-not-allowed': ! canGoPrevYear }"
                title="{{ __('Previous year') }}"
            >
                <i class="ti ti-chevron-left text-lg" aria-hidden="true"></i>
            </button>
            <div class="text-sm font-semibold text-slate-800 tabular-nums" x-text="viewYear"></div>
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 transition-colors"
                @click="shiftYear(1)"
                :disabled="! canGoNextYear"
                :class="{ 'opacity-40 cursor-not-allowed': ! canGoNextYear }"
                title="{{ __('Next year') }}"
            >
                <i class="ti ti-chevron-right text-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="grid grid-cols-3 gap-1.5 p-3">
            <template x-for="month in months" :key="month.num">
                <button
                    type="button"
                    class="h-9 rounded-lg text-sm font-medium transition-colors"
                    :class="monthButtonClass(month)"
                    :disabled="month.disabled"
                    @click="selectMonth(month.num)"
                    x-text="month.label"
                ></button>
            </template>
        </div>

        <div class="flex items-center justify-between gap-2 px-3 py-2 border-t border-slate-100 bg-slate-50/50">
            <button
                type="button"
                class="text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors"
                @click="clear()"
            >{{ __('Clear') }}</button>
            <button
                type="button"
                class="text-xs font-semibold text-primary hover:text-primary/80 transition-colors"
                @click="selectThisMonth()"
            >{{ __('This month') }}</button>
        </div>
    </div>
</div>
