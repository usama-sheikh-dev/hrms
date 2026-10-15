@php
    use App\Support\HrmsHouseRequisitionOptions;

    $typeOfAccommodation = $this->houseRequisitionForm['typeOfAccommodation'] ?? '';
    $isGovt = filled($typeOfAccommodation)
        && HrmsHouseRequisitionOptions::isGovernmentOwned(is_string($typeOfAccommodation) ? $typeOfAccommodation : null);
    $isHired = filled($typeOfAccommodation)
        && HrmsHouseRequisitionOptions::isHired(is_string($typeOfAccommodation) ? $typeOfAccommodation : null);
    $houseBudget = $this->houseBudgetStatus ?? [];
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('House Requisition') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button
            type="button"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
            wire:click="closeEmployeeActionModal"
            title="{{ __('Close') }}"
            aria-label="{{ __('Close') }}"
        >
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

<h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Add house requisition') }}</h4>
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <x-reusable-text-field wireModel="houseRequisitionForm.nameOfEmployee" :label="__('Name of Employee')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.designation" :label="__('Designation')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.payScaleGrade" :label="__('Pay Scale')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.employmentType" :label="__('Employment Type')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.remainingPeriodOfDeputationService" :label="__('Remaining period of deputation / Service')" errorKey="houseRequisitionForm.remainingPeriodOfDeputationService" :placeholder="__('D/M/Y')" :colSpan="$twoCol" />
    <div class="{{ $twoCol }}">
        <x-hrms.form-select-field
            wireModel="houseRequisitionForm.typeOfAccommodation"
            :label="__('Type of Accommodation')"
            :required="true"
            :reactive="true"
            errorKey="houseRequisitionForm.typeOfAccommodation"
            colSpan="col-span-12"
            :options="HrmsHouseRequisitionOptions::accommodationTypeOptions()"
        />
        <x-hrms.field-loading-overlay wireTarget="houseRequisitionForm.typeOfAccommodation" />
    </div>
</div>

@if($isGovt)
    <h4 class="text-sm font-semibold text-slate-800 mb-3 border-t border-slate-100 pt-4">{{ __('In case of Government Owned') }}</h4>
    <div
        class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
        wire:key="house-govt-fields"
        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
        wire:target="houseRequisitionForm.typeOfAccommodation"
    >
        <x-hrms.form-select-field
            wireModel="houseRequisitionForm.accommodationAllottedBy"
            :label="__('Accommodation allotted by')"
            :required="true"
            :reactive="true"
            errorKey="houseRequisitionForm.accommodationAllottedBy"
            :colSpan="$twoCol"
            :options="HrmsHouseRequisitionOptions::allottedByOptions()"
        />
        <x-reusable-text-field wireModel="houseRequisitionForm.allottedAccommodationAddress" :label="__('Allotted accommodation Address')" errorKey="houseRequisitionForm.allottedAccommodationAddress" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="houseRequisitionForm.standardRentRatePerMonth" :label="__('Standard Rent rate (Per month)')" errorKey="houseRequisitionForm.standardRentRatePerMonth" type="number" :colSpan="$twoCol" />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Paid from (date)') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.paidFromDate"
                class="form-control w-full hrms-flatpickr-date-input"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
        </div>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Paid To (date)') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.paidToDate"
                class="form-control w-full hrms-flatpickr-date-input @error('houseRequisitionForm.paidToDate') border-danger @enderror"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
            <p class="text-[11px] text-slate-500 mt-1 mb-0">{{ __('Notification before one month') }}</p>
            @error('houseRequisitionForm.paidToDate')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
        <x-reusable-text-field wireModel="houseRequisitionForm.standardRentPaidPeriod" :label="__('Standard Rent paid period')" errorKey="houseRequisitionForm.standardRentPaidPeriod" :colSpan="$twoCol" />
    </div>
@endif

@if($isHired)
    <h4 class="text-sm font-semibold text-slate-800 mb-3 border-t border-slate-100 pt-4">{{ __('In case of Hiring') }}</h4>
    <div
        class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
        wire:key="house-hired-fields"
        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
        wire:target="houseRequisitionForm.typeOfAccommodation"
    >
        <x-hrms.form-select-field
            wireModel="houseRequisitionForm.hiringType"
            :label="__('Type')"
            :required="true"
            :reactive="true"
            errorKey="houseRequisitionForm.hiringType"
            :colSpan="$twoCol"
            :options="HrmsHouseRequisitionOptions::hiringTypeOptions()"
        />
        <x-reusable-text-field wireModel="houseRequisitionForm.nameOfOwner" :label="__('Name of Owner')" errorKey="houseRequisitionForm.nameOfOwner" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="houseRequisitionForm.hiredHouseAddress" :label="__('Hired house Address')" errorKey="houseRequisitionForm.hiredHouseAddress" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="houseRequisitionForm.periodOfLeaseAgreementYears" :label="__('Period of Lease agreement (Years)')" errorKey="houseRequisitionForm.periodOfLeaseAgreementYears" type="number" :colSpan="$twoCol" />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Start date of Lease agreement') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.startDateOfLeaseAgreement"
                class="form-control w-full hrms-flatpickr-date-input"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
        </div>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('End date of Lease agreement') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.endDateOfLeaseAgreement"
                class="form-control w-full hrms-flatpickr-date-input @error('houseRequisitionForm.endDateOfLeaseAgreement') border-danger @enderror"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
            <p class="text-[11px] text-slate-500 mt-1 mb-0">{{ __('Notification before one month') }}</p>
            @error('houseRequisitionForm.endDateOfLeaseAgreement')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
        <x-reusable-text-field wireModel="houseRequisitionForm.hiringRate" :label="__('Hiring Rate')" errorKey="houseRequisitionForm.hiringRate" type="number" :colSpan="$twoCol" />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Paid from') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.hiringPaidFromDate"
                class="form-control w-full hrms-flatpickr-date-input"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
        </div>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Paid To') }}</label>
            <input
                type="text"
                wire:model.live="houseRequisitionForm.hiringPaidToDate"
                class="form-control w-full hrms-flatpickr-date-input @error('houseRequisitionForm.hiringPaidToDate') border-danger @enderror"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
            @error('houseRequisitionForm.hiringPaidToDate')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
        <x-reusable-text-field wireModel="houseRequisitionForm.amountPaidForThePeriod" :label="__('Amount paid for the period')" errorKey="houseRequisitionForm.amountPaidForThePeriod" type="number" :colSpan="$twoCol" />
    </div>
@endif

<h4 class="text-sm font-semibold text-slate-800 mb-3 border-t border-slate-100 pt-4">
    {{ __('Budget Status') }}
    @if(filled($houseBudget['startDate'] ?? null) || filled($houseBudget['endDate'] ?? null))
        <span class="font-normal text-slate-500">
            · {{ $houseBudget['startDate'] ?? '—' }} – {{ $houseBudget['endDate'] ?? '—' }}
        </span>
    @endif
</h4>
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <x-reusable-text-field
        wireModel="houseBudgetStatus.amount"
        :label="__('Budget allocated for the FY')"
        :readonly="true"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="houseBudgetStatus.reappropriation"
        :label="__('Reappropriation')"
        :readonly="true"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="houseBudgetStatus.expenditure"
        :label="__('Expenditure')"
        :readonly="true"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="houseBudgetStatus.balance"
        :label="__('Balance')"
        :readonly="true"
        :colSpan="$twoCol"
    />
</div>

@unless($suppressInlineSave ?? false)
    <div class="flex justify-end gap-2">
        @unless($inline ?? false)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
        @endunless
        <x-reusable-livewire-save-button
            wireTarget="saveHouseRequisitionAction"
            :text="__('Save record')"
            :loadingText="__('Saving...')"
            icon="ri-save-line"
        />
    </div>
@endunless
