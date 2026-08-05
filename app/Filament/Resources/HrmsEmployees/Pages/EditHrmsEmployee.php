<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeActionModals;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeePersonalInfoRules;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use App\Support\HrmsEmployeeTypeTerms;
use Livewire\WithFileUploads;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsEmployee extends EditRecord
{
    use AppliesHrmsEmployeeTypeTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeActionModals;
    use ManagesHrmsEmployeeFamilyMembers;
    use ManagesHrmsEmployeePendingDocuments;
    use ManagesHrmsEmployeeServiceRecords;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.edit-hrms-employee';

    public string $alertType = '';

    public string $alertMessage = '';

    /**
     * Modules whose forms have been lazy-initialized (avoids rendering empty form arrays).
     *
     * @var array<string, bool>
     */
    public array $readyModules = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->getRecord()->loadMissing(HrmsEmployeeViewData::relations());

        $this->employeeModulesInline = true;
        $employeeId = (int) $this->getRecord()->getKey();

        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $this->hydrateFamilyMembersFromEmployee($record);
        }

        // Do NOT hydrate every module form on mount — that makes every Livewire request
        // (including Save personal) huge/slow so the Save button appears dead.
        // Module forms initialize on first panel open via ensureModuleFormReady().
        if ($this->prepareEmployeeActionModal($employeeId)) {
            $this->activeEmployeeActionModal = null;
        }

        // Always land on Edit with panels collapsed (SPA / wire:ignore can otherwise restore open state).
        $this->js('window.dispatchEvent(new CustomEvent("hrms-employee-panels-close"))');
    }

    /**
     * Lazy-load one module form when its accordion is first opened (Alpine already opened the panel).
     */
    public function ensureModuleFormReady(string $moduleKey): void
    {
        if (($this->readyModules[$moduleKey] ?? false) === true) {
            $this->js('window.initHrmsFlatpickrDates?.(document)');

            return;
        }

        $employeeId = (int) $this->getRecord()->getKey();
        $this->actionEmployeeId = $employeeId;
        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $this->actionEmployeeLabel = trim($record->full_name.($record->employeeCode ? ' · '.$record->employeeCode : ''));
        }

        match ($moduleKey) {
            'posting' => $this->initializePostingForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'extension' => $this->initializeExtensionForm(),
            'transfer' => $this->initializeTransferForm(),
            'death_case' => $this->initializeDeathCaseForm(),
            'disciplinary' => $this->initializeDisciplinaryForm(),
            'deputation' => $this->initializeDeputationForm(),
            'education' => $this->initializeEducationForm(),
            'education_training' => $this->initializeTrainingForm(),
            'documents' => $this->initializeDocumentsForm(),
            'house_requisition' => $this->initializeHouseRequisitionForm(),
            'medical_reimbursement' => $this->initializeMedicalReimbursementForm(),
            default => null,
        };

        $this->readyModules[$moduleKey] = true;
        $this->activeEmployeeActionModal = null;
        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public function openEmployeeModuleAction(string $action): void
    {
        $employeeId = (int) $this->getRecord()->getKey();

        if (! $this->prepareEmployeeActionModal($employeeId)) {
            if (filled($this->alertMessage)) {
                Notification::make()
                    ->danger()
                    ->title($this->alertMessage)
                    ->send();
            }

            return;
        }

        $this->selectEmployeeMoreAction($action);
    }

    public function refreshEmployeeModulesAfterAction(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        $record->unsetRelations();
        $record->load(HrmsEmployeeViewData::relations());
    }

    public function clearAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    /** Used by <x-alert> auto-dismiss / close button (kept for shared alert component callers). */
    public function closeAlert(): void
    {
        $this->clearAlert();
    }

    /**
     * Edit Employee uses Filament toast only (no page banner). Other pages keep x-alert banners.
     */
    protected function notifyEditToast(string $status, string $title, ?string $body = null, ?int $seconds = null): void
    {
        $this->clearAlert();

        $notification = Notification::make()->title($title);

        if (filled($body)) {
            $notification->body($body);
        }

        match ($status) {
            'success' => $notification->success()->seconds($seconds ?? 6),
            'warning' => $notification->warning()->seconds($seconds ?? 8),
            'danger', 'error' => $notification->danger()->seconds($seconds ?? 8),
            default => $notification->seconds($seconds ?? 6),
        };

        $notification->send();
    }

    /**
     * Human-readable labels for `data.*` validation (no "data." prefix in error messages).
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return array_merge([
            'data.fullName' => __('Full Name'),
            'data.fatherName' => __("Father's name"),
            'data.maritalStatus' => __('Marital status'),
            'data.spouseName' => __('Spouse Name'),
            'data.spouseInService' => __('Whether spouse is in-service'),
            'data.spouseDepartment' => __('Name of department with city'),
            'data.email' => __('Email Address (Personal)'),
            'data.officialEmail' => __('Email Address (Official)'),
            'data.phone' => __('Mobile Number'),
            'data.officePhone' => __('Office Phone No.'),
            'data.emergencyContactNumber' => __('Emergency contact number'),
            'data.emergencyContactName' => __('Emergency contact name'),
            'data.emergencyContactRelationship' => __('Relationship'),
            'data.dualNationality' => __('Dual Nationality'),
            'data.dualNationalityCountry' => __('Name of the Country'),
            'data.cnic' => __('CNIC No.'),
            'data.passportNo' => __('Passport No.'),
            'data.dateOfBirth' => __('Date of Birth'),
            'data.domicileProvinceId' => __('Domicile (Province)'),
            'data.domicileDistrictId' => __('Domicile (District)'),
            'data.placeOfBirth' => __('Place of Birth'),
            'data.gender' => __('Gender'),
            'data.bloodGroup' => __('Blood group'),
            'data.profilePhoto' => __('Profile photo'),
            'data.chronicDisease' => __('Chronic Disease'),
            'data.address' => __('Residential/Postal Address'),
            'data.permanentAddress' => __('Permanent Address'),
            'data.bankBranchName' => __('Bank / Branch Name'),
            'data.accountNumberIban' => __('Account Number (IBAN)'),
            'data.accountTitle' => __('Title of Account'),
            'data.employeeTypeId' => __('Type of Employment'),
            'data.projectId' => __('Project Name'),
            'data.designationId' => __('Designation'),
            'data.payScaleGrade' => __('Pay Scale Grade'),
            'data.joiningDate' => __('Joining Date'),
            'data.governmentServiceEntryDate' => __('Date of Entry into Government Service'),
            'data.quotaId' => __('Quota'),
            'data.initialDeputationPeriodYears' => __('Initial deputation period'),
            'data.firstTimePostingInNavttc' => __('First time posting in NAVTTC'),
            'data.deputationTermNumber' => __('Deputation term'),
            'data.deputationFileNo' => __('File No.'),
            'data.initialContractPeriodMonths' => __('Initial contract period'),
            'data.contractScheme' => __('Contract scheme'),
        ], $this->employeeModuleValidationAttributes());
    }

    /**
     * Clean labels for nested module form fields (avoids "extension form.charge period").
     *
     * @return array<string, string>
     */
    protected function employeeModuleValidationAttributes(): array
    {
        return [
            // Extension
            'extensionForm.deputationExtensionYears' => __('Extension period (years)'),
            'extensionForm.deputationExtendedFrom' => __('Extended from'),
            'extensionForm.deputationExpiryDate' => __('Date of Expiry'),
            'extensionForm.contractExtensionMonths' => __('Extension period (months)'),
            'extensionForm.contractExtendedFrom' => __('Extended from'),
            'extensionForm.contractExpiryDate' => __('Date of Expiry'),
            'extensionForm.resourcePersonTermDays' => __('Further term (days)'),
            'extensionForm.resourcePersonExtendedFrom' => __('Extended from'),
            'extensionForm.resourcePersonExpiryDate' => __('Date of Expiry'),
            'extensionForm.chargeType' => __('Type of Charge'),
            'extensionForm.chargeDesignationId' => __('Designation'),
            'extensionForm.chargePeriod' => __('Charge Period'),
            'extensionForm.chargePeriodFrom' => __('Period from'),
            'extensionForm.chargePeriodTo' => __('Period To'),
            'extensionForm.chargeDuration' => __('Duration'),

            // Posting
            'postingForm.employeeTypeId' => __('Type of Employment'),
            'postingForm.projectId' => __('Project'),
            'postingForm.designationId' => __('Designation'),
            'postingForm.officeScope' => __('Office Type / Place of Posting'),
            'postingForm.orgRegionalOfficeId' => __('Regional Office'),
            'postingForm.orgSubOfficeId' => __('Sub Office'),
            'postingForm.orgWingId' => __('Wing'),
            'postingForm.orgSectionId' => __('Section'),
            'postingForm.orgSubSection1Id' => __('Sub Section 1'),
            'postingForm.orgSubSection2Id' => __('Sub Section 2'),
            'postingForm.dateFrom' => __('Period From'),
            'postingForm.dateTo' => __('Period To'),
            'postingForm.duration' => __('Duration'),
            'postingForm.timeScaleEnabled' => __('Time scale'),
            'postingForm.timeScaleBps' => __('Time scale BPS'),
            'postingForm.timeScaleDate' => __('Time scale date'),
            'postingForm.remarks' => __('Description'),

            // Transfer
            'transferForm.fromOfficeScope' => __('From office type'),
            'transferForm.toOfficeScope' => __('To office type'),
            'transferForm.fromDesignationId' => __('From designation'),
            'transferForm.toDesignationId' => __('To designation'),
            'transferForm.orderNumber' => __('Order number'),
            'transferForm.orderDate' => __('Order date'),
            'transferForm.effectiveDate' => __('Effective date'),
            'transferForm.reason' => __('Reason'),
            'transferForm.status' => __('Status'),
            'transferForm.remarks' => __('Remarks'),
            'transferForm.toOrgWingId' => __('To placement'),

            // Service records
            'serviceRecordRows.*.sanctionedDesignation' => __('Designation'),
            'serviceRecordRows.*.workingAsDesignation' => __('Working as'),
            'serviceRecordRows.*.dateFrom' => __('From'),
            'serviceRecordRows.*.dateTo' => __('To'),

            // Disciplinary
            'disciplinaryForm.penaltyType' => __('Penalty type'),
            'disciplinaryForm.penalty' => __('Penalty'),
            'disciplinaryForm.dateOfPenalty' => __('Date of penalty'),
            'disciplinaryForm.authority' => __('Authority'),
            'disciplinaryForm.remarks' => __('Remarks'),

            // Deputation
            'deputationForm.parentOffice' => __('Parent office'),
            'deputationForm.parentOfficeDesignation' => __('Parent office designation'),
            'deputationForm.parentOfficePayScale' => __('Parent office pay scale'),
            'deputationForm.occupationalGroupCtp' => __('Occupational group / CTP'),
            'deputationForm.dateOfEntryIntoGovtService' => __('Date of entry into govt service'),
            'deputationForm.dateOfSuperannuation' => __('Date of superannuation'),
            'deputationForm.initialDeputationPeriodYears' => __('Initial deputation period'),
            'deputationForm.dateOfJoiningInNavttc' => __('Date of joining in NAVTTC'),
            'deputationForm.extendedWithEffectFrom' => __('Extended with effect from'),
            'deputationForm.dateOfExpiryOfDeputation' => __('Date of expiry of deputation'),
            'deputationForm.deputationAgainstDesignationId' => __('Deputation against designation'),
            'deputationForm.fileNo' => __('File No.'),
            'deputationForm.remarks' => __('Remarks'),

            // Training
            'trainingForm.title' => __('Training title'),
            'trainingForm.locationType' => __('Location type'),
            'trainingForm.organizedBy' => __('Organized by'),
            'trainingForm.countryCity' => __('Country / City'),
            'trainingForm.dateFrom' => __('From'),
            'trainingForm.dateTo' => __('To'),

            // Education
            'educationForm.qualificationId' => __('Qualification'),
            'educationForm.degreeName' => __('Degree name'),
            'educationForm.specialization' => __('Specialization'),
            'educationForm.technicalQualification' => __('Technical qualification'),

            // Death case
            'deathCaseForm.dateOfDeath' => __('Date of death'),
            'deathCaseForm.placeOfDeath' => __('Place of death'),
            'deathCaseForm.causeOfDeath' => __('Cause of death'),
            'deathCaseForm.deathCertificateNo' => __('Death certificate no.'),
            'deathCaseForm.intimationDate' => __('Intimation date'),
            'deathCaseForm.nextOfKinName' => __('Next of kin name'),
            'deathCaseForm.nextOfKinRelation' => __('Next of kin relation'),
            'deathCaseForm.nextOfKinContact' => __('Next of kin contact'),
            'deathCaseForm.remarks' => __('Remarks'),

            // House requisition
            'houseRequisitionForm.typeOfAccommodation' => __('Type of accommodation'),
            'houseRequisitionForm.remainingPeriodOfDeputationService' => __('Remaining period of deputation/service'),
            'houseRequisitionForm.accommodationAllottedBy' => __('Accommodation allotted by'),
            'houseRequisitionForm.allottedAccommodationAddress' => __('Allotted accommodation address'),
            'houseRequisitionForm.standardRentRatePerMonth' => __('Standard rent rate per month'),
            'houseRequisitionForm.paidFromDate' => __('Paid from'),
            'houseRequisitionForm.paidToDate' => __('Paid to'),
            'houseRequisitionForm.hiringType' => __('Hiring type'),
            'houseRequisitionForm.nameOfOwner' => __('Name of owner'),
            'houseRequisitionForm.hiredHouseAddress' => __('Hired house address'),
            'houseRequisitionForm.periodOfLeaseAgreementYears' => __('Period of lease agreement'),
            'houseRequisitionForm.startDateOfLeaseAgreement' => __('Start date of lease'),
            'houseRequisitionForm.endDateOfLeaseAgreement' => __('End date of lease'),
            'houseRequisitionForm.hiringRate' => __('Hiring rate'),
            'houseRequisitionForm.hiringPaidFromDate' => __('Hiring paid from'),
            'houseRequisitionForm.hiringPaidToDate' => __('Hiring paid to'),
            'houseRequisitionForm.amountPaidForThePeriod' => __('Amount paid for the period'),

            // Medical reimbursement
            'medicalReimbursementForm.reimbursementAmount' => __('Reimbursement amount'),
            'medicalReimbursementForm.dateOfSanction' => __('Date of sanction'),
            'medicalReimbursementForm.natureOfTreatment' => __('Nature of treatment'),

            // Family members
            'familyMembers.*.name' => __('Family member name'),
            'familyMembers.*.relationship' => __('Relationship'),
            'familyMembers.*.dateOfBirth' => __('Date of birth'),
            'familyMembers.*.cnic' => __('CNIC'),
        ];
    }

    public function updatedDataDomicileProvinceId(mixed $value): void
    {
        $this->data['domicileDistrictId'] = null;
    }

    public function updatedDataMaritalStatus(mixed $value): void
    {
        if ($value !== 'married') {
            $this->data['spouseName'] = null;
            $this->data['spouseInService'] = null;
            $this->data['spouseDepartment'] = null;
            $this->data['spouseCity'] = null;
        }
    }

    public function updatedDataSpouseInService(mixed $value): void
    {
        if ($value !== 'yes') {
            $this->data['spouseDepartment'] = null;
            $this->data['spouseCity'] = null;
        }
    }

    public function updatedDataDualNationality(mixed $value): void
    {
        if ($value !== 'yes') {
            $this->data['dualNationalityCountry'] = null;
        }
    }

    public function updatedDataEmployeeTypeId(): void
    {
        [$set, $get] = $this->dataSetGet();

        $set('projectId', null);
        $set('contractScheme', null);
        $set('designationId', null);
        $set('payScaleGrade', null);
        $set('quotaId', null);
        $set('governmentServiceEntryDate', null);
        $set('joiningDate', null);
        $set('previousDepartmentName', null);
        $set('previousDesignationWithBps', null);
        $set('initialDeputationPeriodYears', null);
        $set('deputationCompletionDate', null);
        $set('firstTimePostingInNavttc', null);
        $set('deputationTermNumber', null);
        $set('deputationFileNo', null);
        $set('initialContractPeriodMonths', null);
        $set('contractInitialExpiryDate', null);
        $set('resourcePersonTermDays', null);
        $set('resourcePersonExpiryDate', null);
        $set('dateOfRetirement', null);

        HrmsEmployeeForm::syncAppointmentTerms($set, $get);
        HrmsEmployeeForm::syncDeputationSuperannuation($set, $get);

        if (HrmsEmployeeForm::isDeputationEmploymentType($get('employeeTypeId'))) {
            $set('initialDeputationPeriodYears', 3);
            HrmsEmployeeForm::syncDeputationDates($set, $get);
        }

        if (HrmsEmployeeForm::isContractEmploymentType($get('employeeTypeId'))) {
            if (HrmsEmployeeForm::isContractSpps($get('employeeTypeId'))) {
                $set('contractScheme', 'spps');
            } else {
                $set('contractScheme', 'psdp');
            }
            $set('initialContractPeriodMonths', 12);
            HrmsEmployeeForm::syncContractDates($set, $get);
        }

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($get('employeeTypeId'))) {
            $set('resourcePersonTermDays', 89);
            HrmsEmployeeForm::syncFixedTermDates($set, $get);
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($get('employeeTypeId'))) {
            $set('resourcePersonTermDays', 89);
            HrmsEmployeeForm::syncFixedTermDates($set, $get);
        }
    }

    public function updatedDataProjectId(): void
    {
        $this->data['designationId'] = null;
        $this->data['payScaleGrade'] = null;
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        [$set] = $this->dataSetGet();
        HrmsEmployeeForm::syncPayScaleGradeFromDesignation($set, $value);
    }

    public function updatedDataDateOfBirth(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncAppointmentTerms($set, $get);
        HrmsEmployeeForm::syncDeputationSuperannuation($set, $get);
        HrmsEmployeeForm::syncDeputationDates($set, $get);
    }

    public function updatedDataJoiningDate(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncAppointmentTerms($set, $get);
        HrmsEmployeeForm::syncDeputationDates($set, $get);
        HrmsEmployeeForm::syncContractDates($set, $get);
        HrmsEmployeeForm::syncFixedTermDates($set, $get);
    }

    public function updatedDataInitialDeputationPeriodYears(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncDeputationDates($set, $get);
    }

    public function updatedDataInitialContractPeriodMonths(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncContractDates($set, $get);
    }

    public function updatedDataFirstTimePostingInNavttc(mixed $value): void
    {
        if ($value !== 'no') {
            $this->data['deputationTermNumber'] = null;
            $this->data['deputationFileNo'] = null;
        }
    }

    /**
     * @return array{0: callable(string, mixed): void, 1: callable(string): mixed}
     */
    protected function dataSetGet(): array
    {
        $set = function (string $key, mixed $value): void {
            data_set($this->data, $key, $value);
        };
        $get = function (string $key): mixed {
            return data_get($this->data, $key);
        };

        return [$set, $get];
    }

    /**
     * Footer Save — avoid wire:click="save" (typed bool params can break Livewire calls).
     */
    public function saveChanges(): void
    {
        try {
            $this->save(shouldRedirect: false);
            $this->notifyEditToast('success', __('Employee updated successfully.'));
            $this->dispatch('hrms-scroll-to-top');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->notifyEditToast('danger', __('Please fix the errors below, then click Save again.'));
            $this->dispatch('hrms-scroll-to-top');

            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->notifyEditToast('danger', __('Save failed'), $exception->getMessage());
            $this->dispatch('hrms-scroll-to-top');
        }
    }

    /**
     * Save only Personal information (+ family tree), without validating Employment Detail.
     * Uses Livewire `$this->data` (Create/hrms Blade fields), not Filament Select getState().
     */
    public function savePersonalInformation(): void
    {
        $this->authorizeAccess();

        $recordId = (int) $this->getRecord()->getKey();

        $rules = [
            'data.fullName' => HrmsEmployeePersonalInfoRules::fullNameRules(),
            'data.maritalStatus' => ['required', Rule::in(['single', 'married'])],
            'data.email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('hrms_employees', 'email')->ignore($recordId),
            ],
            'data.officialEmail' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('hrms_employees', 'officialEmail')->ignore($recordId),
            ],
            'data.phone' => HrmsEmployeePersonalInfoRules::pakistaniMobileRules(),
            'data.emergencyContactNumber' => HrmsEmployeePersonalInfoRules::pakistaniMobileRules(),
            'data.cnic' => HrmsEmployeePersonalInfoRules::cnicRules(),
            'data.dateOfBirth' => ['required', 'string'],
            'data.domicileProvinceId' => ['required'],
            'data.gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'data.bloodGroup' => ['required'],
            'data.address' => ['required', 'string', 'max:'.HrmsEmployeePersonalInfoRules::ADDRESS_MAX],
        ];

        if (($this->data['maritalStatus'] ?? null) === 'married' && ($this->data['spouseInService'] ?? null) === 'yes') {
            $rules['data.spouseDepartment'] = ['required', 'string', 'max:250'];
        }

        if (($this->data['dualNationality'] ?? null) === 'yes') {
            $rules['data.dualNationalityCountry'] = ['required', 'string', 'max:100'];
        }

        // Validate outside the DB try — let Livewire finish the request cleanly (avoids stuck Save loader).
        try {
            $this->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->notifyEditToast('danger', __('Please fix the errors in Personal information, then save again.'));
            $this->dispatch('hrms-scroll-to-top');

            throw $exception;
        }

        $transactionStarted = false;

        try {
            $this->beginDatabaseTransaction();
            $transactionStarted = true;

            $data = [];
            foreach (self::personalInformationSaveKeys() as $key) {
                if (array_key_exists($key, $this->data ?? [])) {
                    $data[$key] = $this->data[$key];
                }
            }

            $data['spouseCity'] = null;
            $data['cnic'] = HrmsEmployeePersonalInfoRules::normalizeCnic($data['cnic'] ?? null);
            $data['dateOfBirth'] = $this->normalizePersonalDate($data['dateOfBirth'] ?? null);
            $data['phone'] = HrmsEmployeePersonalInfoRules::normalizeMobile($data['phone'] ?? null);
            $data['emergencyContactNumber'] = HrmsEmployeePersonalInfoRules::normalizeMobile($data['emergencyContactNumber'] ?? null);
            $data['officePhone'] = HrmsEmployeePersonalInfoRules::normalizeOfficePhone($data['officePhone'] ?? null);

            $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto(
                $data['profilePhoto'] ?? null,
                $this->record->profilePhoto,
            );

            $this->record->update($data);
            $this->record->refresh();

            $this->resetErrorBag();
            $this->validateFamilyMembers();
            if ($this->getErrorBag()->isNotEmpty()) {
                $this->commitDatabaseTransaction();
                $transactionStarted = false;
                $this->notifyEditToast('warning', __('Family Tree needs correction'), __('Personal fields saved, but family members need correction.'));
                $this->dispatch('hrms-scroll-to-top');

                return;
            }

            $this->syncFamilyMembersForEmployee($this->record);
            $this->hydrateFamilyMembersFromEmployee($this->record->load('familyMembers'));

            $this->commitDatabaseTransaction();
            $transactionStarted = false;
            $this->rememberData();
            $this->fillForm();
            $this->hydrateFamilyMembersFromEmployee($this->record->load('familyMembers'));

            $this->notifyEditToast('success', __('Personal information saved successfully.'));
            $this->dispatch('hrms-scroll-to-top');
            $this->dispatch('hrms-flatpickr-refresh');
        } catch (\Throwable $exception) {
            if ($transactionStarted) {
                $this->rollBackDatabaseTransaction();
            }
            report($exception);
            $this->notifyEditToast('danger', __('Save failed'), $exception->getMessage());
            $this->dispatch('hrms-scroll-to-top');
        }
    }

    protected function normalizePersonalDate(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return \Carbon\Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return \Carbon\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
    }

    /**
     * Save only Employment Detail fields from Livewire `$this->data`.
     */
    public function saveEmploymentDetail(): void
    {
        $transactionStarted = false;

        try {
            $this->authorizeAccess();

            $typeId = $this->data['employeeTypeId'] ?? null;
            $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
            $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
            $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
            $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
            $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
            $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $this->data['contractScheme'] ?? null);

            $rules = [
                'data.employeeTypeId' => ['required'],
            ];

            if ($isRegular || $isDeputation || $isContract || $isResource || $isShortTerm) {
                $rules['data.designationId'] = ['required'];
                $rules['data.joiningDate'] = ['required', 'string'];
            }

            if ($isRegular || $isDeputation || $isContract || $isShortTerm) {
                $rules['data.payScaleGrade'] = ['required', 'string'];
            }

            if ($isRegular) {
                $rules['data.governmentServiceEntryDate'] = ['required', 'string'];
                $rules['data.quotaId'] = ['required'];
            }

            if ($isPsdp || $isShortTerm) {
                $rules['data.projectId'] = ['required'];
            }

            if ($isDeputation) {
                $rules['data.initialDeputationPeriodYears'] = ['required'];
                $rules['data.firstTimePostingInNavttc'] = ['required', Rule::in(['yes', 'no'])];
                if (($this->data['firstTimePostingInNavttc'] ?? null) === 'no') {
                    $rules['data.deputationTermNumber'] = ['required'];
                    $rules['data.deputationFileNo'] = ['required', 'string', 'max:100'];
                }
            }

            if ($isContract) {
                $rules['data.initialContractPeriodMonths'] = ['required'];
            }

            $this->validate($rules);

            if (! HrmsAdPortalAccess::canManageEmployeeTypeId($typeId)) {
                abort(403, __('You cannot assign this employment type.'));
            }

            $this->beginDatabaseTransaction();
            $transactionStarted = true;

            $data = [];
            foreach (self::employmentDetailSaveKeys() as $key) {
                if (array_key_exists($key, $this->data ?? [])) {
                    $data[$key] = $this->data[$key];
                }
            }

            foreach ([
                'joiningDate',
                'governmentServiceEntryDate',
                'dateOfRetirement',
                'deputationCompletionDate',
                'contractInitialExpiryDate',
                'resourcePersonExpiryDate',
            ] as $dateKey) {
                if (array_key_exists($dateKey, $data)) {
                    $data[$dateKey] = $this->normalizePersonalDate($data[$dateKey] ?? null);
                }
            }

            $merged = array_merge($this->record->attributesToArray(), $data);
            $merged = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($merged));
            $data = array_intersect_key($merged, array_flip(self::employmentDetailSaveKeys()));

            // Preserve existing end date on edit (extensions update via Extension panel).
            $existingEnd = $this->record instanceof HrmsEmployee
                ? $this->record->dateOfRetirement?->toDateString()
                : null;
            if (filled($existingEnd)) {
                $data['dateOfRetirement'] = $existingEnd;
            }

            $this->record->update($data);
            $this->record->refresh();

            $this->commitDatabaseTransaction();
            $transactionStarted = false;
            $this->rememberData();
            $this->fillForm();

            $this->notifyEditToast('success', __('Employment detail saved successfully.'));
            $this->dispatch('hrms-scroll-to-top');
            $this->dispatch('hrms-flatpickr-refresh');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($transactionStarted) {
                $this->rollBackDatabaseTransaction();
            }
            $this->notifyEditToast('danger', __('Please fix the errors in Employment Detail, then save again.'));
            $this->dispatch('hrms-scroll-to-top');

            throw $exception;
        } catch (\Throwable $exception) {
            if ($transactionStarted) {
                $this->rollBackDatabaseTransaction();
            }
            report($exception);
            $this->notifyEditToast('danger', __('Save failed'), $exception->getMessage());
            $this->dispatch('hrms-scroll-to-top');
        }
    }

    /**
     * @param  list<string>  $allowedKeys
     */
    protected function saveEmployeeSectionOnly(
        string $sectionId,
        array $allowedKeys,
        string $successMessage,
        bool $syncFamily,
    ): void {
        $transactionStarted = false;

        try {
            $this->authorizeAccess();

            $section = $this->form->getComponent(
                fn (Component $component): bool => $component instanceof \Filament\Schemas\Components\Section
                    && $component->getCustomId() === $sectionId,
                withActions: false,
                withHidden: true,
            );

            if (! $section instanceof \Filament\Schemas\Components\Section) {
                throw new \RuntimeException(__('Form section not found.'));
            }

            $this->beginDatabaseTransaction();
            $transactionStarted = true;

            $oldContainer = $section->getContainer();

            $sectionState = Schema::make($this)
                ->components([$section])
                ->model($this->getRecord())
                ->operation($oldContainer->getOperation())
                ->statePath('data')
                ->getState();

            $section->container($oldContainer);

            $data = array_intersect_key($sectionState, array_flip($allowedKeys));

            // Profile photo is bound via Blade View (wire:model="data.profilePhoto"), not a Filament field.
            if (in_array('profilePhoto', $allowedKeys, true) && array_key_exists('profilePhoto', $this->data ?? [])) {
                $data['profilePhoto'] = $this->data['profilePhoto'];
            }

            if (array_key_exists('profilePhoto', $data)) {
                $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto(
                    $data['profilePhoto'] ?? null,
                    $this->record->profilePhoto,
                );
            }

            if ($sectionId === 'hrms-employee-personal-information') {
                $data['spouseCity'] = null;
            }

            if ($sectionId === 'hrms-employee-employment-detail') {
                if (! HrmsAdPortalAccess::canManageEmployeeTypeId($data['employeeTypeId'] ?? $this->record->employeeTypeId)) {
                    abort(403, __('You cannot assign this employment type.'));
                }

                $merged = array_merge($this->record->attributesToArray(), $data);
                $merged = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($merged));
                $data = array_intersect_key($merged, array_flip($allowedKeys));
            }

            $this->record->update($data);
            $this->record->refresh();

            if ($syncFamily) {
                $this->resetErrorBag();
                $this->validateFamilyMembers();
                if ($this->getErrorBag()->isNotEmpty()) {
                    $this->commitDatabaseTransaction();
                    $transactionStarted = false;
                    $this->notifyEditToast('warning', __('Family Tree needs correction'), __('Personal fields saved, but family members need correction.'));
                    $this->dispatch('hrms-scroll-to-top');

                    return;
                }

                $this->syncFamilyMembersForEmployee($this->record);
                $this->hydrateFamilyMembersFromEmployee($this->record->load('familyMembers'));
            }

            $this->commitDatabaseTransaction();
            $transactionStarted = false;
            $this->rememberData();
            $this->fillForm();

            if ($syncFamily && $this->record instanceof HrmsEmployee) {
                $this->hydrateFamilyMembersFromEmployee($this->record->load('familyMembers'));
            }

            $this->notifyEditToast('success', $successMessage);
            $this->dispatch('hrms-scroll-to-top');
            $this->dispatch('hrms-flatpickr-refresh');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($transactionStarted) {
                $this->rollBackDatabaseTransaction();
            }
            $this->notifyEditToast('danger', __('Please fix the errors in this section, then save again.'));
            $this->dispatch('hrms-scroll-to-top');

            throw $exception;
        } catch (\Throwable $exception) {
            if ($transactionStarted) {
                $this->rollBackDatabaseTransaction();
            }
            report($exception);
            $this->notifyEditToast('danger', __('Save failed'), $exception->getMessage());
            $this->dispatch('hrms-scroll-to-top');
        }
    }

    /**
     * @return list<string>
     */
    protected static function personalInformationSaveKeys(): array
    {
        return [
            'fullName',
            'fatherName',
            'maritalStatus',
            'spouseName',
            'spouseInService',
            'spouseDepartment',
            'spouseCity',
            'email',
            'officialEmail',
            'phone',
            'officePhone',
            'emergencyContactNumber',
            'emergencyContactName',
            'emergencyContactRelationship',
            'dualNationality',
            'dualNationalityCountry',
            'cnic',
            'passportNo',
            'dateOfBirth',
            'domicileProvinceId',
            'domicileDistrictId',
            'placeOfBirth',
            'gender',
            'bloodGroup',
            'profilePhoto',
            'chronicDisease',
            'address',
            'permanentAddress',
            'bankBranchName',
            'accountNumberIban',
            'accountTitle',
        ];
    }

    /**
     * @return list<string>
     */
    protected static function employmentDetailSaveKeys(): array
    {
        return [
            'employeeTypeId',
            'contractScheme',
            'projectId',
            'designationId',
            'payScaleGrade',
            'quotaId',
            'governmentServiceEntryDate',
            'joiningDate',
            'previousDepartmentName',
            'previousDesignationWithBps',
            'dateOfRetirement',
            'initialDeputationPeriodYears',
            'deputationCompletionDate',
            'firstTimePostingInNavttc',
            'deputationTermNumber',
            'deputationFileNo',
            'deputationExtensionYears',
            'deputationExtendedFrom',
            'deputationExpiryDate',
            'initialContractPeriodMonths',
            'contractInitialExpiryDate',
            'contractExtensionMonths',
            'contractExtendedFrom',
            'contractExpiryDate',
            'resourcePersonTermDays',
            'resourcePersonExpiryDate',
        ];
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsEmployeeResource::disableSuccessNotification($action->getRecord())
                )
                ->after(function (HrmsEmployee $record): void {
                    app(HrmsEmployeeNotificationService::class)->notifyActivity(
                        $record,
                        HrmsEmailActivityType::STATUS_CHANGED,
                        [['label' => 'Status', 'value' => 'Inactive']],
                        'Your HRMS employee profile has been marked as <strong>inactive</strong>.',
                    );
                })
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * Same idea as Create: real fields live in the custom Blade view via wire:model.
     * Keep a tiny schema so Filament EditRecord state path still initializes.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('_hrmsEditFormAnchor')
                    ->dehydrated(false)
                    ->default(null),
            ])
            ->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-employee-form']);
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $data = $this->mutateFormDataBeforeFill(
            $this->getRecord()->attributesToArray(),
        );

        // Filament schema only has an anchor Hidden; Blade personal/employment fields
        // bind to $this->data directly — keep the full mutated record state.
        $this->form->fill($data);
        $this->data = array_merge($this->data ?? [], $data);

        $this->callHook('afterFill');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['maritalStatus'] = match ($data['maritalStatus'] ?? null) {
            'yes' => 'married',
            'no' => 'single',
            default => $data['maritalStatus'] ?? null,
        };

        if (filled($data['spouseDepartment'] ?? null) && filled($data['spouseCity'] ?? null)) {
            $data['spouseDepartment'] = trim((string) $data['spouseDepartment']).', '.trim((string) $data['spouseCity']);
        }

        // Keep dropdown state types aligned with option keys so create-time selections stay selected.
        foreach ([
            'employeeTypeId',
            'quotaId',
            'domicileProvinceId',
            'domicileDistrictId',
            'initialDeputationPeriodYears',
            'initialContractPeriodMonths',
            'resourcePersonTermDays',
        ] as $intKey) {
            if (array_key_exists($intKey, $data) && filled($data[$intKey])) {
                $data[$intKey] = (int) $data[$intKey];
            }
        }

        foreach (['designationId', 'projectId'] as $stringIdKey) {
            if (array_key_exists($stringIdKey, $data) && filled($data[$stringIdKey])) {
                $data[$stringIdKey] = (string) $data[$stringIdKey];
            }
        }

        foreach ([
            'maritalStatus',
            'spouseInService',
            'dualNationality',
            'gender',
            'bloodGroup',
            'contractScheme',
            'firstTimePostingInNavttc',
            'deputationTermNumber',
        ] as $stringKey) {
            if (array_key_exists($stringKey, $data) && $data[$stringKey] !== null && $data[$stringKey] !== '') {
                $data[$stringKey] = (string) $data[$stringKey];
            }
        }

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);
        $data = NavttcHqHierarchyMapper::fillOfficeScopeKeys($data);

        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = array_merge(
                $data,
                NavttcHqHierarchyMapper::hierarchyKeysFromEmployee(
                    $data['roleLevelCode'] ?? null,
                    isset($data['orgWingId']) ? (int) $data['orgWingId'] : null,
                    isset($data['orgSectionId']) ? (int) $data['orgSectionId'] : null,
                    isset($data['orgSubSection1Id']) ? (int) $data['orgSubSection1Id'] : null,
                    isset($data['orgSubSection2Id']) ? (int) $data['orgSubSection2Id'] : null,
                ),
            );
        } else {
            $placement = [
                'orgHeadId' => $data['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                'orgWingId' => $data['orgWingId'] ?? null,
                'orgSectionId' => $data['orgSectionId'] ?? null,
                'orgSubSection1Id' => $data['orgSubSection1Id'] ?? null,
                'orgSubSection2Id' => $data['orgSubSection2Id'] ?? null,
            ];

            $data['designationPick'] = HrmsEmployeeDesignationOptions::pickValueForRecord(
                $data['roleLevelCode'] ?? null,
                isset($data['designationId']) ? (int) $data['designationId'] : null,
                $placement,
            );
        }

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        if ($this->record instanceof HrmsEmployee) {
            $terms = HrmsEmployeeTypeTerms::resolveForEmployee($this->record);
            if (filled($terms['duration'])) {
                $data['duration'] = $terms['duration'];
            }
            if (filled($terms['dateOfRetirement'])) {
                $data['dateOfRetirement'] = $terms['dateOfRetirement'];
            }
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
            && ! filled($data['projectId'] ?? null)) {
            $data['projectId'] = HrmsEmployeeForm::shortTermProjectId();
        }

        // Hydrate form-only term inputs from joining + current end date.
        if (
            HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && filled($data['joiningDate'] ?? null)
            && filled($data['dateOfRetirement'] ?? null)
        ) {
            try {
                $joining = \Carbon\Carbon::parse((string) $data['joiningDate'])->startOfDay();
                $end = \Carbon\Carbon::parse((string) $data['dateOfRetirement'])->startOfDay();
                $months = (int) $joining->diffInMonths($end);
                if ($months > 0) {
                    $data['initialContractPeriodMonths'] = $months;
                }
                $data['contractInitialExpiryDate'] = $end->toDateString();
            } catch (\Throwable) {
                // leave empty
            }
        }

        if (
            (
                HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)
                || HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
            )
            && filled($data['joiningDate'] ?? null)
            && filled($data['dateOfRetirement'] ?? null)
        ) {
            try {
                $joining = \Carbon\Carbon::parse((string) $data['joiningDate'])->startOfDay();
                $end = \Carbon\Carbon::parse((string) $data['dateOfRetirement'])->startOfDay();
                $days = (int) $joining->diffInDays($end);
                if ($days > 0) {
                    $data['resourcePersonTermDays'] = $days;
                }
                $data['resourcePersonExpiryDate'] = $end->toDateString();
            } catch (\Throwable) {
                // leave empty
            }
        }

        // Blade date pickers expect dd-mm-yyyy.
        foreach ([
            'dateOfBirth',
            'joiningDate',
            'governmentServiceEntryDate',
            'dateOfRetirement',
            'deputationCompletionDate',
            'contractInitialExpiryDate',
            'resourcePersonExpiryDate',
        ] as $dateKey) {
            if (! filled($data[$dateKey] ?? null)) {
                continue;
            }
            try {
                $data[$dateKey] = \Carbon\Carbon::parse((string) $data[$dateKey])->format('d-m-Y');
            } catch (\Throwable) {
                // leave raw
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status ?? 'active';
        $data['isActive'] = (bool) $this->record->isActive;
        $data['uid'] = $this->record->uid;
        unset($data['pendingDocuments']);

        if (! HrmsAdPortalAccess::canManageEmployeeTypeId($data['employeeTypeId'] ?? null)) {
            abort(403, __('You cannot assign this employment type.'));
        }

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto(
            $data['profilePhoto'] ?? null,
            $this->record->profilePhoto,
        );

        $data['spouseCity'] = null;

        unset($data['typeOfEmployment']);

        if (! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['governmentServiceEntryDate'] = null;
            $data['quotaId'] = null;
            $data['previousDepartmentName'] = null;
            $data['previousDesignationWithBps'] = null;
        }

        if (! HrmsEmployeeForm::isDeputationEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['initialDeputationPeriodYears'] = null;
            $data['deputationCompletionDate'] = null;
            $data['firstTimePostingInNavttc'] = null;
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        } elseif (($data['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        }

        if (! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            $data['projectId'] = null;
        } elseif (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            // Keep selected Short Term project.
        } elseif (($data['contractScheme'] ?? null) === 'spps') {
            $data['projectId'] = null;
        }

        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)
            || HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
        ) {
            if (! filled($data['resourcePersonTermDays'] ?? null)) {
                $data['resourcePersonTermDays'] = 89;
            }

            if (HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)) {
                $data['designationId'] = HrmsEmployeeForm::resourcePersonDesignationId();
                $data['payScaleGrade'] = null;
            }
        }

        if (
            ! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
        ) {
            $data['payScaleGrade'] = null;
        }

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        if (filled($data['roleLevelCode'] ?? null) && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
        } elseif (filled($data['roleLevelCode'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        // Preserve current end date on edit (extensions update it via Actions → Extension).
        $existingEnd = $this->record instanceof HrmsEmployee
            ? $this->record->dateOfRetirement?->toDateString()
            : null;

        $data = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));

        if (filled($existingEnd)) {
            $data['dateOfRetirement'] = $existingEnd;
        }

        return $data;
    }

    protected function beforeValidate(): void
    {
        $roleCode = $this->data['roleLevelCode'] ?? null;

        // Employment information (role / organogram) is temporarily commented out.
        if (! filled($roleCode)) {
            return;
        }

        $officeScope = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
                $message = NavttcHqHierarchy::validateSelection(
                    $roleCode,
                    $this->data['navttcWing'] ?? null,
                    $this->data['navttcDirector'] ?? null,
                    $this->data['navttcDd'] ?? null,
                    $this->data['navttcAdPost'] ?? null,
                );

                if ($message) {
                    $this->addError('navttcWing', $message);

                    return;
                }
            } else {
                $placement = [
                    'orgHeadId' => $this->data['orgHeadId'] ?? null,
                    'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                    'orgWingId' => $this->data['orgWingId'] ?? null,
                    'orgSectionId' => $this->data['orgSectionId'] ?? null,
                    'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
                    'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
                ];

                $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                    $placement,
                    $roleCode,
                    $officeScope,
                );

                if ($message) {
                    $this->addError('orgWingId', $message);

                    return;
                }
            }

            $mapped = NavttcHqHierarchyMapper::applyToEmployeeData($this->data);

            if (! filled($mapped['designationId'] ?? null)) {
                $this->addError(
                    HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null) ? 'navttcWing' : 'orgWingId',
                    'Could not resolve the designation for the selected post. Sync the organogram and designation catalog.',
                );
            }

            return;
        }

        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
            'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];

        $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
            $placement,
            $roleCode,
            $officeScope,
        );
        if ($message) {
            $this->addError('orgWingId', $message);
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        $this->resetErrorBag();
        $this->validateFamilyMembers();
        if ($this->getErrorBag()->isNotEmpty()) {
            Notification::make()
                ->warning()
                ->title(__('Employee saved, but family members need correction. Please review Family Tree.'))
                ->send();

            return;
        }

        $this->syncFamilyMembersForEmployee($record);
        $this->hydrateFamilyMembersFromEmployee($record->load('familyMembers'));
    }

    protected function getRedirectUrl(): ?string
    {
        // Stay on edit — section saves and full save should not leave the page.
        return null;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Employee updated successfully.'))
            ->seconds(6);
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * No global Cancel / Save — each accordion panel has its own save action.
     */
    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler($this->getSubmitFormLivewireMethodName());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employee';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
        ];
    }
}
