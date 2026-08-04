@php
                    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
                    $penaltyOptions = \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($this->disciplinaryForm['penaltyType'] ?? null);
                @endphp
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

                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-hrms.form-select-field
                        wireModel="disciplinaryForm.penaltyType"
                        :label="__('Type of Penalty')"
                        :required="true"
                        errorKey="disciplinaryForm.penaltyType"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select type') }}</option>
                        @foreach($penaltyTypeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="disciplinaryForm.penalty"
                        :label="__('Penalty')"
                        :required="true"
                        errorKey="disciplinaryForm.penalty"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select penalty') }}</option>
                        @foreach($penaltyOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Penalty') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model.live="disciplinaryForm.dateOfPenalty"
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
                    <x-hrms.form-textarea-field
                        wireModel="disciplinaryForm.remarks"
                        :label="__('Remarks')"
                        errorKey="disciplinaryForm.remarks"
                        :placeholder="__('Specification (if any)')"
                        :rows="3"
                        colSpan="col-span-12"
                    />
                </div>
