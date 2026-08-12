@php
    use App\Support\HrmsHouseRequisitionOptions;

    $typeOfAccommodation = $this->houseRequisitionForm['typeOfAccommodation'] ?? HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT;
    $isGovt = $typeOfAccommodation === HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT;
    $isHired = $typeOfAccommodation === HrmsHouseRequisitionOptions::ACCOMMODATION_HIRED;
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                <i class="ri-arrow-left-line"></i>
            </button>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('House Requisition') }}</h3>
                <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
            </div>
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
    <x-reusable-text-field wireModel="houseRequisitionForm.payScaleGrade" :label="__('Pay Scale Grade')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.employmentType" :label="__('Employment Type')" :readonly="true" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="houseRequisitionForm.remainingPeriodOfDeputationService" :label="__('Remaining period of deputation / Service')" errorKey="houseRequisitionForm.remainingPeriodOfDeputationService" :placeholder="__('D/M/Y or remaining duration')" :colSpan="$twoCol" />
    <x-hrms.form-select-field
        wireModel="houseRequisitionForm.typeOfAccommodation"
        :label="__('Type of Accommodation')"
        :required="true"
        errorKey="houseRequisitionForm.typeOfAccommodation"
        :colSpan="$twoCol"
        :options="HrmsHouseRequisitionOptions::accommodationTypeOptions()"
    />
</div>

@if($isGovt)
    <h4 class="text-sm font-semibold text-slate-800 mb-3 border-t border-slate-100 pt-4">{{ __('In case of Government Owned') }}</h4>
    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
        <x-hrms.form-select-field
            wireModel="houseRequisitionForm.accommodationAllottedBy"
            :label="__('Accommodation allotted by')"
            :required="true"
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
    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
        <x-hrms.form-select-field
            wireModel="houseRequisitionForm.hiringType"
            :label="__('Type')"
            :required="true"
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

<div class="flex justify-end gap-2">
    @unless($inline ?? false)
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    @endunless
    <x-reusable-livewire-save-button
        wireTarget="saveHouseRequisitionAction"
        :text="__('Save')"
        :loadingText="__('Saving…')"
        icon="ri-save-line"
    />
</div>

@php
    $houseEmployee = null;
    if (method_exists($this, 'getRecord')) {
        $houseEmployee = $this->getRecord();
    }
    if (! $houseEmployee && filled($this->actionEmployeeId ?? null)) {
        $houseEmployee = \App\Models\HrmsEmployee::query()
            ->with('houseRequisitions')
            ->find((int) $this->actionEmployeeId);
    }
    if ($houseEmployee && ! $houseEmployee->relationLoaded('houseRequisitions')) {
        $houseEmployee->load('houseRequisitions');
    }
@endphp

@if($houseEmployee)
    <div class="mt-6 pt-4 border-t border-slate-200" wire:key="house-history-{{ $houseEmployee->houseRequisitions->count() }}">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Saved house requisitions') }}</h4>
        <x-hrms.employee-record-history-tables
            :employee="$houseEmployee"
            section="house_requisition"
            :always-show="true"
            :show-service-records="false"
        />
    </div>
@endif
