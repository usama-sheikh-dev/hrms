@php
    $mode = $this->extensionForm['mode'] ?? 'unsupported';
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $chargeTypes = \App\Support\HrmsPostingChargeTypes::options();
    $chargePeriods = \App\Support\HrmsPostingChargeTypes::periodOptions();
    $deputationYearOptions = collect(range(1, 5))->mapWithKeys(fn (int $y) => [
        $y => $y.' '.($y === 1 ? __('year') : __('years')),
    ])->all();
    $contractMonthOptions = collect(range(1, 36))->mapWithKeys(fn (int $m) => [
        $m => $m.' '.($m === 1 ? __('month') : __('months')),
    ])->all();
    $resourceTermDayOptions = collect([15, 30, 45, 60, 75, 89, 90, 120, 180])->mapWithKeys(fn (int $day) => [
        $day => $day.' '.__('days'),
    ])->all();
    $isInline = (bool) ($inline ?? false);
@endphp

@unless($isInline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
            <i class="ri-arrow-left-line"></i>
        </button>
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Extension') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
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
            <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
        @endunless
    </div>
@else
    {{-- Alpine keeps expiry/duration in sync without Livewire remorphs on date/period changes. --}}
    <div
        class="hrms-extension-form"
        x-data="hrmsExtensionFormFactory(@js([
            'mode' => $mode,
            'years' => (string) ($this->extensionForm['deputationExtensionYears'] ?? '2'),
            'months' => (string) ($this->extensionForm['contractExtensionMonths'] ?? '1'),
            'days' => (string) ($this->extensionForm['resourcePersonTermDays'] ?? '30'),
            'deputationFrom' => (string) ($this->extensionForm['deputationExtendedFrom'] ?? ''),
            'contractFrom' => (string) ($this->extensionForm['contractExtendedFrom'] ?? ''),
            'resourceFrom' => (string) ($this->extensionForm['resourcePersonExtendedFrom'] ?? ''),
            'deputationExpiry' => (string) ($this->extensionForm['deputationExpiryDate'] ?? ''),
            'contractExpiry' => (string) ($this->extensionForm['contractExpiryDate'] ?? ''),
            'resourceExpiry' => (string) ($this->extensionForm['resourcePersonExpiryDate'] ?? ''),
            'chargePeriod' => (string) ($this->extensionForm['chargePeriod'] ?? ''),
            'chargeFrom' => (string) ($this->extensionForm['chargePeriodFrom'] ?? ''),
            'chargeTo' => (string) ($this->extensionForm['chargePeriodTo'] ?? ''),
            'chargeDuration' => (string) ($this->extensionForm['chargeDuration'] ?? ''),
        ]))"
        x-on:hrms-flatpickr-change="onFlatpickrChange($event)"
    >
        <p class="text-sm text-slate-600 mb-4">{{ __('Employment type') }}: <strong>{{ $this->extensionForm['employeeTypeName'] ?? '—' }}</strong></p>

        @if(in_array($mode, ['deputation', 'contract', 'fixed_term'], true))
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                @if($mode === 'deputation')
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extension period (years)') }} <span class="text-danger">*</span></label>
                        <select
                            class="form-control w-full"
                            wire:model="extensionForm.deputationExtensionYears"
                            x-model="years"
                            x-on:change="onYearsChange()"
                        >
                            @foreach($deputationYearOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model="extensionForm.deputationExtendedFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            data-hrms-ext-field="deputationFrom"
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                        <input type="text" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" x-model="deputationExpiry" />
                        <input type="hidden" wire:model="extensionForm.deputationExpiryDate" x-bind:value="deputationExpiry" />
                    </div>
                @elseif($mode === 'contract')
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extension period (months)') }} <span class="text-danger">*</span></label>
                        <select
                            class="form-control w-full"
                            wire:model="extensionForm.contractExtensionMonths"
                            x-model="months"
                            x-on:change="onMonthsChange()"
                        >
                            @foreach($contractMonthOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model="extensionForm.contractExtendedFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            data-hrms-ext-field="contractFrom"
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                        <input type="text" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" x-model="contractExpiry" />
                        <input type="hidden" wire:model="extensionForm.contractExpiryDate" x-bind:value="contractExpiry" />
                    </div>
                @else
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Further term (days)') }} <span class="text-danger">*</span></label>
                        <select
                            class="form-control w-full"
                            wire:model="extensionForm.resourcePersonTermDays"
                            x-model="days"
                            x-on:change="onDaysChange()"
                        >
                            @foreach($resourceTermDayOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model="extensionForm.resourcePersonExtendedFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            data-hrms-ext-field="resourceFrom"
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                        <input type="text" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" x-model="resourceExpiry" />
                        <input type="hidden" wire:model="extensionForm.resourcePersonExpiryDate" x-bind:value="resourceExpiry" />
                    </div>
                @endif
            </div>
        @endif

        <div @class(['mb-4', 'border-t border-slate-100 pt-4' => in_array($mode, ['deputation', 'contract', 'fixed_term'], true)])>
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <x-hrms.form-select-field
                    wireModel="extensionForm.chargeType"
                    :label="__('Type of Charge')"
                    :required="$mode === 'charge'"
                    errorKey="extensionForm.chargeType"
                    :colSpan="$twoCol"
                    :options="$chargeTypes"
                    :reactive="true"
                    :initialValue="$this->extensionForm['chargeType'] ?? null"
                />

                {{-- Remount when charge type changes so Alpine picks up fresh designation options. --}}
                <div
                    wire:key="extension-charge-desig-{{ $this->extensionForm['chargeType'] ?? 'none' }}-{{ $this->extensionForm['chargeDesignationId'] ?? 'x' }}"
                    class="contents"
                >
                    <x-hrms.form-select-field
                        wireModel="extensionForm.chargeDesignationId"
                        :label="__('Designation')"
                        :required="$mode === 'charge'"
                        errorKey="extensionForm.chargeDesignationId"
                        :colSpan="$twoCol"
                        :placeholder="filled($this->extensionForm['chargeType'] ?? null) ? __('Select designation') : __('Select type of charge first')"
                        :options="$this->extensionChargeDesignationOptions()"
                        :reactive="true"
                        :initialValue="$this->extensionForm['chargeDesignationId'] ?? null"
                        :disabled="! filled($this->extensionForm['chargeType'] ?? null)"
                    />
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Charge Period') }}
                        @if($mode === 'charge')<span class="text-danger">*</span>@endif
                    </label>
                    <select
                        class="form-control w-full @error('extensionForm.chargePeriod') border-danger @enderror"
                        wire:model="extensionForm.chargePeriod"
                        x-model="chargePeriod"
                        x-on:change="onChargePeriodChange()"
                    >
                        <option value="">{{ __('Select Charge Period') }}</option>
                        @foreach($chargePeriods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('extensionForm.chargePeriod')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Period from') }}
                        @if($mode === 'charge')<span class="text-danger">*</span>@endif
                    </label>
                    <input
                        type="text"
                        wire:model="extensionForm.chargePeriodFrom"
                        class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodFrom') border-danger @enderror"
                        placeholder="dd-mm-yyyy"
                        autocomplete="off"
                        readonly
                        data-hrms-ext-field="chargeFrom"
                    />
                    @error('extensionForm.chargePeriodFrom')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Period To') }}
                        @if($mode === 'charge')<span class="text-danger">*</span>@endif
                    </label>
                    <input
                        type="text"
                        class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodTo') border-danger @enderror"
                        placeholder="dd-mm-yyyy"
                        autocomplete="off"
                        readonly
                        data-hrms-ext-field="chargeTo"
                        x-model="chargeTo"
                        x-on:change="syncWire('extensionForm.chargePeriodTo', chargeTo); recalcCharge()"
                    />
                    @error('extensionForm.chargePeriodTo')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Duration') }}</label>
                    <input type="text" class="form-control w-full bg-light cursor-default" readonly placeholder="{{ __('Auto from period') }}" x-model="chargeDuration" />
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            @unless($isInline)
                <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
            @endunless
            <button
                type="button"
                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
                x-on:click="flushAndSave()"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait"
                wire:target="saveExtensionAction"
            >
                <span wire:loading.remove wire:target="saveExtensionAction">{{ __('Save extension') }}</span>
                <span wire:loading wire:target="saveExtensionAction" class="inline-flex items-center">
                    <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Saving…') }}
                </span>
            </button>
        </div>
    </div>
@endif
