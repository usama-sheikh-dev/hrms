@php
    use App\Models\HrmsDeputationOut;
    use App\Models\HrmsEmployee;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $hasRows = count($this->deputationRows ?? []) > 0;
    $periodOptions = HrmsDeputationOut::periodYearOptions();
    $inline = (bool) ($inline ?? false);
    $suppressInlineSave = (bool) ($suppressInlineSave ?? false);
    $createOnly = (bool) ($this->employeeModuleCreateOnly ?? false);
    $viewEmployee = (method_exists($this, 'getRecord') ? $this->getRecord() : null);
    $viewEmployee = $viewEmployee instanceof HrmsEmployee ? $viewEmployee : null;
    $existingCount = 0;
    if ($createOnly && $viewEmployee) {
        $existingCount = $viewEmployee->relationLoaded('deputationOuts')
            ? $viewEmployee->deputationOuts->count()
            : (int) $viewEmployee->deputationOuts()->count();
    }
    $hasExisting = $existingCount > 0;
    $showDashedEmpty = $createOnly ? ! $hasRows : (! $hasRows && ! $hasExisting);
@endphp

<div
    class="hrms-deputations-field w-full"
    data-deputations-root
    x-init="bindTouchRefresh()"
    x-data="{
        openKey: '',
        removingKeys: {},
        touchRev: 0,
        toggle(key) {
            this.openKey = this.openKey === key ? '' : key;
        },
        isOpen(key) {
            return this.openKey === key;
        },
        isRemoving(key) {
            return !!this.removingKeys[key];
        },
        setRemoving(key, value) {
            this.removingKeys = { ...this.removingKeys, [key]: !!value };
        },
        touchApi() {
            const form = this.$el?.closest?.('.hrms-module-touch-form')
                || document.getElementById('hrms-module-deputation-form');
            if (! form || ! window.Alpine || typeof window.Alpine.$data !== 'function') {
                return null;
            }
            try {
                return window.Alpine.$data(form);
            } catch (_) {
                return null;
            }
        },
        showErr(key) {
            void this.touchRev;
            const api = this.touchApi();
            return api && typeof api.showErr === 'function' ? api.showErr(key) : '';
        },
        ctlErrClass(key) {
            void this.touchRev;
            const api = this.touchApi();
            return api && typeof api.ctlErrClass === 'function' ? api.ctlErrClass(key) : '';
        },
        bindTouchRefresh() {
            const form = this.$el?.closest?.('.hrms-module-touch-form')
                || document.getElementById('hrms-module-deputation-form');
            if (! form) {
                return;
            }
            if (this._touchHandler) {
                form.removeEventListener('hrms-touch-validated', this._touchHandler);
            }
            this._touchHandler = () => {
                this.touchRev += 1;
            };
            form.addEventListener('hrms-touch-validated', this._touchHandler);
        },
    }"
>
    @if($hasRows)
        <div class="ad-accordion hrms-deputations-accordion space-y-2">
            @foreach($this->deputationRows as $key => $row)
                @php
                    $index = $loop->iteration;
                    $department = trim((string) ($row['borrowingDepartment'] ?? ''));
                    $headerTitle = $department !== ''
                        ? __('Deputation (Out) :n — :dept', ['n' => $index, 'dept' => $department])
                        : __('Deputation (Out) :n', ['n' => $index]);
                    $fieldBorrowing = 'deputationRows.'.$key.'.borrowingDepartment';
                    $fieldPayScale = 'deputationRows.'.$key.'.payScale';
                    $fieldDesignation = 'deputationRows.'.$key.'.designation';
                    $fieldPeriod = 'deputationRows.'.$key.'.deputationPeriodYears';
                    $fieldStart = 'deputationRows.'.$key.'.startDate';
                    $fieldEnd = 'deputationRows.'.$key.'.endDate';
                @endphp
                <div
                    wire:key="deputation-row-{{ $key }}"
                    data-deputation-row-key="{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="
                            toggle(@js($key));
                            if (isOpen(@js($key))) {
                                $nextTick(() => {
                                    const root = $el.closest('[data-deputations-root]') || document;
                                    window.initHrmsFlatpickrDates?.(root);
                                });
                            }
                        "
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if(filled($row['designation'] ?? null))
                                    {{ $row['designation'] }}
                                @else
                                    {{ __('Expand to edit') }}
                                @endif
                                @if(filled($row['startDate'] ?? null) || filled($row['endDate'] ?? null))
                                    · {{ $row['startDate'] ?: '—' }} → {{ $row['endDate'] ?: '—' }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4 space-y-3">
                            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldBorrowing))">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Borrowing department') }} <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        wire:model.blur="deputationRows.{{ $key }}.borrowingDepartment"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Enter borrowing department') }}"
                                    />
                                    <template x-if="showErr(@js($fieldBorrowing))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldBorrowing))"></span>
                                    </template>
                                    @error($fieldBorrowing)
                                        <span class="text-danger text-xs mt-1 block" x-show="! showErr(@js($fieldBorrowing))">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldPayScale))">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Pay scale') }} <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        wire:model.blur="deputationRows.{{ $key }}.payScale"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('e.g. BPS-17') }}"
                                    />
                                    <template x-if="showErr(@js($fieldPayScale))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldPayScale))"></span>
                                    </template>
                                    @error($fieldPayScale)
                                        <span class="text-danger text-xs mt-1 block" x-show="! showErr(@js($fieldPayScale))">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldDesignation))">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Designation') }} <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        wire:model.blur="deputationRows.{{ $key }}.designation"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('e.g. Section Officer') }}"
                                    />
                                    <template x-if="showErr(@js($fieldDesignation))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldDesignation))"></span>
                                    </template>
                                    @error($fieldDesignation)
                                        <span class="text-danger text-xs mt-1 block" x-show="! showErr(@js($fieldDesignation))">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldPeriod))">
                                    <x-hrms.form-select-field
                                        wireModel="deputationRows.{{ $key }}.deputationPeriodYears"
                                        :label="__('Deputation Out Period')"
                                        labelClass="ti-form-label text-xs mb-1"
                                        colSpan="col-span-12"
                                        :required="true"
                                        :placeholder="__('Select period')"
                                        :options="$periodOptions"
                                        :reactive="true"
                                        :initialValue="$row['deputationPeriodYears'] ?? null"
                                    />
                                    <template x-if="showErr(@js($fieldPeriod))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldPeriod))"></span>
                                    </template>
                                    @error($fieldPeriod)
                                        <span class="text-danger text-xs mt-1 block" x-show="! showErr(@js($fieldPeriod))">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldStart))">
                                    <x-reusable-date-picker
                                        wireModel="deputationRows.{{ $key }}.startDate"
                                        :label="__('Start Date')"
                                        :required="true"
                                        errorKey="deputationRows.{{ $key }}.startDate"
                                        placeholder="dd-mm-yyyy"
                                        maxDate=""
                                        minDate=""
                                        :reactive="true"
                                        colSpan="col-span-12"
                                    />
                                    <template x-if="showErr(@js($fieldStart))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldStart))"></span>
                                    </template>
                                </div>

                                <div class="{{ $twoCol }}" x-bind:class="ctlErrClass(@js($fieldEnd))">
                                    <label class="ti-form-label text-xs mb-1">{{ __('End Date') }} <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        wire:key="deputation-end-{{ $key }}-{{ (string) ($row['endDate'] ?? '') }}"
                                        value="{{ $row['endDate'] ?? '' }}"
                                        class="form-control w-full text-sm bg-light cursor-default"
                                        readonly
                                        tabindex="-1"
                                        placeholder="dd-mm-yyyy"
                                    />
                                    <p class="text-[11px] text-slate-500 mt-1 mb-0">{{ __('Auto-calculated from Period + Start Date') }}</p>
                                    <template x-if="showErr(@js($fieldEnd))">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($fieldEnd))"></span>
                                    </template>
                                    @error($fieldEnd)
                                        <span class="text-danger text-xs mt-1 block" x-show="! showErr(@js($fieldEnd))">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                    title="{{ __('Remove Deputation Out') }}"
                                    x-on:click.prevent="
                                        if (isRemoving(@js($key))) { return; }
                                        const rid = 'remove-deputation-{{ $key }}-' + Date.now();
                                        const rowKey = @js($key);
                                        const handler = (e) => {
                                            if (e?.detail?.id !== rid) { return; }
                                            window.removeEventListener('confirmation-modal:result', handler);
                                            if (! e?.detail?.accepted) { return; }
                                            setRemoving(rowKey, true);
                                            const row = $event.target.closest('[data-deputation-row-key]');
                                            $wire.removeDeputationRow(rowKey)
                                                .then(() => {
                                                    row?.remove();
                                                    if (openKey === rowKey) { openKey = ''; }
                                                    window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                    setRemoving(rowKey, false);
                                                })
                                                .catch(() => {
                                                    window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                    setRemoving(rowKey, false);
                                                });
                                        };
                                        window.addEventListener('confirmation-modal:result', handler);
                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                                            detail: {
                                                id: rid,
                                                title: @js(__('Remove Deputation Out')),
                                                message: @js(__('Are you sure you want to remove this Deputation Out record?')),
                                                acceptText: @js(__('Remove')),
                                                cancelText: @js(__('Cancel')),
                                                variant: 'danger',
                                            },
                                        }));
                                    "
                                    x-bind:disabled="isRemoving(@js($key))"
                                    x-bind:class="{ 'opacity-70 cursor-wait': isRemoving(@js($key)) }"
                                >
                                    <span x-show="! isRemoving(@js($key))" class="inline-flex items-center">
                                        <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                                    </span>
                                    <span x-show="isRemoving(@js($key))" x-cloak class="inline-flex items-center">
                                        <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Removing…') }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif($showDashedEmpty)
        <div class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">
                {{ $createOnly
                    ? __('Please click Add Deputation Out to start.')
                    : __('No Deputation Out records yet. Click “Add Deputation Out” to start.') }}
            </p>
        </div>
    @endif

    <button
        type="button"
        x-data="{ adding: false }"
        x-on:click="
            if (adding) { return; }
            adding = true;
            $wire.addDeputationRow()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="adding"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add Deputation Out') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>

    @unless($suppressInlineSave)
        <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-slate-100">
            @unless($inline)
                <button
                    type="button"
                    class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                    wire:click="closeEmployeeActionModal"
                >
                    <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                </button>
            @endunless
            <x-reusable-livewire-save-button
                wireTarget="saveDeputationAction"
                :text="__('Save record')"
                :loadingText="__('Saving...')"
                icon="ri-save-line"
            />
        </div>
    @endunless
</div>
