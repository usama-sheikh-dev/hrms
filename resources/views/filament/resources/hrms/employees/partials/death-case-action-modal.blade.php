@php
    $causeOptions = \App\Support\HrmsDeathCaseOptions::causeOptions();
    $relationOptions = \App\Support\HrmsDeathCaseOptions::nextOfKinRelationOptions();
@endphp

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

@if(count($this->existingDeathCases) > 0)
    <div class="mb-4 rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ti-custom-table mb-0 w-full min-w-[720px]">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Date of Death') }}</th>
                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Cause') }}</th>
                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Place') }}</th>
                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Certificate No.') }}</th>
                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Next of Kin') }}</th>
                        <th class="px-3 py-2 text-end text-xs font-semibold text-slate-700 w-12"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->existingDeathCases as $case)
                        <tr class="border-t border-slate-100" wire:key="existing-death-case-{{ $case['id'] }}">
                            <td class="px-3 py-2 text-sm text-slate-800">{{ $case['dateOfDeath'] }}</td>
                            <td class="px-3 py-2 text-sm text-slate-600">{{ $case['causeOfDeath'] }}</td>
                            <td class="px-3 py-2 text-sm text-slate-600">{{ $case['placeOfDeath'] }}</td>
                            <td class="px-3 py-2 text-sm text-slate-600">{{ $case['deathCertificateNo'] }}</td>
                            <td class="px-3 py-2 text-sm text-slate-600">
                                {{ $case['nextOfKinName'] }}
                                @if(($case['nextOfKinRelation'] ?? '—') !== '—')
                                    <span class="text-slate-400">({{ $case['nextOfKinRelation'] }})</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-end">
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                    wire:click="deleteDeathCaseAction({{ $case['id'] }})"
                                    wire:loading.attr="disabled"
                                    title="{{ __('Remove') }}"
                                >
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Record death case') }}</h4>
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Death') }} <span class="text-danger">*</span></label>
        <input type="date" wire:model.live="deathCaseForm.dateOfDeath" class="form-control w-full @error('deathCaseForm.dateOfDeath') border-danger @enderror" />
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
    <x-hrms.form-select-field
        wireModel="deathCaseForm.causeOfDeath"
        :label="__('Cause of Death')"
        :required="true"
        errorKey="deathCaseForm.causeOfDeath"
        :colSpan="$twoCol"
    >
        <option value="">{{ __('Select cause') }}</option>
        @foreach($causeOptions as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </x-hrms.form-select-field>
    <x-reusable-text-field
        wireModel="deathCaseForm.deathCertificateNo"
        :label="__('Death Certificate No.')"
        errorKey="deathCaseForm.deathCertificateNo"
        :placeholder="__('Certificate / registration number')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Intimation') }}</label>
        <input type="date" wire:model.live="deathCaseForm.intimationDate" class="form-control w-full @error('deathCaseForm.intimationDate') border-danger @enderror" />
        @error('deathCaseForm.intimationDate')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.caseReference"
        :label="__('Case / File Reference')"
        errorKey="deathCaseForm.caseReference"
        :placeholder="__('Office file or case number')"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="deathCaseForm.nextOfKinName"
        :label="__('Next of Kin Name')"
        errorKey="deathCaseForm.nextOfKinName"
        :placeholder="__('Full name')"
        :colSpan="$twoCol"
    />
    <x-hrms.form-select-field
        wireModel="deathCaseForm.nextOfKinRelation"
        :label="__('Next of Kin Relation')"
        errorKey="deathCaseForm.nextOfKinRelation"
        :colSpan="$twoCol"
    >
        <option value="">{{ __('Select relation') }}</option>
        @foreach($relationOptions as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </x-hrms.form-select-field>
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
        ></textarea>
        @error('deathCaseForm.remarks')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-span-12 sm:col-span-6">
        <x-reusable-file-upload
            wireModel="deathCaseDocumentFile"
            :label="__('Death Certificate / Supporting Document')"
            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
            maxSize="5MB"
            errorKey="deathCaseDocumentFile"
            colSpan=""
        />
    </div>
    <div class="col-span-12">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" wire:model.live="deathCaseForm.markDeceased" class="ti-form-check-input" />
            <span>{{ __('Mark employee as deceased (set inactive)') }}</span>
        </label>
    </div>
</div>

<div class="flex justify-end gap-2">
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDeathCaseAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
</div>
