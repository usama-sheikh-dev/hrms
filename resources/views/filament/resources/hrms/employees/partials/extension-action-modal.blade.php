@php
    $mode = $this->extensionForm['mode'] ?? 'unsupported';
    $chargeTypes = \App\Support\HrmsPostingChargeTypes::options();
    $chargePeriods = \App\Support\HrmsPostingChargeTypes::periodOptions();
@endphp

@unless($inline ?? false)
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
        {{ __('Extension is not applicable for :type.', ['type' => $this->extensionForm['employeeTypeName'] ?: __('this employment type')]) }}
    </div>
    <div class="flex justify-end">
        @unless($inline ?? false)
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
@endunless
    </div>
@else
    <p class="text-sm text-slate-600 mb-4">{{ __('Employment type') }}: <strong>{{ $this->extensionForm['employeeTypeName'] }}</strong></p>

    @if(in_array($mode, ['deputation', 'contract', 'fixed_term'], true))
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
            @if($mode === 'deputation')
                <x-hrms.form-select-field wireModel="extensionForm.deputationExtensionYears" :label="__('Extension period (years)')" :required="true" errorKey="extensionForm.deputationExtensionYears" :colSpan="$twoCol">
                    @for($y = 1; $y <= 5; $y++)
                        <option value="{{ $y }}">{{ $y }} {{ $y === 1 ? __('year') : __('years') }}</option>
                    @endfor
                </x-hrms.form-select-field>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                    <input type="text" wire:model="extensionForm.deputationExtendedFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                </div>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                    <input type="text" value="{{ $this->extensionForm['deputationExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
                </div>
            @elseif($mode === 'contract')
                <x-hrms.form-select-field wireModel="extensionForm.contractExtensionMonths" :label="__('Extension period (months)')" :required="true" errorKey="extensionForm.contractExtensionMonths" :colSpan="$twoCol">
                    @for($m = 1; $m <= 36; $m++)
                        <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? __('month') : __('months') }}</option>
                    @endfor
                </x-hrms.form-select-field>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                    <input type="text" wire:model="extensionForm.contractExtendedFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                </div>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                    <input type="text" value="{{ $this->extensionForm['contractExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
                </div>
            @else
                <x-hrms.form-select-field wireModel="extensionForm.resourcePersonTermDays" :label="__('Further term (days)')" :required="true" errorKey="extensionForm.resourcePersonTermDays" :colSpan="$twoCol">
                    @foreach([15, 30, 45, 60, 75, 89, 90, 120, 180] as $day)
                        <option value="{{ $day }}">{{ $day }} {{ __('days') }}</option>
                    @endforeach
                </x-hrms.form-select-field>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Extended from') }} <span class="text-danger">*</span></label>
                    <input type="text" wire:model="extensionForm.resourcePersonExtendedFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                </div>
                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">{{ __('Date of Expiry') }}</label>
                    <input type="text" value="{{ $this->extensionForm['resourcePersonExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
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
            >
                <option value="">{{ __('Select type') }}</option>
                @foreach($chargeTypes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-hrms.form-select-field>

            <x-hrms.form-select-field
                wireModel="extensionForm.chargeDesignationId"
                :label="__('Designation')"
                :required="$mode === 'charge'"
                errorKey="extensionForm.chargeDesignationId"
                :colSpan="$twoCol"
            >
                <option value="">{{ __('Select designation') }}</option>
                @foreach($this->extensionChargeDesignationOptions() as $designation)
                    <option value="{{ $designation['id'] }}">{{ $designation['name'] }}</option>
                @endforeach
            </x-hrms.form-select-field>

            <x-hrms.form-select-field
                wireModel="extensionForm.chargePeriod"
                :label="__('Charge Period')"
                :required="$mode === 'charge'"
                errorKey="extensionForm.chargePeriod"
                :colSpan="$twoCol"
            >
                <option value="">{{ __('Select period') }}</option>
                @foreach($chargePeriods as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-hrms.form-select-field>

            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">
                    {{ __('Period from') }}
                    @if($mode === 'charge')
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <input
                    type="text"
                    wire:model="extensionForm.chargePeriodFrom"
                    class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodFrom') border-danger @enderror"
                    placeholder="dd-mm-yyyy"
                    autocomplete="off"
                    readonly
                />
                @error('extensionForm.chargePeriodFrom')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">
                    {{ __('Period To') }}
                    @if($mode === 'charge')
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <input
                    type="text"
                    wire:model="extensionForm.chargePeriodTo"
                    class="form-control w-full hrms-flatpickr-date-input @error('extensionForm.chargePeriodTo') border-danger @enderror"
                    placeholder="dd-mm-yyyy"
                    autocomplete="off"
                    readonly
                />
                @error('extensionForm.chargePeriodTo')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <x-reusable-text-field
                wireModel="extensionForm.chargeDuration"
                :label="__('Duration')"
                errorKey="extensionForm.chargeDuration"
                :readonly="true"
                :placeholder="__('Auto from period')"
                :colSpan="$twoCol"
            />
        </div>
    </div>

    <div class="flex justify-end gap-2">
        @unless($inline ?? false)
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
@endunless
        <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveExtensionAction" wire:loading.attr="disabled">{{ __('Save extension') }}</button>
    </div>
@endif
