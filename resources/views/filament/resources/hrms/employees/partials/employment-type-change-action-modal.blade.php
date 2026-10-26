@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;

    $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
    $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
    $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
    $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
    $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
    // Project Name: Contract (PSDP) and Short Term. Contract (SPPS) has no project.
    $showProject = HrmsEmployeeForm::usesProjectDesignations($typeId);
    $canSelectDesignation = $this->employmentTypeChangeCanSelectDesignation();
    $designationLabel = $isDeputation
        ? __('Deputation against the post of')
        : __('Designation');

    $yesNoOptions = ['yes' => __('Yes'), 'no' => __('No')];
    $deputationMonthOptions = collect(range(1, 60))->mapWithKeys(fn (int $m) => [
        $m => $m.' '.($m === 1 ? __('month') : __('months')),
    ])->all();
    $contractMonthOptions = collect(range(1, 36))->mapWithKeys(fn (int $m) => [
        $m => $m.' '.($m === 1 ? __('month') : __('months')),
    ])->all();
    $resourceTermDayOptions = collect([15, 30, 45, 60, 75, 89, 90, 120, 180])->mapWithKeys(fn (int $day) => [
        $day => $day.' '.__('days'),
    ])->all();
@endphp

<div class="flex items-start justify-between gap-3 mb-4">
    <div class="min-w-0">
        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Change of Employment Type') }}</h3>
        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
    </div>
    <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}">
        <i class="ri-close-line text-xl"></i>
    </button>
</div>

<p class="text-sm text-slate-600 mb-4">
    {{ __('Current type') }}: <strong>{{ $this->employmentTypeChangeForm['currentTypeName'] ?? '—' }}</strong>
</p>

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <div class="{{ $twoCol }}">
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.employeeTypeId"
            :label="__('Type of Employment')"
            :required="true"
            errorKey="employmentTypeChangeForm.employeeTypeId"
            colSpan="col-span-12"
            :options="$this->employmentTypeChangeTypeOptions()"
            :reactive="true"
        />
        <x-hrms.field-loading-overlay wireTarget="employmentTypeChangeForm.employeeTypeId" />
    </div>

    @if($showProject)
        <div class="{{ $twoCol }}">
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="employmentTypeChangeForm.employeeTypeId"
            >
                <x-hrms.form-select-field
                    wireModel="employmentTypeChangeForm.projectId"
                    :label="__('Project Name')"
                    :required="true"
                    errorKey="employmentTypeChangeForm.projectId"
                    colSpan="col-span-12"
                    :placeholder="__('Select project')"
                    :options="$this->employmentTypeChangeProjectOptions()"
                    :reactive="true"
                />
            </div>
            <x-hrms.field-loading-overlay wireTarget="employmentTypeChangeForm.projectId" />
        </div>
    @endif

    <div class="{{ $twoCol }}">
        <div
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="employmentTypeChangeForm.employeeTypeId,employmentTypeChangeForm.projectId"
        >
            <x-hrms.form-select-field
                wireModel="employmentTypeChangeForm.designationId"
                :label="$designationLabel"
                :required="! $isResource"
                errorKey="employmentTypeChangeForm.designationId"
                colSpan="col-span-12"
                :disabled="$isResource || ! $canSelectDesignation"
                :placeholder="__('Select designation')"
                :options="$this->employmentTypeChangeDesignationOptions()"
                :reactive="true"
            />
        </div>
    </div>

    @if(! $isResource)
        <div class="{{ $twoCol }}">
            <x-reusable-text-field
                wireModel="employmentTypeChangeForm.payScaleGrade"
                :label="$isDeputation ? __('Pay Scale in NAVTTC') : __('Pay Scale Grade')"
                :readonly="true"
                colSpan="col-span-12"
                errorKey="employmentTypeChangeForm.payScaleGrade"
            />
            <x-hrms.field-loading-overlay
                wireTarget="employmentTypeChangeForm.designationId"
                :eagerSelect="false"
            />
        </div>
    @endif

    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Joining Date') }} <span class="text-danger">*</span></label>
        <input type="text" wire:model.live="employmentTypeChangeForm.joiningDate" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" />
        @error('employmentTypeChangeForm.joiningDate')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>

    @if($isRegular)
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Government Service Entry Date') }}</label>
            <input type="text" wire:model.live="employmentTypeChangeForm.governmentServiceEntryDate" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" />
            @error('employmentTypeChangeForm.governmentServiceEntryDate')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.quotaId"
            :label="__('Quota')"
            errorKey="employmentTypeChangeForm.quotaId"
            :colSpan="$twoCol"
            :options="$this->employmentTypeChangeQuotaOptions()"
        />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Previous Department') }}</label>
            <input type="text" wire:model.blur="employmentTypeChangeForm.previousDepartmentName" class="form-control w-full" />
        </div>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Previous Designation with BPS') }}</label>
            <input type="text" wire:model.blur="employmentTypeChangeForm.previousDesignationWithBps" class="form-control w-full" />
        </div>
    @endif

    @if($isRegular || $isDeputation)
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Date of Superannuation / Retirement') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['dateOfRetirement'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
    @endif

    @if($isDeputation)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.initialDeputationPeriodMonths"
            :label="__('Initial deputation period (months)')"
            :required="true"
            errorKey="employmentTypeChangeForm.initialDeputationPeriodMonths"
            :colSpan="$twoCol"
            :options="$deputationMonthOptions"
        />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Date of Completion of deputation period') }}</label>
            <input type="text" wire:model.live="employmentTypeChangeForm.deputationCompletionDate" class="form-control w-full hrms-flatpickr-date-input @error('employmentTypeChangeForm.deputationCompletionDate') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
            @error('employmentTypeChangeForm.deputationCompletionDate')
                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
            @enderror
        </div>
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.firstTimePostingInNavttc"
            :label="__('First time posting in NAVTTC')"
            :required="true"
            errorKey="employmentTypeChangeForm.firstTimePostingInNavttc"
            :colSpan="$twoCol"
            :options="$yesNoOptions"
        />
        @if(($this->employmentTypeChangeForm['firstTimePostingInNavttc'] ?? null) === 'no')
            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">{{ __('Deputation Term Number') }} <span class="text-danger">*</span></label>
                <input type="text" wire:model.blur="employmentTypeChangeForm.deputationTermNumber" class="form-control w-full" />
                @error('employmentTypeChangeForm.deputationTermNumber')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>
            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">{{ __('Deputation File No') }}</label>
                <input type="text" wire:model.blur="employmentTypeChangeForm.deputationFileNo" class="form-control w-full" />
            </div>
        @endif
    @endif

    @if($isContract)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.initialContractPeriodMonths"
            :label="__('Initial Contract Period (months)')"
            :required="true"
            errorKey="employmentTypeChangeForm.initialContractPeriodMonths"
            :colSpan="$twoCol"
            :options="$contractMonthOptions"
        />
        <div
            class="{{ $twoCol }}"
            wire:key="etc-contract-expiry-{{ ($this->employmentTypeChangeForm['joiningDate'] ?? '') }}-{{ ($this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? '') }}-{{ ($this->employmentTypeChangeForm['contractInitialExpiryDate'] ?? '') }}"
        >
            <label class="ti-form-label mb-2 block">{{ __('Contract Expiry Date') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['contractInitialExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
            <x-hrms.field-loading-overlay
                wireTarget="employmentTypeChangeForm.joiningDate,employmentTypeChangeForm.initialContractPeriodMonths"
                :eagerSelect="false"
            />
        </div>
    @endif

    @if($isResource || $isShortTerm)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.resourcePersonTermDays"
            :label="__('Term (days)')"
            :required="true"
            errorKey="employmentTypeChangeForm.resourcePersonTermDays"
            :colSpan="$twoCol"
            :options="$resourceTermDayOptions"
        />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Expiry Date') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['resourcePersonExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
    @endif
</div>

<div class="flex justify-end gap-2">
    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
    <x-reusable-livewire-save-button
        wireTarget="saveEmploymentTypeChangeAction"
        :text="__('Save record')"
        :loadingText="__('Saving...')"
        icon="ri-save-line"
    />
</div>
