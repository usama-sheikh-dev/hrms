@php
    $causeOptions = \App\Support\HrmsDeathCaseOptions::causeOptions();
    $relationOptions = \App\Support\HrmsDeathCaseOptions::nextOfKinRelationOptions();
    $causeValue = $this->deathCaseForm['causeOfDeath'] ?? null;
    $relationValue = $this->deathCaseForm['nextOfKinRelation'] ?? null;
    $epoch = (int) ($this->deathCaseFormEpoch ?? 0);
    $isEditing = filled($this->editingDeathCaseId ?? null);
    $existingDocument = $this->deathCaseExistingDocumentPath ?? null;
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                <i class="ri-arrow-left-line"></i>
            </button>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Death Case') }}</h3>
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

<h4 class="text-sm font-semibold text-slate-800 mb-3">
    {{ $isEditing ? __('Edit death case') : __('Record death case') }}
</h4>
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="death-case-form-{{ $epoch }}">
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Death') }} <span class="text-danger">*</span></label>
        <input
            type="text"
            wire:model="deathCaseForm.dateOfDeath"
            value="{{ $this->deathCaseForm['dateOfDeath'] ?? '' }}"
            class="form-control w-full hrms-flatpickr-date-input @error('deathCaseForm.dateOfDeath') border-danger @enderror"
            placeholder="dd-mm-yyyy"
            autocomplete="off"
            readonly
        />
        @error('deathCaseForm.dateOfDeath')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.placeOfDeath"
        :label="__('Place of Death')"
        errorKey="deathCaseForm.placeOfDeath"
        :placeholder="__('City / hospital / location')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}" wire:key="death-cause-{{ $epoch }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="deathCaseForm.causeOfDeath"
            :label="__('Cause of Death')"
            :required="true"
            errorKey="deathCaseForm.causeOfDeath"
            colSpan=""
            :options="$causeOptions"
            :reactive="true"
            :initialValue="$causeValue"
        />
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.deathCertificateNo"
        :label="__('Death Certificate No.')"
        errorKey="deathCaseForm.deathCertificateNo"
        :placeholder="__('Certificate / registration number')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Intimation') }}</label>
        <input
            type="text"
            wire:model="deathCaseForm.intimationDate"
            value="{{ $this->deathCaseForm['intimationDate'] ?? '' }}"
            class="form-control w-full hrms-flatpickr-date-input @error('deathCaseForm.intimationDate') border-danger @enderror"
            placeholder="dd-mm-yyyy"
            autocomplete="off"
            readonly
        />
        @error('deathCaseForm.intimationDate')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.nextOfKinName"
        :label="__('Next of Kin Name')"
        errorKey="deathCaseForm.nextOfKinName"
        :placeholder="__('Full name')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}" wire:key="death-relation-{{ $epoch }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="deathCaseForm.nextOfKinRelation"
            :label="__('Next of Kin Relation')"
            errorKey="deathCaseForm.nextOfKinRelation"
            colSpan=""
            :options="$relationOptions"
            :reactive="true"
            :initialValue="$relationValue"
        />
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.nextOfKinContact"
        :label="__('Next of Kin Contact')"
        errorKey="deathCaseForm.nextOfKinContact"
        :placeholder="__('Phone / mobile')"
        :colSpan="$twoCol"
    />
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">{{ __('Remarks') }}</label>
        <textarea
            wire:model.blur="deathCaseForm.remarks"
            rows="3"
            class="form-control w-full @error('deathCaseForm.remarks') border-danger @enderror"
            placeholder="{{ __('Additional notes') }}"
        >{{ $this->deathCaseForm['remarks'] ?? '' }}</textarea>
        @error('deathCaseForm.remarks')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-span-12 sm:col-span-6">
        @php
            $existingDocumentPath = filled($existingDocument) ? (string) $existingDocument : null;
            $existingDocumentName = $existingDocumentPath
                ? basename(str_replace('\\', '/', $existingDocumentPath))
                : null;
        @endphp

        @if($existingDocumentPath && $existingDocumentName)
            <div class="mb-2 flex flex-col gap-1.5 min-w-0">
                <label class="ti-form-label mb-0 block">{{ __('Death Certificate / Supporting Document') }}</label>
                <div class="flex items-center gap-2 flex-wrap rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        title="{{ __('View file') }}"
                        onclick="window.openMediaPreview && window.openMediaPreview(@js($existingDocumentName), @js($existingDocumentPath))"
                    >
                        <i class="ri-eye-line text-sm"></i>
                        <span>{{ __('View') }}</span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-500 mb-0">{{ __('Upload a new file below to replace it.') }}</p>
            </div>
            <x-reusable-file-upload
                wireModel="deathCaseDocumentFile"
                :label="__('Replace document')"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                maxSize="5MB"
                errorKey="deathCaseDocumentFile"
                colSpan=""
            />
        @else
            <x-reusable-file-upload
                wireModel="deathCaseDocumentFile"
                :label="__('Death Certificate / Supporting Document')"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                maxSize="5MB"
                errorKey="deathCaseDocumentFile"
                colSpan=""
            />
        @endif
    </div>
    <div class="col-span-12">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" wire:model.live="deathCaseForm.markDeceased" class="ti-form-check-input" @checked(! empty($this->deathCaseForm['markDeceased'])) />
            <span>{{ __('Mark employee as deceased (set inactive)') }}</span>
        </label>
    </div>
</div>

<div class="flex justify-end gap-2">
    @unless($inline ?? false)
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    @endunless
    <x-reusable-livewire-save-button
        wireTarget="saveDeathCaseAction"
        :text="__('Save record')"
        :loadingText="__('Saving...')"
        icon="ri-save-line"
    />
</div>
