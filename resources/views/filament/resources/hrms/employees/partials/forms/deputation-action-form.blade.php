
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOffice"
                        :label="__('Parent Office')"
                        :required="true"
                        errorKey="deputationForm.parentOffice"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOfficeDesignation"
                        :label="__('Designation in parent office')"
                        :required="true"
                        errorKey="deputationForm.parentOfficeDesignation"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOfficePayScale"
                        :label="__('Pay scale in parent office')"
                        errorKey="deputationForm.parentOfficePayScale"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.occupationalGroupCtp"
                        :label="__('Occupational Group & CTP (if any)')"
                        errorKey="deputationForm.occupationalGroupCtp"
                        :colSpan="$twoCol"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Entry into Government Service') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfEntryIntoGovtService" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfEntryIntoGovtService') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfEntryIntoGovtService')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Superannuation / Retirement') }}</label>
                        <input type="text" wire:model.live="deputationForm.dateOfSuperannuation" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <x-reusable-text-field
                        wireModel=""
                        :label="__('Initial deputation period (in years)')"
                        :required="true"
                        errorKey="deputationForm.initialDeputationPeriodYears"
                        :colSpan="$twoCol"
                        type="number"
                        :min="1"
                        :max="10"
                        :step="1"
                        placeholder="e.g. 3"
                        wire:model.live="deputationForm.initialDeputationPeriodYears"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of joining in NAVTTC') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfJoiningInNavttc" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfJoiningInNavttc') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfJoiningInNavttc')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Completion of deputation period') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.defer="deputationForm.dateOfCompletionOfDeputation" class="form-control w-full bg-slate-50 @error('deputationForm.dateOfCompletionOfDeputation') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfCompletionOfDeputation')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.deputationAgainstDesignationId"
                        :label="__('Deputation against the post of')"
                        :required="true"
                        errorKey="deputationForm.deputationAgainstDesignationId"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select designation') }}</option>
                        @foreach($this->deputationDesignationOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.payScaleInNavttc"
                        :label="__('Pay Scale in NAVTTC')"
                        errorKey="deputationForm.payScaleInNavttc"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select pay scale') }}</option>
                        @foreach(\App\Support\HrmsPayScaleGrades::selectOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.firstTimePostingInNavttc"
                        :label="__('Whether it is first time posting in NAVTTC?')"
                        :required="true"
                        errorKey="deputationForm.firstTimePostingInNavttc"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select') }}</option>
                        @foreach(\App\Models\HrmsDeputation::firstTimeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    @if(($this->deputationForm['firstTimePostingInNavttc'] ?? null) === 'no')
                        <x-hrms.form-select-field
                            wireModel="deputationForm.deputationTermNumber"
                            :label="__('If No (Term: 2nd, 3rd..)')"
                            :required="true"
                            errorKey="deputationForm.deputationTermNumber"
                            :colSpan="$twoCol"
                        >
                            <option value="">{{ __('Select term') }}</option>
                            @foreach(\App\Models\HrmsDeputation::termOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-hrms.form-select-field>
                        <x-reusable-text-field
                            wireModel="deputationForm.deputationFileNo"
                            :label="__('File No.')"
                            :required="true"
                            errorKey="deputationForm.deputationFileNo"
                            :colSpan="$twoCol"
                        />
                    @endif
                    <x-reusable-text-field
                        wireModel=""
                        :label="__('Extension for further period of')"
                        errorKey="deputationForm.extensionFurtherPeriodYears"
                        :colSpan="$twoCol"
                        type="number"
                        :min="1"
                        :max="10"
                        :step="1"
                        placeholder="e.g. 2"
                        wire:model.live="deputationForm.extensionFurtherPeriodYears"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extended with effect from') }}</label>
                        <input type="text" wire:model.live="deputationForm.extendedWithEffectFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Expiry of deputation period') }}</label>
                        <input type="text" wire:model.live="deputationForm.dateOfExpiryOfDeputation" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfExpiryOfDeputation') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfExpiryOfDeputation')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
