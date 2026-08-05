@php
    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
    $penaltyTypeValue = $this->disciplinaryForm['penaltyType'] ?? null;
    $penaltyValue = $this->disciplinaryForm['penalty'] ?? null;
    $penaltyOptions = \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($penaltyTypeValue);
    $inline = $inline ?? false;
    $epoch = (int) ($this->disciplinaryFormEpoch ?? 0);
    $isEditing = filled($this->editingDisciplinaryId ?? null);
@endphp

@unless($inline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                <i class="ri-arrow-left-line"></i>
            </button>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Disciplinary proceedings') }}</h3>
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

@if($inline)
    <h4 class="text-sm font-semibold text-slate-800 mb-3">
        {{ $isEditing ? __('Edit disciplinary proceeding') : __('Record disciplinary proceeding') }}
    </h4>
@endif

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="disciplinary-form-{{ $epoch }}">
    <div class="{{ $twoCol }}" wire:key="disciplinary-type-{{ $epoch }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="disciplinaryForm.penaltyType"
            :label="__('Type of Penalty')"
            :required="true"
            errorKey="disciplinaryForm.penaltyType"
            colSpan=""
            :placeholder="__('Select type')"
            :options="$penaltyTypeOptions"
            :reactive="true"
            :initialValue="$penaltyTypeValue"
        />
    </div>
    <div wire:key="disciplinary-penalty-{{ $epoch }}-{{ $penaltyTypeValue ?? 'none' }}" class="{{ $twoCol }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="disciplinaryForm.penalty"
            :label="__('Penalty')"
            :required="true"
            errorKey="disciplinaryForm.penalty"
            colSpan="col-span-12"
            :placeholder="__('Select penalty')"
            :options="$penaltyOptions"
            :reactive="true"
            :initialValue="$penaltyValue"
        />
        <p class="text-xs text-slate-500 mt-1 mb-0">{{ __('Choose a penalty after selecting Major or Minor.') }}</p>
    </div>
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Penalty') }} <span class="text-danger">*</span></label>
        <input
            type="text"
            wire:model="disciplinaryForm.dateOfPenalty"
            value="{{ $this->disciplinaryForm['dateOfPenalty'] ?? '' }}"
            class="form-control w-full hrms-flatpickr-date-input @error('disciplinaryForm.dateOfPenalty') border-danger @enderror"
            placeholder="dd-mm-yyyy"
            autocomplete="off"
            readonly
        />
        @error('disciplinaryForm.dateOfPenalty')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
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
