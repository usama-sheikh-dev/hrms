@php
    use App\Support\HrmsMedicalReimbursementOptions;

    // Dedicated module page: employee + budget context live in the ir-header.
    $compactMedicalForm = (bool) ($compactMedicalForm ?? false);
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Medical Reimbursement') }}</h3>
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

@unless($compactMedicalForm)
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Add medical reimbursement') }}</h4>
@endunless
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    @unless($compactMedicalForm)
        <x-reusable-text-field wireModel="medicalReimbursementForm.nameOfEmployee" :label="__('Name of Employee')" :readonly="true" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="medicalReimbursementForm.designation" :label="__('Designation')" :readonly="true" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="medicalReimbursementForm.payScaleGrade" :label="__('Pay Scale Grade')" :readonly="true" :colSpan="$twoCol" />
        <x-reusable-text-field wireModel="medicalReimbursementForm.employmentType" :label="__('Employment Type')" :readonly="true" :colSpan="$twoCol" />
    @endunless
    <x-reusable-text-field wireModel="medicalReimbursementForm.reimbursementAmount" :label="__('Re-imbursement Amount')" :placeholder="__('Enter reimbursement amount')" :required="true" errorKey="medicalReimbursementForm.reimbursementAmount" type="number" :colSpan="$twoCol" />
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Latter') }}</label>
        <input
            type="text"
            wire:model.live="medicalReimbursementForm.dateOfLatter"
            class="form-control w-full hrms-flatpickr-date-input"
            placeholder="dd-mm-yyyy"
            autocomplete="off"
            readonly
        />
    </div>
    <x-hrms.form-select-field
        wireModel="medicalReimbursementForm.natureOfTreatment"
        :label="__('Nature of Treatment')"
        :placeholder="__('Select Treatment Nature')"
        :required="true"
        errorKey="medicalReimbursementForm.natureOfTreatment"
        :colSpan="$twoCol"
        :options="HrmsMedicalReimbursementOptions::natureOfTreatmentOptions()"
    />
</div>

@unless($compactMedicalForm)
    @php
        $medicalBudget = $this->medicalBudgetStatus ?? [];
        $twoColBudget = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    @endphp

    <h4 class="text-sm font-semibold text-slate-800 mb-3 border-t border-slate-100 pt-4">
        {{ __('Budget Status') }}
        @if(filled($medicalBudget['startDate'] ?? null) || filled($medicalBudget['endDate'] ?? null))
            <span class="font-normal text-slate-500">
                · {{ $medicalBudget['startDate'] ?? '—' }} – {{ $medicalBudget['endDate'] ?? '—' }}
            </span>
        @endif
    </h4>
    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
        <x-reusable-text-field
            wireModel="medicalBudgetStatus.amount"
            :label="__('Budget allocated')"
            :readonly="true"
            :colSpan="$twoColBudget"
        />
        <x-reusable-text-field
            wireModel="medicalBudgetStatus.reappropriation"
            :label="__('Reappropriation')"
            :readonly="true"
            :colSpan="$twoColBudget"
        />
        <x-reusable-text-field
            wireModel="medicalBudgetStatus.expenditure"
            :label="__('Expenditure')"
            :readonly="true"
            :colSpan="$twoColBudget"
        />
        <x-reusable-text-field
            wireModel="medicalBudgetStatus.balance"
            :label="__('Balance')"
            :readonly="true"
            :colSpan="$twoColBudget"
        />
    </div>
@endunless

@unless($suppressInlineSave ?? false)
    <div class="flex justify-end gap-2">
        @unless($inline ?? false)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal">
                <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
            </button>
        @endunless
        <x-reusable-livewire-save-button
            wireTarget="saveMedicalReimbursementAction"
            :text="__('Save record')"
            :loadingText="__('Saving...')"
            icon="ri-save-line"
        />
    </div>
@endunless
