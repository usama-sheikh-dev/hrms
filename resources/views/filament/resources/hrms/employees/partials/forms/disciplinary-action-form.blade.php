@php
    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
    $penaltyTypeValue = $this->disciplinaryForm['penaltyType'] ?? null;
    $penaltyValue = $this->disciplinaryForm['penalty'] ?? null;
    $penaltyOptions = filled($penaltyTypeValue)
        ? \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($penaltyTypeValue)
        : [];
    $inline = $inline ?? false;
    $epoch = (int) ($this->disciplinaryFormEpoch ?? 0);
@endphp

@unless($inline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Disciplinary proceedings') }}</h3>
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

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="disciplinary-form-{{ $epoch }}">
    {{-- Cascade parent: Loading… under the field while Penalty options refresh (same UX as posting). --}}
    <div class="{{ $twoCol }}" wire:key="disciplinary-type-{{ $epoch }}">
        <x-hrms.form-select-field
            wireModel="disciplinaryForm.penaltyType"
            :label="__('Type of Penalty')"
            :required="true"
            errorKey="disciplinaryForm.penaltyType"
            colSpan=""
            :placeholder="__('Select Penalty Type')"
            :options="$penaltyTypeOptions"
            :reactive="true"
            :initialValue="$penaltyTypeValue"
        />
        <x-hrms.field-loading-overlay wireTarget="disciplinaryForm.penaltyType" />
    </div>
    <div wire:key="disciplinary-penalty-{{ $epoch }}-{{ $penaltyTypeValue ?? 'none' }}" class="{{ $twoCol }}">
        <div
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="disciplinaryForm.penaltyType"
        >
            <div wire:ignore>
                <x-hrms.form-select-field
                    wireModel="disciplinaryForm.penalty"
                    :label="__('Penalty')"
                    :required="true"
                    errorKey="disciplinaryForm.penalty"
                    colSpan="col-span-12"
                    :placeholder="__('Select Penalty')"
                    :options="$penaltyOptions"
                    :reactive="true"
                    :initialValue="$penaltyValue"
                />
            </div>
        </div>
    </div>
    <x-reusable-date-picker
        wireModel="disciplinaryForm.dateOfPenalty"
        label="Date of Penalty"
        :required="true"
        errorKey="disciplinaryForm.dateOfPenalty"
        placeholder="dd-mm-yyyy"
        maxDate="today"
        minDate=""
        :reactive="true"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="disciplinaryForm.authority"
        :label="__('Authority')"
        errorKey="disciplinaryForm.authority"
        :placeholder="__('Authority that imposed the penalty')"
        :colSpan="$twoCol"
    />
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">{{ __('Remarks') }}</label>
        <textarea
            wire:model.blur="disciplinaryForm.remarks"
            rows="3"
            class="form-control w-full @error('disciplinaryForm.remarks') border-danger @enderror"
            placeholder="{{ __('Specification (if any)') }}"
        >{{ $this->disciplinaryForm['remarks'] ?? '' }}</textarea>
        @error('disciplinaryForm.remarks')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
</div>
