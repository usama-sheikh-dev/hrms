@php
    use App\Models\HrmsEmployee;
    use App\Support\HrmsDisciplinaryPenalties;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $hasRows = count($this->disciplinaryRows ?? []) > 0;
    $typeOptions = HrmsDisciplinaryPenalties::typeOptions();
    $inline = (bool) ($inline ?? false);
    $suppressInlineSave = (bool) ($suppressInlineSave ?? false);
    $createOnly = (bool) ($this->employeeModuleCreateOnly ?? false);
    $viewEmployee = (method_exists($this, 'getRecord') ? $this->getRecord() : null);
    $viewEmployee = $viewEmployee instanceof HrmsEmployee ? $viewEmployee : null;
    $existingActions = collect();
    if ($viewEmployee) {
        $existingActions = $viewEmployee->relationLoaded('disciplinaryActions')
            ? $viewEmployee->disciplinaryActions
            : $viewEmployee->disciplinaryActions()
                ->with(['penaltyType', 'penalty'])
                ->orderByDesc('actionDate')
                ->orderByDesc('id')
                ->get();
    }
    $hasExisting = $existingActions->isNotEmpty();
    // Create-only More: show the same read-only accordion as View Employee.
    $showExistingView = $createOnly && $hasExisting && $viewEmployee;
    // Dashed empty only when there is nothing saved and no create rows yet.
    $showDashedEmpty = ! $hasRows && ! $hasExisting;
    $fieldGrid = 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3';
    $recordCardClass = 'rounded-lg border border-slate-200/80 bg-white p-3';
    $viewEpoch = (int) ($this->disciplinaryFormEpoch ?? ($this->moduleReloadEpoch['disciplinary'] ?? 0));
@endphp

{{-- Nested ad-accordion panels (same pattern as Training): one accordion per proceeding. --}}
<div
    class="hrms-disciplinary-field w-full"
    data-disciplinary-root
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
                || document.getElementById('hrms-module-disciplinary-form');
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
                || document.getElementById('hrms-module-disciplinary-form');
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
    @if($showExistingView)
        {{-- Parent accordion shell matches View Employee (ad-accordion-step → Records → nested proceedings). --}}
        <div class="ad-accordion mb-4" wire:key="disciplinary-existing-view-{{ $viewEpoch }}-{{ $existingActions->count() }}">
            <x-hrms.ad-accordion-step
                step-key="disciplinary-existing-records"
                icon="ri-error-warning-line"
                :title="__('Disciplinary Proceedings')"
                mode="records"
                :provided="$existingActions->count()"
                :total="$existingActions->count()"
                :record-count="$existingActions->count()"
                :ready="true"
                :initial-open="false"
                :show-progress="true"
            >
                <div class="flex items-center justify-between gap-3 mb-3">
                    <span class="ad-group-tab">
                        <span>{{ __('Records') }}</span>
                        <span class="n">{{ $existingActions->count() }}</span>
                    </span>
                </div>
                <x-hrms.employee-disciplinary-records
                    :employee="$viewEmployee"
                    :field-grid="$fieldGrid"
                    :card-class="$recordCardClass"
                />
            </x-hrms.ad-accordion-step>
        </div>
        @if($hasRows)
            <h4 class="text-sm font-semibold text-slate-800 mb-2">{{ __('Add proceeding') }}</h4>
        @endif
    @endif

    @if($hasRows)
        <div class="ad-accordion hrms-disciplinary-accordion space-y-2">
            @foreach($this->disciplinaryRows as $key => $row)
                @php
                    $index = $loop->iteration;
                    $typeLabel = HrmsDisciplinaryPenalties::typeLabel($row['penaltyType'] ?? null);
                    $penaltyLabel = HrmsDisciplinaryPenalties::penaltyLabel($row['penalty'] ?? null);
                    $typeOk = filled($row['penaltyType'] ?? null) && $typeLabel !== '—';
                    $penaltyOk = filled($row['penalty'] ?? null) && $penaltyLabel !== '—';
                    $headerTitle = ($typeOk || $penaltyOk)
                        ? __('Proceeding :n — :summary', [
                            'n' => $index,
                            'summary' => trim(($typeOk ? $typeLabel : '').($typeOk && $penaltyOk ? ' · ' : '').($penaltyOk ? $penaltyLabel : '')),
                        ])
                        : __('Proceeding :n', ['n' => $index]);
                    $penaltyOptions = filled($row['penaltyType'] ?? null)
                        ? HrmsDisciplinaryPenalties::penaltyOptions($row['penaltyType'])
                        : [];
                    $fieldType = 'disciplinaryRows.'.$key.'.penaltyType';
                    $fieldPenalty = 'disciplinaryRows.'.$key.'.penalty';
                    $fieldDate = 'disciplinaryRows.'.$key.'.dateOfPenalty';
                @endphp
                <div
                    wire:key="disciplinary-row-{{ $key }}"
                    data-disciplinary-row-key="{{ $key }}"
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
                                    const root = $el.closest('[data-disciplinary-root]') || document;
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
                                @if(filled($row['dateOfPenalty'] ?? null))
                                    {{ __('Date') }}: {{ $row['dateOfPenalty'] }}
                                @else
                                    {{ __('Expand to edit') }}
                                @endif
                                @if(filled($row['authority'] ?? null))
                                    · {{ $row['authority'] }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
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
                                <div class="{{ $twoCol }}">
                                    <x-hrms.form-select-field
                                        wireModel="disciplinaryRows.{{ $key }}.penaltyType"
                                        :label="__('Type of Penalty')"
                                        labelClass="ti-form-label text-xs mb-1"
                                        :required="true"
                                        :errorKey="$fieldType"
                                        colSpan="col-span-12"
                                        :placeholder="__('Select Penalty Type')"
                                        :options="$typeOptions"
                                        :reactive="true"
                                        :initialValue="filled($row['penaltyType'] ?? null) ? $row['penaltyType'] : null"
                                    />
                                    <x-hrms.field-loading-overlay wireTarget="disciplinaryRows.{{ $key }}.penaltyType" />
                                </div>

                                <div
                                    wire:key="disciplinary-row-{{ $key }}-penalty-{{ md5((string) ($row['penaltyType'] ?? '')) }}"
                                    class="{{ $twoCol }}"
                                >
                                    <div
                                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                                        wire:target="disciplinaryRows.{{ $key }}.penaltyType"
                                    >
                                        <x-hrms.form-select-field
                                            wireModel="disciplinaryRows.{{ $key }}.penalty"
                                            :label="__('Penalty')"
                                            labelClass="ti-form-label text-xs mb-1"
                                            :required="true"
                                            :errorKey="$fieldPenalty"
                                            colSpan="col-span-12"
                                            :placeholder="__('Select Penalty')"
                                            :options="$penaltyOptions"
                                            :reactive="true"
                                            :initialValue="filled($row['penalty'] ?? null) ? $row['penalty'] : null"
                                        />
                                    </div>
                                </div>

                                <div class="{{ $twoCol }}">
                                    <x-reusable-date-picker
                                        wireModel="disciplinaryRows.{{ $key }}.dateOfPenalty"
                                        :label="__('Date of Penalty')"
                                        labelClass="ti-form-label text-xs mb-1"
                                        :required="true"
                                        :errorKey="$fieldDate"
                                        placeholder="dd-mm-yyyy"
                                        maxDate="today"
                                        minDate=""
                                        :reactive="true"
                                        colSpan="col-span-12"
                                    />
                                </div>

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Authority') }}</label>
                                    <input
                                        type="text"
                                        wire:model.blur="disciplinaryRows.{{ $key }}.authority"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Authority that imposed the penalty') }}"
                                    />
                                </div>

                                <div class="col-span-12">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
                                    <textarea
                                        wire:model.blur="disciplinaryRows.{{ $key }}.remarks"
                                        rows="2"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Specification (if any)') }}"
                                    >{{ $row['remarks'] ?? '' }}</textarea>
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                    title="{{ __('Remove proceeding') }}"
                                    x-on:click.prevent="
                                        if (isRemoving(@js($key))) { return; }
                                        const rid = 'remove-disciplinary-{{ $key }}-' + Date.now();
                                        const rowKey = @js($key);
                                        const handler = (e) => {
                                            if (e?.detail?.id !== rid) { return; }
                                            window.removeEventListener('confirmation-modal:result', handler);
                                            if (! e?.detail?.accepted) { return; }
                                            setRemoving(rowKey, true);
                                            const row = $event.target.closest('[data-disciplinary-row-key]');
                                            $wire.removeDisciplinaryRow(rowKey)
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
                                                title: @js(__('Remove proceeding')),
                                                message: @js(__('Are you sure you want to remove this disciplinary proceeding?')),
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
            <p class="text-sm text-textmuted mb-0">{{ __('No disciplinary proceedings yet. Click “Add Proceeding” to start.') }}</p>
        </div>
    @endif

    <button
        type="button"
        x-data="{ adding: false }"
        x-on:click="
            if (adding) { return; }
            adding = true;
            $wire.addDisciplinaryRow()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="adding"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add Proceeding') }}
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
                wireTarget="saveDisciplinaryAction"
                :text="__('Save record')"
                :loadingText="__('Saving...')"
                icon="ri-save-line"
            />
        </div>
    @endunless
</div>
