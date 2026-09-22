@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
    use App\Models\HrmsDeputation;
    use App\Models\HrmsDesignation;
    use App\Models\HrmsProject;
    use App\Models\HrmsQuota;
    use App\Support\HrmsAdPortalAccess;
    use App\Support\HrmsPayScaleGrades;
    use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';

    $typeId = $this->data['employeeTypeId'] ?? null;
    $scheme = $this->data['contractScheme'] ?? null;
    $firstTimePosting = $this->data['firstTimePostingInNavttc'] ?? null;
    $designationId = $this->data['designationId'] ?? null;

    $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
    $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
    $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
    $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
    $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $scheme);
    $isSpps = HrmsEmployeeForm::isContractSpps($typeId, $scheme);
    $showProject = $isPsdp || $isShortTerm;
    $showEmploymentFields = $isRegular || $isContract || $isResource || $isShortTerm;

    $canSelectDesignation = match (true) {
        $isResource => filled($typeId),
        $isShortTerm => filled($this->data['projectId'] ?? null),
        $isRegular => filled($typeId),
        $isContract => HrmsEmployeeForm::canSelectContractDesignation(fn (string $key) => $this->data[$key] ?? null),
        default => false,
    };

    $designationLabel = __('Designation');
    $payScaleLabel = __('Pay Scale Grade');

    $designationPlaceholder = filled($designationId)
        ? __('Select designation')
        : (
            $isShortTerm && ! filled($this->data['projectId'] ?? null)
                ? __('Select project first')
                : ($isContract && $isPsdp && ! filled($this->data['projectId'] ?? null)
                    ? __('Select project first')
                    : (! filled($typeId) ? __('Select type of employment first') : __('Select designation')))
        );

    $employmentTypeOptions = HrmsAdPortalAccess::employmentTypeSelectOptions();
    $quotaOptions = HrmsQuota::selectOptions();
    $projectOptions = HrmsProject::selectOptionsForEmployeeType($typeId);
    $designationOptions = HrmsDesignation::selectOptionsForEmployeeType(
        $typeId,
        $this->data['projectId'] ?? null,
        $isSpps || $isResource,
    );
    $deputationDesignationOptions = HrmsDesignation::selectOptionsForEmployeeType($typeId, null, false);
    $yesNoOptions = HrmsDeputation::firstTimeOptions();
    $deputationYearOptions = HrmsDeputation::yearOptions(5);
    $deputationTermOptions = HrmsDeputation::termOptions();
    $payScaleOptions = HrmsPayScaleGrades::selectOptions();
    $contractMonthOptions = HrmsEmployeeForm::monthPeriodOptions(36);

    $isCreate = $this instanceof CreateHrmsEmployee;
@endphp

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full hrms-employment-detail-fields">
    <x-hrms.form-select-field
        wireModel="data.employeeTypeId"
        label="Type of Employment"
        :required="true"
        errorKey="data.employeeTypeId"
        :colSpan="$twoCol"
        placeholder="Select type of employment"
        :options="$employmentTypeOptions"
        :reactive="true"
        :initialValue="$typeId"
    />

    @if($showProject)
        <x-hrms.form-select-field
            wireModel="data.projectId"
            label="Project Name"
            :required="true"
            errorKey="data.projectId"
            :colSpan="$twoCol"
            placeholder="Select project"
            :options="$projectOptions"
            :reactive="true"
            :initialValue="$this->data['projectId'] ?? null"
        />
    @endif

    {{-- Deputation: same fields as Actions → More → Deputation --}}
    @if($isDeputation)
        <x-reusable-text-field
            wireModel="data.previousDepartmentName"
            label="Parent Office"
            :required="true"
            errorKey="data.previousDepartmentName"
            placeholder="Enter parent office"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDesignationWithBps"
            label="Designation in parent office"
            :required="true"
            errorKey="data.previousDesignationWithBps"
            placeholder="Enter designation in parent office"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.parentOfficePayScale"
            label="Pay scale in parent office"
            errorKey="data.parentOfficePayScale"
            placeholder="e.g. BPS-17"
            :maxlength="100"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.occupationalGroupCtp"
            label="Occupational Group & CTP (If any)"
            errorKey="data.occupationalGroupCtp"
            placeholder="Enter occupational group / CTP"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.governmentServiceEntryDate"
            label="Date of Entry into Government Service"
            :required="true"
            errorKey="data.governmentServiceEntryDate"
            maxDate="today"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.dateOfRetirement"
            label="Date of Superannuation / Retirement"
            errorKey="data.dateOfRetirement"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-hrms.form-select-field
            wireModel="data.initialDeputationPeriodYears"
            label="Initial deputation period (in years)"
            :required="true"
            errorKey="data.initialDeputationPeriodYears"
            :colSpan="$twoCol"
            placeholder="Select period"
            :options="$deputationYearOptions"
            :reactive="true"
            :initialValue="$this->data['initialDeputationPeriodYears'] ?? null"
        />

        <x-reusable-date-picker
            wireModel="data.joiningDate"
            label="Date of joining in NAVTTC"
            :required="true"
            errorKey="data.joiningDate"
            maxDate="today"
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.deputationCompletionDate"
            label="Date of Completion of deputation period"
            errorKey="data.deputationCompletionDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :colSpan="$twoCol"
        />

        <div wire:key="deputation-designation-{{ $typeId }}" class="{{ $twoCol }}">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                label="Deputation against the post of"
                :required="true"
                errorKey="data.designationId"
                colSpan="col-span-12"
                placeholder="Select designation"
                :options="$deputationDesignationOptions"
                :reactive="true"
                :initialValue="$designationId"
            />
        </div>

        <x-hrms.form-select-field
            wireModel="data.payScaleGrade"
            label="Pay Scale in NAVTTC"
            :required="true"
            errorKey="data.payScaleGrade"
            :colSpan="$twoCol"
            placeholder="Select pay scale"
            :options="$payScaleOptions"
            :initialValue="$this->data['payScaleGrade'] ?? null"
        />

        <x-hrms.form-select-field
            wireModel="data.firstTimePostingInNavttc"
            label="Whether it is first time posting in NAVTTC?"
            :required="true"
            errorKey="data.firstTimePostingInNavttc"
            :colSpan="$twoCol"
            placeholder="Select"
            :options="$yesNoOptions"
            :reactive="true"
            :initialValue="$firstTimePosting"
        />

        @if($firstTimePosting === 'no')
            <x-hrms.form-select-field
                wireModel="data.deputationTermNumber"
                label="If No (Term: 2nd, 3rd..)"
                :required="true"
                errorKey="data.deputationTermNumber"
                :colSpan="$twoCol"
                placeholder="Select term"
                :options="$deputationTermOptions"
                :initialValue="$this->data['deputationTermNumber'] ?? null"
            />

            <x-reusable-text-field
                wireModel="data.deputationFileNo"
                label="File No."
                :required="true"
                errorKey="data.deputationFileNo"
                placeholder="Enter file number"
                :maxlength="100"
                :colSpan="$twoCol"
            />
        @endif

        <x-reusable-text-field
            wireModel="data.deputationExtensionYears"
            label="Extension for further period of"
            errorKey="data.deputationExtensionYears"
            type="number"
            :min="1"
            :max="10"
            :step="1"
            placeholder="e.g. 2"
            :colSpan="$twoCol"
            modelModifier="live"
        />

        <x-reusable-date-picker
            wireModel="data.deputationExtendedFrom"
            label="Extended with effect from"
            errorKey="data.deputationExtendedFrom"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.deputationExpiryDate"
            label="Date of Expiry of deputation period"
            errorKey="data.deputationExpiryDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :colSpan="$twoCol"
        />

        @if($isCreate && $this->createOrgPlacementVisible())
            @include('filament.resources.hrms.employees.partials.create-org-placement-fields', [
                'twoCol' => $twoCol,
            ])
        @endif
    @endif

    @if($showEmploymentFields)
        <div wire:key="designation-{{ md5(($typeId ?? '').'|'.($this->data['projectId'] ?? '').'|'.($scheme ?? '')) }}" class="{{ $twoCol }}">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="$designationLabel"
                :required="true"
                errorKey="data.designationId"
                colSpan="col-span-12"
                :placeholder="$designationPlaceholder"
                :disabled="! $canSelectDesignation"
                :options="$designationOptions"
                :reactive="true"
                :initialValue="$designationId"
            />
        </div>
    @endif

    @if($isCreate && $this->createOrgPlacementVisible())
        @include('filament.resources.hrms.employees.partials.create-org-placement-fields', [
            'twoCol' => $twoCol,
        ])
    @endif

    @if($isRegular)
        <x-reusable-date-picker
            wireModel="data.governmentServiceEntryDate"
            label="Date of Entry into Government Service"
            :required="true"
            errorKey="data.governmentServiceEntryDate"
            maxDate="today"
            :colSpan="$twoCol"
        />
    @endif

    @if($showEmploymentFields)
        <x-reusable-date-picker
            wireModel="data.joiningDate"
            label="Date of joining in NAVTTC"
            :required="true"
            errorKey="data.joiningDate"
            maxDate="today"
            :reactive="true"
            :colSpan="$twoCol"
        />
    @endif

    @if($showEmploymentFields && ! $isResource)
        <x-reusable-text-field
            wireModel="data.payScaleGrade"
            :label="$payScaleLabel"
            :required="true"
            errorKey="data.payScaleGrade"
            :placeholder="filled($designationId) ? 'From designation' : 'Select designation first'"
            :readonly="true"
            :colSpan="$twoCol"
        />
    @endif

    @if($isRegular)
        <x-hrms.form-select-field
            wireModel="data.quotaId"
            label="Quota"
            :required="true"
            errorKey="data.quotaId"
            :colSpan="$twoCol"
            placeholder="Select quota"
            :options="$quotaOptions"
            :initialValue="$this->data['quotaId'] ?? null"
        />

        <x-reusable-date-picker
            wireModel="data.dateOfRetirement"
            label="Date of Superannuation / Retirement"
            errorKey="data.dateOfRetirement"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDepartmentName"
            label="Previous Department Name (In case of through proper channel appointment)"
            errorKey="data.previousDepartmentName"
            placeholder="Enter previous department name"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDesignationWithBps"
            label="Designation in previous department with BPS"
            errorKey="data.previousDesignationWithBps"
            placeholder="e.g. Assistant Director (BPS-17)"
            :maxlength="255"
            :colSpan="$twoCol"
        />
    @endif

    @if($isContract)
        <x-hrms.form-select-field
            wireModel="data.initialContractPeriodMonths"
            :label="$isSpps ? __('Contract period') : __('Initial Contract period (in months)')"
            :required="true"
            errorKey="data.initialContractPeriodMonths"
            :colSpan="$twoCol"
            placeholder="Select period"
            :options="$contractMonthOptions"
            :reactive="true"
            :initialValue="$this->data['initialContractPeriodMonths'] ?? null"
        />

        <x-reusable-text-field
            wireModel="data.contractInitialExpiryDate"
            :label="$isSpps ? __('Date of Contract Expiry') : __('Date of initial Contract Expiry')"
            errorKey="data.contractInitialExpiryDate"
            placeholder="dd-mm-yyyy"
            :readonly="true"
            :colSpan="$twoCol"
        />
    @endif

    @if($isResource || $isShortTerm)
        <x-reusable-text-field
            wireModel="data.resourcePersonTermDays"
            label="Duration (days)"
            :required="true"
            errorKey="data.resourcePersonTermDays"
            type="number"
            :readonly="true"
            :colSpan="$twoCol"
        />

        <div wire:key="rp-expiry-{{ ($this->data['joiningDate'] ?? '') }}-{{ ($this->data['resourcePersonTermDays'] ?? '') }}-{{ ($this->data['resourcePersonExpiryDate'] ?? '') }}" class="{{ $twoCol }}">
            <x-reusable-date-picker
                wireModel="data.resourcePersonExpiryDate"
                label="Date of Expiry"
                errorKey="data.resourcePersonExpiryDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :reactive="true"
                colSpan="col-span-12"
            />
        </div>
    @endif

    @if(! $isCreate)
        <div class="col-span-full flex justify-end gap-2 mt-2 pt-3 border-t border-slate-100 relative z-30 hrms-emp-section-save">
            <button
                type="submit"
                wire:key="save-employment-detail-btn"
                class="ti-btn ti-btn-primary inline-flex items-center justify-center hrms-lw-save-btn"
                onclick="this.classList.add('is-saving')"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait is-saving"
                wire:target="saveEmploymentDetail"
            >
                <span class="hrms-lw-save-btn__idle inline-flex items-center">
                    <i class="ri-save-line me-1"></i>{{ __('Save record') }}
                </span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    {{ __('Saving...') }}
                </span>
            </button>
        </div>
    @endif
</div>
