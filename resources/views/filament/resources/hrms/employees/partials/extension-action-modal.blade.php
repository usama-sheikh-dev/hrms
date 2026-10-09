@php
    $mode = $this->extensionForm['mode'] ?? 'unsupported';
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $chargeTypes = \App\Support\HrmsPostingChargeTypes::options();
    $chargePeriods = \App\Support\HrmsPostingChargeTypes::periodOptions();
    $isInline = (bool) ($inline ?? false);
    $suppressInlineSave = (bool) ($suppressInlineSave ?? false);
@endphp

@unless($isInline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Extension') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

@if($mode === 'unsupported')
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-800 mb-4">
        {{ __('Extension is not applicable for :type.', ['type' => ($this->extensionForm['employeeTypeName'] ?? null) ?: __('this employment type')]) }}
    </div>
    <div class="flex justify-end">
        @unless($isInline)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
        @endunless
    </div>
@else
    {{-- Alpine keeps charge period To / duration in sync without Livewire remorphs. --}}
    <div
        class="hrms-extension-form"
        wire:ignore.self
        x-data="hrmsExtensionFormFactory(@js([
            'mode' => $mode,
            'years' => '2',
            'months' => '1',
            'days' => '30',
            'deputationFrom' => '',
            'contractFrom' => '',
            'resourceFrom' => '',
            'deputationExpiry' => '',
            'contractExpiry' => '',
            'resourceExpiry' => '',
            'chargePeriod' => (string) ($this->extensionForm['chargePeriod'] ?? ''),
            'chargeFrom' => (string) ($this->extensionForm['chargePeriodFrom'] ?? ''),
            'chargeTo' => (string) ($this->extensionForm['chargePeriodTo'] ?? ''),
            'chargeDuration' => (string) ($this->extensionForm['chargeDuration'] ?? ''),
        ]))"
        x-on:hrms-flatpickr-change="onFlatpickrChange($event)"
    >
        <p class="text-sm text-slate-600 mb-4">{{ __('Employment type') }}: <strong>{{ $this->extensionForm['employeeTypeName'] ?? '—' }}</strong></p>

        <div class="mb-4">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <div class="{{ $twoCol }}">
                    <x-hrms.form-select-field
                        wireModel="extensionForm.chargeType"
                        :label="__('Type of Charge')"
                        :required="true"
                        errorKey="extensionForm.chargeType"
                        colSpan="col-span-12"
                        :options="$chargeTypes"
                        :reactive="true"
                        :initialValue="$this->extensionForm['chargeType'] ?? null"
                    />
                    <x-hrms.field-loading-overlay wireTarget="extensionForm.chargeType" />
                </div>

                {{-- Remount when charge type changes so Alpine picks up fresh designation options. --}}
                <div
                    wire:key="extension-charge-desig-{{ $this->extensionForm['chargeType'] ?? 'none' }}-{{ $this->extensionForm['chargeDesignationId'] ?? 'x' }}"
                    class="{{ $twoCol }}"
                >
                    <div
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="extensionForm.chargeType"
                    >
                        {{-- Leaf: selection does not load further options/fields — no under-field loader. --}}
                        <x-hrms.form-select-field
                            wireModel="extensionForm.chargeDesignationId"
                            :label="__('Designation')"
                            :required="true"
                            errorKey="extensionForm.chargeDesignationId"
                            colSpan="col-span-12"
                            :placeholder="filled($this->extensionForm['chargeType'] ?? null) ? __('Select designation') : __('Select type of charge first')"
                            :options="$this->extensionChargeDesignationOptions()"
                            :reactive="true"
                            :initialValue="$this->extensionForm['chargeDesignationId'] ?? null"
                            :disabled="! filled($this->extensionForm['chargeType'] ?? null)"
                        />
                    </div>
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Period from') }} <span class="text-danger">*</span>
                    </label>
                    <div wire:ignore>
                        <input
                            type="text"
                            value="{{ $this->extensionForm['chargePeriodFrom'] ?? '' }}"
                            x-model="chargeFrom"
                            class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodFrom') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            data-hrms-ext-field="chargeFrom"
                        />
                    </div>
                    @error('extensionForm.chargePeriodFrom')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div
                    class="{{ $twoCol }}"
                    wire:ignore
                    x-on:change="onChargePeriodChange($event)"
                >
                    <x-hrms.form-select-field
                        wireModel="extensionForm.chargePeriod"
                        :label="__('Charge Period')"
                        :required="true"
                        errorKey="extensionForm.chargePeriod"
                        colSpan="col-span-12"
                        :placeholder="__('Select Charge Period')"
                        :options="$chargePeriods"
                        :reactive="false"
                        :initialValue="$this->extensionForm['chargePeriod'] ?? null"
                    />
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Period To') }} <span class="text-danger">*</span>
                    </label>
                    <div wire:ignore>
                        <input
                            type="text"
                            value="{{ $this->extensionForm['chargePeriodTo'] ?? '' }}"
                            x-model="chargeTo"
                            class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodTo') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            data-hrms-ext-field="chargeTo"
                            title="{{ __('Auto-filled from start date + charge period; you can change it') }}"
                        />
                    </div>
                    @error('extensionForm.chargePeriodTo')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Duration') }}</label>
                    <div wire:ignore>
                        <input type="text" class="form-control w-full bg-light cursor-default" readonly placeholder="{{ __('Auto from period') }}" x-model="chargeDuration" value="{{ $this->extensionForm['chargeDuration'] ?? '' }}" />
                    </div>
                </div>
            </div>
        </div>

        @unless($suppressInlineSave)
            <div class="flex justify-end gap-2">
                @unless($isInline)
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                @endunless
                <button
                    type="button"
                    class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center hrms-lw-save-btn"
                    x-on:click="flushAndSave(); $el.classList.add('is-saving')"
                    wire:loading.attr="disabled"
                    wire:loading.class="opacity-70 cursor-wait is-saving"
                    wire:target="saveExtensionAction"
                >
                    <span class="hrms-lw-save-btn__idle">{{ __('Save record') }}</span>
                    <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                        {{ __('Saving...') }}
                    </span>
                </button>
            </div>
        @endunless
    </div>
@endif
