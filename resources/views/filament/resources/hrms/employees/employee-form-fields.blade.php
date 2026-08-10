@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
    use App\Models\HrmsDesignation;
    use App\Models\HrmsProject;
    use App\Models\HrmsQuota;
    use App\Models\Province;
    use App\Support\HrmsAdPortalAccess;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';

    $typeId = $this->data['employeeTypeId'] ?? null;
    $scheme = $this->data['contractScheme'] ?? null;
    $provinceId = $this->data['domicileProvinceId'] ?? null;
    $maritalStatus = $this->data['maritalStatus'] ?? null;
    $spouseInService = $this->data['spouseInService'] ?? null;
    $dualNationality = $this->data['dualNationality'] ?? null;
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
    $showEmploymentFields = $isRegular || $isDeputation || $isContract || $isResource || $isShortTerm;

    $canSelectDesignation = match (true) {
        $isResource => filled($typeId),
        $isShortTerm => filled($this->data['projectId'] ?? null),
        $isRegular, $isDeputation => filled($typeId),
        $isContract => HrmsEmployeeForm::canSelectContractDesignation(fn (string $key) => $this->data[$key] ?? null),
        default => false,
    };

    $designationLabel = $isDeputation
        ? __('Deputation against the post of')
        : __('Designation');

    $payScaleLabel = $isDeputation
        ? __('Pay Scale Grade in NAVTTC')
        : __('Pay Scale Grade');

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
    $provinceOptions = Province::query()->orderBy('provinceName')->pluck('provinceName', 'provinceId');
    $districtOptions = HrmsEmployeeForm::domicileDistrictOptions($provinceId);
    $quotaOptions = HrmsQuota::selectOptions();
    $projectOptions = HrmsProject::selectOptionsForEmployeeType($typeId);
    $designationOptions = HrmsDesignation::selectOptionsForEmployeeType(
        $typeId,
        $this->data['projectId'] ?? null,
        $isSpps || $isResource,
    );

    $maritalOptions = HrmsEmployeeForm::maritalStatusOptions();
    $yesNoOptions = HrmsEmployeeForm::yesNoOptions();
    $genderOptions = [
        'male' => 'Male',
        'female' => 'Female',
        'other' => 'Other',
    ];
    $bloodGroupOptions = [
        'A+' => 'A+', 'A-' => 'A-',
        'B+' => 'B+', 'B-' => 'B-',
        'AB+' => 'AB+', 'AB-' => 'AB-',
        'O+' => 'O+', 'O-' => 'O-',
    ];
    $deputationYearOptions = [
        1 => '1 year', 2 => '2 years', 3 => '3 years', 4 => '4 years', 5 => '5 years',
    ];
    $deputationTermOptions = [
        '2nd' => '2nd', '3rd' => '3rd', '4th' => '4th', '5th' => '5th',
    ];
    $contractMonthOptions = HrmsEmployeeForm::monthPeriodOptions(36);
@endphp

{{-- Personal information --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Personal information') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="data.fullName"
                label="Full Name"
                :required="true"
                errorKey="data.fullName"
                placeholder="e.g. Ali Khan"
                :maxlength="50"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.fatherName"
                label="Father's name"
                errorKey="data.fatherName"
                placeholder="e.g. Muhammad Khan"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.maritalStatus"
                label="Marital status"
                :required="true"
                errorKey="data.maritalStatus"
                :colSpan="$twoCol"
                placeholder="Select marital status"
                :options="$maritalOptions"
                :reactive="true"
            />

            @if($maritalStatus === 'married')
                <x-reusable-text-field
                    wireModel="data.spouseName"
                    label="Spouse Name"
                    errorKey="data.spouseName"
                    :maxlength="150"
                    :colSpan="$twoCol"
                />

                    <x-hrms.form-select-field
                        wireModel="data.spouseInService"
                        label="Whether spouse is in-service?"
                        errorKey="data.spouseInService"
                        :colSpan="$twoCol"
                        placeholder="Select spouse in-service status"
                        :options="$yesNoOptions"
                        :reactive="true"
                    />

                @if($spouseInService === 'yes')
                    <x-reusable-text-field
                        wireModel="data.spouseDepartment"
                        label="Name of department with city"
                        :required="true"
                        errorKey="data.spouseDepartment"
                        placeholder="e.g. Finance Department, Islamabad"
                        :maxlength="250"
                        :colSpan="$twoCol"
                    />
                @endif
            @endif

            <x-reusable-text-field
                wireModel="data.email"
                label="Email Address (Personal)"
                :required="true"
                errorKey="data.email"
                type="email"
                placeholder="name@navttc.gov.pk"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.officialEmail"
                label="Email Address (Official) (If any)"
                errorKey="data.officialEmail"
                type="email"
                placeholder="name@navttc.gov.pk"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-reusable-contact-number
                wireModel="data.phone"
                label="Mobile Number"
                :required="true"
                errorKey="data.phone"
                type="mobile"
                :colSpan="$twoCol"
            />

            <x-reusable-contact-number
                wireModel="data.officePhone"
                label="Office Phone No. (If any)"
                errorKey="data.officePhone"
                type="telephone"
                :colSpan="$twoCol"
            />

            <x-reusable-contact-number
                wireModel="data.emergencyContactNumber"
                label="Emergency contact number"
                :required="true"
                errorKey="data.emergencyContactNumber"
                type="mobile"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.emergencyContactName"
                label="Name of the person to contact in case of emergency"
                errorKey="data.emergencyContactName"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.emergencyContactRelationship"
                label="Relationship"
                errorKey="data.emergencyContactRelationship"
                placeholder="e.g. Father, Spouse, Sibling"
                :maxlength="100"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.dualNationality"
                label="Dual Nationality"
                errorKey="data.dualNationality"
                :colSpan="$twoCol"
                placeholder="Select dual nationality"
                :options="$yesNoOptions"
                :reactive="true"
            />

            @if($dualNationality === 'yes')
                <x-reusable-text-field
                    wireModel="data.dualNationalityCountry"
                    label="Name of the Country"
                    :required="true"
                    errorKey="data.dualNationalityCountry"
                    placeholder="e.g. United Kingdom"
                    :maxlength="100"
                    :colSpan="$twoCol"
                />
            @endif

            <x-reusable-cnic-field
                wireModel="data.cnic"
                label="CNIC No."
                :required="true"
                errorKey="data.cnic"
                storeFormat="formatted"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.passportNo"
                label="Passport No. (Optional)"
                errorKey="data.passportNo"
                :maxlength="50"
                :colSpan="$twoCol"
            />

            <x-reusable-date-picker
                wireModel="data.dateOfBirth"
                label="Date of Birth"
                :required="true"
                errorKey="data.dateOfBirth"
                maxDate="today"
                :reactive="true"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.domicileProvinceId"
                label="Domicile (Province)"
                :required="true"
                errorKey="data.domicileProvinceId"
                :colSpan="$twoCol"
                placeholder="Select province"
                :options="$provinceOptions"
                :reactive="true"
            />

            <div wire:key="domicile-district-{{ md5((string) ($provinceId ?? '')) }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="data.domicileDistrictId"
                    label="Domicile (District)"
                    errorKey="data.domicileDistrictId"
                    colSpan="col-span-12"
                    :placeholder="filled($provinceId) ? 'Select district' : 'Select province first'"
                    :disabled="! filled($provinceId)"
                    :options="$districtOptions"
                />
            </div>

            <x-reusable-text-field
                wireModel="data.placeOfBirth"
                label="Place of Birth"
                errorKey="data.placeOfBirth"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.gender"
                label="Gender"
                :required="true"
                errorKey="data.gender"
                :colSpan="$twoCol"
                placeholder="Select gender"
                :options="$genderOptions"
            />

            <x-hrms.form-select-field
                wireModel="data.bloodGroup"
                label="Blood group"
                :required="true"
                errorKey="data.bloodGroup"
                :colSpan="$twoCol"
                placeholder="Select blood group"
                :options="$bloodGroupOptions"
            />

            <div class="{{ $twoCol }}">
                @include('filament.resources.hrms.employees.partials.profile-photo-upload')
            </div>

            <div class="col-span-12 grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <x-hrms.form-textarea-field
                    wireModel="data.address"
                    label="Residential/Postal Address"
                    :required="true"
                    errorKey="data.address"
                    placeholder="Street, city, province"
                    :rows="3"
                    :colSpan="$twoCol"
                />

                <x-hrms.form-textarea-field
                    wireModel="data.permanentAddress"
                    label="Permanent Address"
                    errorKey="data.permanentAddress"
                    placeholder="Street, city, province"
                    :rows="3"
                    :colSpan="$twoCol"
                />
            </div>

            <x-reusable-text-field
                wireModel="data.bankBranchName"
                label="Bank / Branch Name"
                errorKey="data.bankBranchName"
                :maxlength="255"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.accountNumberIban"
                label="Account Number (IBAN)"
                errorKey="data.accountNumberIban"
                :maxlength="50"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.accountTitle"
                label="Title of Account"
                errorKey="data.accountTitle"
                :maxlength="150"
                :colSpan="$twoCol"
            />
        </div>

        @include('filament.resources.hrms.employees.partials.family-members-personal-section')
    </div>
</div>

{{-- Employment Detail --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Employment Detail') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-hrms.form-select-field
                wireModel="data.employeeTypeId"
                label="Type of Employment"
                :required="true"
                errorKey="data.employeeTypeId"
                :colSpan="$twoCol"
                placeholder="Select type of employment"
                :options="$employmentTypeOptions"
                :reactive="true"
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
                />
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
                    />
                </div>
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
                />
            @endif

            @if($isRegular || $isDeputation)
                <x-reusable-date-picker
                    wireModel="data.dateOfRetirement"
                    label="Date of Superannuation / Retirement"
                    errorKey="data.dateOfRetirement"
                    placeholder="dd-mm-yyyy"
                    maxDate=""
                    minDate=""
                    :colSpan="$twoCol"
                />
            @endif

            @if($isRegular)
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

            @if($isDeputation)
                <x-hrms.form-select-field
                    wireModel="data.initialDeputationPeriodYears"
                    label="Initial deputation period (in years)"
                    :required="true"
                    errorKey="data.initialDeputationPeriodYears"
                    :colSpan="$twoCol"
                    placeholder="Select period"
                    :options="$deputationYearOptions"
                    :reactive="true"
                />

                <x-reusable-text-field
                    wireModel="data.deputationCompletionDate"
                    label="Date of Completion of deputation period"
                    errorKey="data.deputationCompletionDate"
                    placeholder="dd-mm-yyyy"
                    :readonly="true"
                    :colSpan="$twoCol"
                />

                <x-hrms.form-select-field
                    wireModel="data.firstTimePostingInNavttc"
                    label="Whether it is first time posting in NAVTTC?"
                    :required="true"
                    errorKey="data.firstTimePostingInNavttc"
                    :colSpan="$twoCol"
                    placeholder="Select first time posting in NAVTTC"
                    :options="$yesNoOptions"
                    :reactive="true"
                />

                @if($firstTimePosting === 'no')
                    <x-hrms.form-select-field
                        wireModel="data.deputationTermNumber"
                        label="Term"
                        :required="true"
                        errorKey="data.deputationTermNumber"
                        :colSpan="$twoCol"
                        placeholder="Select term"
                        :options="$deputationTermOptions"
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

                <x-reusable-date-picker
                    wireModel="data.resourcePersonExpiryDate"
                    label="Date of Expiry"
                    errorKey="data.resourcePersonExpiryDate"
                    placeholder="dd-mm-yyyy"
                    maxDate=""
                    minDate=""
                    :colSpan="$twoCol"
                />
            @endif
        </div>
    </div>

    {{-- Same footer placement as deputy-directors / org-unit create (inside .box as .box-footer) --}}
    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
        show-when="getMissingFieldLabels().length > 0"
        labels-expr="getMissingFieldLabels().join(', ')"
    >
        <a href="{{ $listUrl ?? '#' }}"
           class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
            <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button
            type="submit"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            wire:loading.attr="disabled"
            wire:target="create"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="create" class="inline-flex items-center">
                <i class="ri-save-line me-1"></i>Save
            </span>
            <span wire:loading wire:target="create" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>Saving...
            </span>
        </button>
    </x-form-action-row>
</div>
