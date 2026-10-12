@props([
    'show' => false,
    /** When true, Date From / Date To / month clear to empty instead of current month. */
    'clearDatesOnReset' => false,
])

@if($show)
    <button
        type="button"
        x-data="{
            running: false,
            clearDatesOnReset: @js((bool) $clearDatesOnReset),
            pad(n) { return String(n).padStart(2, '0'); },
            fmt(d) { return this.pad(d.getDate()) + '-' + this.pad(d.getMonth() + 1) + '-' + d.getFullYear(); },
            silentSet(key, value) {
                try {
                    if (typeof $wire.get !== 'function' || $wire.get(key) === undefined) {
                        return;
                    }
                    $wire.set(key, value, false);
                } catch (e) {}
            },
            clearSearchInputs() {
                const root = this.$el.closest('.box') || document;
                root.querySelectorAll('.hrms-list-filter-search input, input[type=search]').forEach((el) => {
                    el.value = '';
                });
            },
            syncDateInputs() {
                const root = this.$el.closest('.box') || document;
                root.querySelectorAll('input.hrms-flatpickr-date-input').forEach((input) => {
                    let model = null;
                    if (! input.getAttributeNames) {
                        return;
                    }
                    input.getAttributeNames().forEach((name) => {
                        if (name === 'wire:model' || name.indexOf('wire:model.') === 0) {
                            model = input.getAttribute(name);
                        }
                    });
                    if (! model) {
                        return;
                    }
                    try {
                        const val = $wire.get(model);
                        if (val === undefined || val === null) {
                            return;
                        }
                        input.value = val || '';
                        if (input._flatpickr) {
                            if (val === '' || val === null) {
                                input._flatpickr.clear(false);
                            } else {
                                input._flatpickr.setDate(val, false, 'd-m-Y');
                            }
                        }
                    } catch (e) {}
                });
            },
            resetDateFields() {
                if (this.clearDatesOnReset) {
                    this.silentSet('calendarMonth', '');
                    this.silentSet('dateFrom', '');
                    this.silentSet('dateTo', '');
                    this.silentSet('reportDay', '');
                    return;
                }
                const now = new Date();
                this.silentSet('dateFrom', this.fmt(new Date(now.getFullYear(), now.getMonth(), 1)));
                this.silentSet('dateTo', this.fmt(now));
            },
            run() {
                if (this.running) {
                    return;
                }
                this.running = true;
                this.clearSearchInputs();
                this.silentSet('tableSearch', '');
                this.silentSet('listSearch', '');
                this.silentSet('searchInput', '');
                this.silentSet('statusFilter', '');
                this.silentSet('employeeFilter', '');
                this.silentSet('designationFilter', '');
                this.silentSet('wingFilter', '');
                this.silentSet('leaveTypeFilter', '');
                this.silentSet('employeeTypeFilter', '');
                this.silentSet('sortColumn', null);
                this.silentSet('sortDirection', null);
                this.resetDateFields();
                this.syncDateInputs();
                this.$dispatch('filters-reset', { immediate: true });
                Promise.resolve($wire.resetFilters()).finally(() => {
                    this.syncDateInputs();
                    this.running = false;
                });
            },
        }"
        x-on:mousedown.prevent="run()"
        x-on:keydown.enter.prevent="run()"
        x-on:keydown.space.prevent="run()"
        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn hrms-list-filter-reset shrink-0 whitespace-nowrap inline-flex items-center"
        title="Reset all filters"
    >
        <i class="ri-refresh-line me-1"></i>Reset Filters
    </button>
@endif
