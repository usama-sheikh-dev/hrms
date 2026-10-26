@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
    use App\Models\Province;
    use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $provinceId = $this->data['domicileProvinceId'] ?? null;
    $maritalStatus = $this->data['maritalStatus'] ?? null;
    $spouseInService = $this->data['spouseInService'] ?? null;
    $dualNationality = $this->data['dualNationality'] ?? null;

    $provinceOptions = once(fn () => Province::query()->orderBy('provinceName')->pluck('provinceName', 'provinceId'));
    $districtOptions = HrmsEmployeeForm::domicileDistrictOptions($provinceId);
    $maritalOptions = HrmsEmployeeForm::maritalStatusOptions();
    $yesNoOptions = HrmsEmployeeForm::yesNoOptions();
    $genderOptions = HrmsEmployeeForm::genderOptions();
    $bloodGroupOptions = [
        'A+' => 'A+', 'A-' => 'A-',
        'B+' => 'B+', 'B-' => 'B-',
        'AB+' => 'AB+', 'AB-' => 'AB-',
        'O+' => 'O+', 'O-' => 'O-',
    ];

    $isCreate = $this instanceof CreateHrmsEmployee;
@endphp

{{-- Stable grid — never remount the whole block on field changes (that steals focus / wipes typing). --}}
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full hrms-personal-information-fields">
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
        wireModel="data.empNumber"
        label="File Number"
        :required="true"
        errorKey="data.empNumber"
        placeholder="{{ $isCreate ? 'Enter file number' : '' }}"
        :maxlength="50"
        :colSpan="$twoCol"
        :readonly="! $isCreate"
    />

    <x-reusable-text-field
        wireModel="data.bioEmpId"
        label="Employee ID"
        :required="true"
        errorKey="data.bioEmpId"
        placeholder="{{ $isCreate ? 'Enter Employee ID' : '' }}"
        :maxlength="50"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.fatherName"
        label="Father's Name"
        errorKey="data.fatherName"
        placeholder="e.g. Muhammad Khan"
        :maxlength="150"
        :colSpan="$twoCol"
    />

    <div class="{{ $twoCol }}">
        <x-hrms.form-select-field
            wireModel="data.maritalStatus"
            label="Marital Status"
            :required="true"
            errorKey="data.maritalStatus"
            colSpan="col-span-12"
            placeholder="Select marital status"
            :options="$maritalOptions"
            :reactive="true"
            :initialValue="$maritalStatus"
        />
        {{-- Loader only for Married (reveals spouse fields); Single is inert. --}}
        <x-hrms.field-loading-overlay wireTarget="data.maritalStatus" :onlyValues="['married']" />
    </div>

    @if($maritalStatus === 'married')
        <div wire:key="spouse-block" class="contents">
            <x-reusable-text-field
                wireModel="data.spouseName"
                label="Spouse Name"
                errorKey="data.spouseName"
                placeholder="e.g. Ayesha Khan"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <div class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="data.spouseInService"
                    label="Whether Spouse Is In-Service?"
                    errorKey="data.spouseInService"
                    colSpan="col-span-12"
                    placeholder="Select spouse in-service status"
                    :options="$yesNoOptions"
                    :reactive="true"
                    :initialValue="$spouseInService"
                />
                {{-- Loader only for Yes (reveals department); No is inert. --}}
                <x-hrms.field-loading-overlay wireTarget="data.spouseInService" :onlyValues="['yes']" />
            </div>

            @if($spouseInService === 'yes')
                <x-reusable-text-field
                    wireModel="data.spouseDepartment"
                    label="Name of Department with City"
                    :required="true"
                    errorKey="data.spouseDepartment"
                    placeholder="e.g. Finance Department, Islamabad"
                    :maxlength="250"
                    :colSpan="$twoCol"
                />
            @endif
        </div>
    @endif

    <x-reusable-text-field
        wireModel="data.email"
        label="Personal Email Address"
        :required="true"
        errorKey="data.email"
        type="email"
        placeholder="name@gmail.com"
        :maxlength="150"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.officialEmail"
        label="Official Email Address (If any)"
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
        label="Office Phone Number (If any)"
        errorKey="data.officePhone"
        type="telephone"
        :colSpan="$twoCol"
    />

    <x-reusable-contact-number
        wireModel="data.emergencyContactNumber"
        label="Emergency Contact Number"
        :required="true"
        errorKey="data.emergencyContactNumber"
        type="mobile"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.emergencyContactName"
        label="Emergency Contact Name"
        errorKey="data.emergencyContactName"
        placeholder="e.g. Muhammad Khan"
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

    <div class="{{ $twoCol }}">
        <x-hrms.form-select-field
            wireModel="data.dualNationality"
            label="Dual Nationality"
            errorKey="data.dualNationality"
            colSpan="col-span-12"
            placeholder="Select dual nationality"
            :options="$yesNoOptions"
            :reactive="true"
            :initialValue="$dualNationality"
        />
        {{-- Loader only for Yes (reveals Name of the Country); No is inert — no Loading…. --}}
        <x-hrms.field-loading-overlay wireTarget="data.dualNationality" :onlyValues="['yes']" />
    </div>

    @if($dualNationality === 'yes')
        <div wire:key="dual-nationality-country-{{ (string) ($dualNationality ?? '') }}" class="{{ $twoCol }}">
            <x-reusable-text-field
                wireModel="data.dualNationalityCountry"
                label="Name of the Country"
                :required="true"
                errorKey="data.dualNationalityCountry"
                placeholder="e.g. United Kingdom"
                :maxlength="100"
                colSpan="col-span-12"
            />
        </div>
    @endif

    <x-reusable-cnic-field
        wireModel="data.cnic"
        label="CNIC Number"
        :required="true"
        errorKey="data.cnic"
        storeFormat="formatted"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.passportNo"
        label="Passport Number"
        errorKey="data.passportNo"
        placeholder="e.g. AB1234567"
        :maxlength="50"
        :colSpan="$twoCol"
        autocomplete="off"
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

    <div class="{{ $twoCol }}">
        <x-hrms.form-select-field
            wireModel="data.domicileProvinceId"
            label="Domicile Province"
            :required="true"
            errorKey="data.domicileProvinceId"
            colSpan="col-span-12"
            placeholder="Select province"
            :options="$provinceOptions"
            :reactive="true"
            :initialValue="$provinceId"
        />
        <x-hrms.field-loading-overlay wireTarget="data.domicileProvinceId" />
    </div>

    <div
        wire:key="domicile-district-{{ (string) ($provinceId ?? 'none') }}"
        class="{{ $twoCol }}"
        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
        wire:target="data.domicileProvinceId"
    >
        <x-hrms.form-select-field
            wireModel="data.domicileDistrictId"
            label="Domicile District"
            errorKey="data.domicileDistrictId"
            colSpan="col-span-12"
            :placeholder="filled($provinceId) ? 'Select district' : 'Select province first'"
            :disabled="! filled($provinceId)"
            :options="$districtOptions"
            :reactive="false"
            :initialValue="$this->data['domicileDistrictId'] ?? null"
        />
    </div>

    <x-reusable-text-field
        wireModel="data.placeOfBirth"
        label="Place of Birth"
        errorKey="data.placeOfBirth"
        placeholder="e.g. Lahore"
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
        :reactive="false"
        :initialValue="$this->data['gender'] ?? null"
    />

    <x-hrms.form-select-field
        wireModel="data.bloodGroup"
        label="Blood Group"
        :required="true"
        errorKey="data.bloodGroup"
        :colSpan="$twoCol"
        placeholder="Select blood group"
        :options="$bloodGroupOptions"
        :reactive="false"
        :initialValue="$this->data['bloodGroup'] ?? null"
    />

    <div class="{{ $twoCol }}">
        @include('filament.resources.hrms.employees.partials.profile-photo-upload')
    </div>

    <x-reusable-text-field
        wireModel="data.chronicDisease"
        label="Chronic Disease (If any)"
        errorKey="data.chronicDisease"
        placeholder="e.g. Diabetes, Hypertension"
        :maxlength="255"
        :colSpan="$twoCol"
    />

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
        placeholder="e.g. NBP, Blue Area Branch"
        :maxlength="255"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.accountNumberIban"
        label="Account Number (IBAN)"
        errorKey="data.accountNumberIban"
        placeholder="e.g. PK36SCBL0000001123456702"
        :maxlength="50"
        :colSpan="$twoCol"
    />

    <x-reusable-text-field
        wireModel="data.accountTitle"
        label="Title of Account"
        errorKey="data.accountTitle"
        placeholder="e.g. Ali Khan"
        :maxlength="150"
        :colSpan="$twoCol"
    />

    @if(! $isCreate)
        @include('filament.resources.hrms.employees.partials.family-members-personal-section')

        <x-form-action-row
            wrapper-class="col-span-full flex flex-col items-end gap-2 mt-2 pt-3 border-t border-slate-100 relative z-30 hrms-emp-section-save w-full min-w-0"
            show-when="getMissingFieldLabels().length > 0"
            labels-expr="getMissingFieldLabels().join(', ')"
        >
            <button
                type="submit"
                wire:key="save-personal-information-btn"
                class="ti-btn ti-btn-primary inline-flex items-center justify-center hrms-lw-save-btn min-h-[2.25rem]"
                onclick="this.classList.add('is-saving')"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait is-saving"
                wire:target="savePersonalInformation"
                x-bind:disabled="!isFormValid"
                x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
            >
                <span class="hrms-lw-save-btn__idle inline-flex items-center">
                    <i class="ri-save-line me-1"></i>{{ __('Save record') }}
                </span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>
                    <span>{{ __('Saving...') }}</span>
                </span>
            </button>
        </x-form-action-row>
    @endif
</div>
