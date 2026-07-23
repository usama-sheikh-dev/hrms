@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;

    $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
    $scheme = $this->employmentTypeChangeForm['contractScheme'] ?? null;
    $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
    $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
    $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
    $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
    $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $scheme);
    $showProject = $isPsdp || $isShortTerm;
    $canSelectDesignation = $this->employmentTypeChangeCanSelectDesignation();
    $designationLabel = $isDeputation
        ? __('Deputation against the post of')
        : __('Designation');
@endphp

<div class="flex items-start justify-between gap-3 mb-4">
    <div class="flex items-center gap-2 min-w-0">
        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
            <i class="ri-arrow-left-line"></i>
        </button>
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Change of Employment Type') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
    </div>
    <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}">
        <i class="ri-close-line text-xl"></i>
    </button>
</div>

<p class="text-sm text-slate-600 mb-4">
    {{ __('Current type') }}: <strong>{{ $this->employmentTypeChangeForm['currentTypeName'] ?? '—' }}</strong>
</p>

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <x-hrms.form-select-field
        wireModel="employmentTypeChangeForm.employeeTypeId"
        :label="__('Type of Employment')"
        :required="true"
        errorKey="employmentTypeChangeForm.employeeTypeId"
        :colSpan="$twoCol"
    >
        <option value="">{{ __('Select type of employment') }}</option>
        @foreach($this->employmentTypeChangeTypeOptions() as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </x-hrms.form-select-field>

    @if($isContract)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.contractScheme"
            :label="__('Contract Type')"
            :required="true"
            errorKey="employmentTypeChangeForm.contractScheme"
            :colSpan="$twoCol"
        >
            <option value="">{{ __('Select contract type') }}</option>
            <option value="psdp">{{ __('Project Pay Scales (Under PSDP)') }}</option>
            <option value="spps">{{ __('Special Professional Pay Scales') }}</option>
        </x-hrms.form-select-field>
    @endif

    @if($showProject)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.positionProjectId"
            :label="__('Project Name')"
            :required="true"
            errorKey="employmentTypeChangeForm.positionProjectId"
            :colSpan="$twoCol"
        >
            <option value="">{{ __('Select project') }}</option>
            @foreach($this->employmentTypeChangeProjectOptions() as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-hrms.form-select-field>
    @endif

    <x-hrms.form-select-field
        wireModel="employmentTypeChangeForm.designationId"
        :label="$designationLabel"
        :required="! $isResource"
        errorKey="employmentTypeChangeForm.designationId"
        :colSpan="$twoCol"
        @disabled($isResource || ! $canSelectDesignation)
    >
        <option value="">{{ __('Select designation') }}</option>
        @foreach($this->employmentTypeChangeDesignationOptions() as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </x-hrms.form-select-field>

    @if(! $isResource)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.payScaleId"
            :label="__('Pay Scale')"
            :required="$isRegular || $isContract || $isDeputation || $isShortTerm"
            errorKey="employmentTypeChangeForm.payScaleId"
            :colSpan="$twoCol"
            @disabled(! filled($this->employmentTypeChangeForm['designationId'] ?? null))
        >
            <option value="">{{ __('Auto from designation') }}</option>
            @foreach($this->employmentTypeChangePayScaleOptions() as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-hrms.form-select-field>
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
        >
            <option value="">{{ __('Select quota') }}</option>
            @foreach($this->employmentTypeChangeQuotaOptions() as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-hrms.form-select-field>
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
            <label class="ti-form-label mb-2 block">{{ __('Date of Retirement') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['dateOfRetirement'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
    @endif

    @if($isDeputation)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.initialDeputationPeriodYears"
            :label="__('Initial Deputation Period (years)')"
            :required="true"
            errorKey="employmentTypeChangeForm.initialDeputationPeriodYears"
            :colSpan="$twoCol"
        >
            @for($y = 1; $y <= 5; $y++)
                <option value="{{ $y }}">{{ $y }} {{ $y === 1 ? __('year') : __('years') }}</option>
            @endfor
        </x-hrms.form-select-field>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Deputation Completion Date') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['deputationCompletionDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.firstTimePostingInNavttc"
            :label="__('First time posting in NAVTTC')"
            :required="true"
            errorKey="employmentTypeChangeForm.firstTimePostingInNavttc"
            :colSpan="$twoCol"
        >
            <option value="">{{ __('Select') }}</option>
            <option value="yes">{{ __('Yes') }}</option>
            <option value="no">{{ __('No') }}</option>
        </x-hrms.form-select-field>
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
        >
            @for($m = 1; $m <= 36; $m++)
                <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? __('month') : __('months') }}</option>
            @endfor
        </x-hrms.form-select-field>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Contract Expiry Date') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['contractInitialExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
    @endif

    @if($isResource || $isShortTerm)
        <x-hrms.form-select-field
            wireModel="employmentTypeChangeForm.resourcePersonTermDays"
            :label="__('Term (days)')"
            :required="true"
            errorKey="employmentTypeChangeForm.resourcePersonTermDays"
            :colSpan="$twoCol"
        >
            @foreach([15, 30, 45, 60, 75, 89, 90, 120, 180] as $day)
                <option value="{{ $day }}">{{ $day }} {{ __('days') }}</option>
            @endforeach
        </x-hrms.form-select-field>
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Expiry Date') }}</label>
            <input type="text" value="{{ $this->employmentTypeChangeForm['resourcePersonExpiryDate'] ?? '' }}" class="form-control w-full bg-light cursor-default" readonly placeholder="dd-mm-yyyy" />
        </div>
    @endif
</div>

<div class="flex justify-end gap-2">
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveEmploymentTypeChangeAction" wire:loading.attr="disabled">
        {{ __('Save employment type') }}
    </button>
</div>
