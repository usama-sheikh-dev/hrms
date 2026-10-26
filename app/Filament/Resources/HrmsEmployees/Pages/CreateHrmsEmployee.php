<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ProvidesHrmsEmployeeRequiredFormFieldsForMissing;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeOrgPlacementForm;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Models\RefGender;
use App\Services\Hrms\HrmsEmployeeLoginProvisioner;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeExtensionWriter;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsOrganogram;
use App\Support\HrmsEmployeeTypeDetailWriter;
use App\Support\HrmsEmployeePersonalInfoRules;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsValidationAttributes;
use App\Support\NavttcHqHierarchy;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class CreateHrmsEmployee extends CreateRecord
{
    use AppliesHrmsEmployeeTypeTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeFamilyMembers;
    use ManagesHrmsEmployeeOrgPlacementForm;
    use ProvidesHrmsEmployeeRequiredFormFieldsForMissing;
    use WithFileUploads;

    public const CREATE_TAB_PERSONAL = 'personal';

    public const CREATE_TAB_EMPLOYMENT = 'employment';

    protected static string $resource = HrmsEmployeeResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

    /** Create wizard tab — always present as ?tab=personal|employment. */
    #[Url(as: 'tab', history: true, keep: true)]
    public string $createTab = self::CREATE_TAB_PERSONAL;

    /**
     * Raw employment form values retained while mutateFormDataBeforeCreate strips virtual fields.
     *
     * @var array<string, mixed>
     */
    protected array $typeDetailFormPayload = [];

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->createTab = $this->normalizeCreateTab(
            $this->createTab ?: request()->query('tab')
        );

        // Leave selects empty so closed buttons show "Select …" placeholders
        // (never auto-select the first real option such as Single / Male / Yes).
        foreach ([
            'employeeTypeId',
            'maritalStatus',
            'spouseInService',
            'dualNationality',
            'gender',
            'bloodGroup',
            'domicileProvinceId',
            'domicileDistrictId',
            'officeScope',
            'projectId',
            'designationId',
            'quotaId',
            'firstTimePostingInNavttc',
            'deputationTermNumber',
            'initialDeputationPeriodYears',
            'initialContractPeriodMonths',
        ] as $selectKey) {
            $this->data[$selectKey] = filled($this->data[$selectKey] ?? null)
                ? $this->data[$selectKey]
                : null;
        }
        $this->data['status'] = $this->data['status'] ?? 'active';
        // File Number is entered manually (unique check on Personal → Employment / save).
        $this->data['empNumber'] = filled($this->data['empNumber'] ?? null)
            ? (string) $this->data['empNumber']
            : '';
        $this->data['bioEmpId'] = filled($this->data['bioEmpId'] ?? null)
            ? trim((string) $this->data['bioEmpId'])
            : null;

        if (HrmsEmployeeForm::isContractEmploymentType($this->data['employeeTypeId'] ?? null)) {
            $this->data['contractScheme'] = null;
            $this->data['initialContractPeriodMonths'] = $this->data['initialContractPeriodMonths'] ?? null;
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($this->data['employeeTypeId'] ?? null)) {
            // Leave empty so the dropdown shows its placeholder (Select Year).
            $this->data['initialDeputationPeriodYears'] = $this->data['initialDeputationPeriodYears'] ?? null;
        }

        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($this->data['employeeTypeId'] ?? null)
            || HrmsEmployeeForm::isShortTermEmploymentType($this->data['employeeTypeId'] ?? null)
        ) {
            $this->data['resourcePersonTermDays'] = $this->data['resourcePersonTermDays'] ?? 89;
        }

        if (! filled(request()->query('tab'))) {
            $this->redirect(static::getUrl(['tab' => $this->createTab]), navigate: true);
        }
    }

    /**
     * Switch create wizard tab (Visit / Organization tab pattern).
     */
    public function setActiveCreateTab(string $tab): void
    {
        $normalized = $this->normalizeCreateTab($tab);
        if ($this->createTab === $normalized) {
            return;
        }

        $this->createTab = $normalized;
    }

    /**
     * Personal → Employment (validates personal required fields first).
     */
    public function goToEmploymentTab(): void
    {
        $this->validate($this->personalTabValidationRules(), $this->personalTabValidationMessages());
        $this->createTab = self::CREATE_TAB_EMPLOYMENT;
    }

    public function goToPersonalTab(): void
    {
        $this->createTab = self::CREATE_TAB_PERSONAL;
    }

    protected function normalizeCreateTab(mixed $tab): string
    {
        $slug = is_string($tab) ? trim($tab) : '';

        return in_array($slug, [self::CREATE_TAB_PERSONAL, self::CREATE_TAB_EMPLOYMENT], true)
            ? $slug
            : self::CREATE_TAB_PERSONAL;
    }

    /**
     * @return array<string, list<string|\Illuminate\Contracts\Validation\ValidationRule>>
     */
    protected function personalTabValidationRules(): array
    {
        $rules = [
            'data.fullName' => HrmsEmployeePersonalInfoRules::fullNameRules(),
            'data.empNumber' => ['required', 'string', 'max:50', Rule::unique('hrms_employees', 'empNumber')],
            'data.bioEmpId' => ['required', 'string', 'max:50', Rule::unique('hrms_employees', 'bioEmpId')],
            'data.maritalStatus' => ['required', Rule::in(['single', 'married'])],
            'data.email' => ['required', 'email', 'max:150', Rule::unique('hrms_employees', 'email')],
            'data.phone' => HrmsEmployeePersonalInfoRules::pakistaniMobileRules(),
            'data.emergencyContactNumber' => HrmsEmployeePersonalInfoRules::pakistaniMobileRules(),
            'data.cnic' => HrmsEmployeePersonalInfoRules::cnicRules(),
            'data.dateOfBirth' => ['required', 'string'],
            'data.domicileProvinceId' => ['required'],
            'data.gender' => ['required', Rule::in(RefGender::allowedStorageValues())],
            'data.bloodGroup' => ['required'],
            'data.address' => ['required', 'string', 'max:'.HrmsEmployeePersonalInfoRules::ADDRESS_MAX],
        ];

        if (($this->data['maritalStatus'] ?? null) === 'married' && ($this->data['spouseInService'] ?? null) === 'yes') {
            $rules['data.spouseDepartment'] = ['required', 'string', 'max:250'];
        }

        if (($this->data['dualNationality'] ?? null) === 'yes') {
            $rules['data.dualNationalityCountry'] = ['required', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function personalTabValidationMessages(): array
    {
        return [
            'data.empNumber.required' => __('File Number is required.'),
            'data.empNumber.unique' => __('This file number is already assigned to another employee.'),
            'data.empNumber.max' => __('File Number may not be greater than :max characters.'),
            'data.bioEmpId.required' => __('Employee ID is required.'),
            'data.bioEmpId.unique' => __('This Employee ID is already assigned to another employee.'),
            'data.bioEmpId.max' => __('Employee ID may not be greater than :max characters.'),
        ];
    }

    /**
     * @param  list<string>  $errorKeys
     */
    protected function createTabForValidationErrors(array $errorKeys): string
    {
        $personalPrefixes = [
            'data.fullName',
            'data.empNumber',
            'data.bioEmpId',
            'data.fatherName',
            'data.maritalStatus',
            'data.spouse',
            'data.email',
            'data.officialEmail',
            'data.phone',
            'data.officePhone',
            'data.emergency',
            'data.dualNationality',
            'data.cnic',
            'data.passportNo',
            'data.dateOfBirth',
            'data.domicile',
            'data.placeOfBirth',
            'data.gender',
            'data.bloodGroup',
            'data.profilePhoto',
            'data.address',
            'data.permanentAddress',
            'data.bank',
            'data.account',
            'familyMembers',
        ];

        foreach ($errorKeys as $key) {
            foreach ($personalPrefixes as $prefix) {
                if (str_starts_with((string) $key, $prefix)) {
                    return self::CREATE_TAB_PERSONAL;
                }
            }
        }

        return self::CREATE_TAB_EMPLOYMENT;
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as org-unit / deputy-directors create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.employees.employee-form-fields'),
            ])
            ->columns(1);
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
     * Human-readable labels for nested validation keys (no "data." prefix in error messages).
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return HrmsValidationAttributes::all();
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

    public function updatedDataDomicileProvinceId(): void
    {
        $this->data['domicileDistrictId'] = null;
    }

    public function updatedDataEmployeeTypeId(): void
    {
        [$set, $get] = $this->dataSetGet();

        $set('projectId', null);
        $set('contractScheme', null);
        $set('designationId', null);
        $set('payScaleGrade', null);
        $set('roleLevelCode', null);
        $set('orgRegionalOfficeId', null);
        $set('orgSubOfficeId', null);
        $set('orgWingId', null);
        $set('directorId', null);
        $set('deputyDirectorId', null);
        $set('assistantDirectorId', null);
        $set('quotaId', null);
        $set('governmentServiceEntryDate', null);
        // Keep joiningDate so Deputation/Contract completion can sync if already entered.
        $set('previousDepartmentName', null);
        $set('previousDesignationWithBps', null);
        $set('parentOfficePayScale', null);
        $set('occupationalGroupCtp', null);
        $set('initialDeputationPeriodYears', null);
        $set('deputationCompletionDate', null);
        $set('firstTimePostingInNavttc', null);
        $set('deputationTermNumber', null);
        $set('deputationFileNo', null);
        $set('deputationExtensionYears', null);
        $set('deputationExtendedFrom', null);
        $set('deputationExpiryDate', null);
        $set('initialContractPeriodMonths', null);
        $set('contractInitialExpiryDate', null);
        $set('resourcePersonTermDays', null);
        $set('resourcePersonExpiryDate', null);
        $set('dateOfRetirement', null);

        HrmsEmployeeForm::syncAppointmentTerms($set, $get);
        HrmsEmployeeForm::syncDeputationSuperannuation($set, $get);

        if (HrmsEmployeeForm::isDeputationEmploymentType($get('employeeTypeId'))) {
            // Leave empty so dropdowns show placeholders (no default year / Yes).
            $set('initialDeputationPeriodYears', null);
            $set('firstTimePostingInNavttc', null);
            HrmsEmployeeForm::syncDeputationDates($set, $get);
        }

        if (HrmsEmployeeForm::isContractEmploymentType($get('employeeTypeId'))) {
            $set('contractScheme', null);
            $set('initialContractPeriodMonths', null);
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

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($get('employeeTypeId'))
            || HrmsEmployeeForm::isShortTermEmploymentType($get('employeeTypeId'))) {
            $this->dispatch('hrms-flatpickr-refresh');
        }
    }

    public function updatedDataProjectId(): void
    {
        $this->data['designationId'] = null;
        $this->data['payScaleGrade'] = null;
        $this->data['roleLevelCode'] = null;
        // Clear any leftover Place of Posting state (placement is set via Posting / Transfer after create).
        $this->resetCreatePlaceOfPostingCascade();
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        [$set] = $this->dataSetGet();
        HrmsEmployeeForm::syncPayScaleGradeFromDesignation($set, $value);
        // Role from designation only — Place of Posting is not collected on Employment Detail.
        $this->syncCreateRoleLevelFromDesignation($value, resetPlaceOfPosting: true);
    }

    public function updatedDataDateOfBirth(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncAppointmentTerms($set, $get, overwriteRetirement: true);
        HrmsEmployeeForm::syncDeputationSuperannuation($set, $get);
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDataJoiningDate(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncAppointmentTerms($set, $get);
        HrmsEmployeeForm::syncDeputationDates($set, $get);
        HrmsEmployeeForm::syncContractDates($set, $get);
        HrmsEmployeeForm::syncFixedTermDates($set, $get);

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($get('employeeTypeId'))
            || HrmsEmployeeForm::isShortTermEmploymentType($get('employeeTypeId'))
            || HrmsEmployeeForm::isDeputationEmploymentType($get('employeeTypeId'))
            || HrmsEmployeeForm::isContractEmploymentType($get('employeeTypeId'))) {
            $this->dispatch('hrms-flatpickr-refresh');
        }
    }

    public function updatedDataInitialDeputationPeriodYears(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncDeputationDates($set, $get);
    }

    public function updatedDataDeputationExtensionYears(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncDeputationExtensionDates($set, $get);
    }

    public function updatedDataDeputationExtendedFrom(): void
    {
        [$set, $get] = $this->dataSetGet();
        HrmsEmployeeForm::syncDeputationExtensionDates($set, $get);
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

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Custom Blade binds to $this->data; prefer Livewire-bound fields over Filament dehydrated state
        // so org placement IDs (orgWingId / directorId / …) are not dropped on create.
        // Snapshot from beforeValidate covers the case where getState() cleared $this->data.
        $data = array_merge($data, $this->data ?? []);
        $data = $this->mergeOrgPlacementSnapshot($data);

        unset($data['pendingDocuments']);

        foreach ([
            'dateOfBirth',
            'governmentServiceEntryDate',
            'joiningDate',
            'dateOfRetirement',
            'deputationCompletionDate',
            'contractInitialExpiryDate',
            'resourcePersonExpiryDate',
        ] as $dateKey) {
            if (array_key_exists($dateKey, $data)) {
                $data[$dateKey] = HrmsEmployeeForm::toStorageDate($data[$dateKey] ?? null);
            }
        }

        if (filled($data['cnic'] ?? null)) {
            $data['cnic'] = HrmsEmployeePersonalInfoRules::normalizeCnic((string) $data['cnic']);
        }
        if (filled($data['phone'] ?? null)) {
            $data['phone'] = HrmsEmployeePersonalInfoRules::normalizeMobile((string) $data['phone']);
        }
        if (filled($data['officePhone'] ?? null)) {
            $data['officePhone'] = HrmsEmployeePersonalInfoRules::normalizeOfficePhone((string) $data['officePhone']);
        }
        if (filled($data['emergencyContactNumber'] ?? null)) {
            $data['emergencyContactNumber'] = HrmsEmployeePersonalInfoRules::normalizeMobile((string) $data['emergencyContactNumber']);
        }

        $data['bioEmpId'] = filled($data['bioEmpId'] ?? null)
            ? trim((string) $data['bioEmpId'])
            : null;

        if (! HrmsAdPortalAccess::canManageEmployeeTypeId($data['employeeTypeId'] ?? null)) {
            abort(403, __('You cannot create employees of this employment type.'));
        }

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto($data['profilePhoto'] ?? null);

        if (($data['maritalStatus'] ?? null) !== 'married') {
            $data['spouseInService'] = null;
            $data['spouseDepartment'] = null;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['governmentServiceEntryDate'] = null;
            $data['previousDepartmentName'] = null;
            $data['previousDesignationWithBps'] = null;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['quotaId'] = null;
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

        // Only Contract (PSDP) and Short Term keep projectId; SPPS / others clear it.
        $data['contractScheme'] = null;
        if (! HrmsEmployeeForm::usesProjectDesignations($data['employeeTypeId'] ?? null)) {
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

        $designation = filled($data['designationId'] ?? null)
            ? HrmsDesignation::query()->find((int) $data['designationId'])
            : null;
        $inferredRole = $this->resolveCreateRoleLevelCode($designation);
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            $data['roleLevelCode'] ?? $inferredRole
        );

        $data = HrmsEmployeeForm::applyReportingManagerToFormData($data);

        if (HrmsOfficeScope::isAdminPool($data['officeScope'] ?? null)) {
            $data['orgRegionalOfficeId'] = null;
            $data['orgSubOfficeId'] = null;
            $data['orgWingId'] = null;
            $data['directorId'] = null;
            $data['deputyDirectorId'] = null;
            $data['assistantDirectorId'] = null;
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        } elseif (
            filled($data['officeScope'] ?? null)
            && filled($data['roleLevelCode'] ?? null)
            && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)
        ) {
            // Place of Posting is set on Posting / Transfer; only normalize when scope is present.
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        } elseif (filled($data['roleLevelCode'] ?? null) && filled($data['officeScope'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        $data = $this->applyEmployeeTypeTerms($data);
        $this->typeDetailFormPayload = $data;
        $data = HrmsEmployeeForm::stripVirtualFormFields($data);
        unset($data['payScaleGrade']);
        $this->assertMutatedOrgPlacementHasTargetSeat($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->record) {
            return;
        }

        $this->record->refresh();
        app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm(
            $this->record,
            $this->typeDetailFormPayload !== [] ? $this->typeDetailFormPayload : $this->data,
        );

        $this->resetErrorBag();
        $this->validateFamilyMembers();
        if ($this->getErrorBag()->isNotEmpty()) {
            // Keep employee created; surface family validation so user can fix on edit if needed.
            \App\Support\HrmsPageAlert::warning(
                __('Employee saved, but family members were not saved. Please review Family Tree on edit.')
            );
        } else {
            $this->syncFamilyMembersForEmployee($this->record);
        }

        HrmsEmployeeExtensionWriter::recordInitialTerm($this->record);

        $credentials = HrmsEmployeeLoginProvisioner::pullLastCredentials();
        if ($credentials === null && ! filled($this->record->uid)) {
            try {
                $credentials = app(HrmsEmployeeLoginProvisioner::class)
                    ->provisionIfNeeded($this->record);
            } catch (\Throwable) {
                $credentials = null;
            }
        }

        app(HrmsEmployeeNotificationService::class)->notifyEmployeeCreated(
            $this->record,
            $credentials !== null
                ? [
                    'username' => $credentials['username'],
                    'password' => $credentials['password'],
                ]
                : null,
        );
    }

    protected function beforeValidate(): void
    {
        $typeId = $this->data['employeeTypeId'] ?? null;
        $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
        $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
        $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
        $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
        $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);

        $rules = array_merge($this->personalTabValidationRules(), [
            'data.employeeTypeId' => ['required'],
        ]);

        if ($isRegular || $isDeputation || $isContract || $isResource || $isShortTerm) {
            $rules['data.designationId'] = ['required'];
            $rules['data.joiningDate'] = ['required', 'string'];
        }

        if ($isDeputation) {
            $rules['data.payScaleGrade'] = ['required', 'string'];
        }

        if ($isRegular) {
            $rules['data.governmentServiceEntryDate'] = ['required', 'string'];
            $rules['data.quotaId'] = ['required'];
            $rules['data.dateOfRetirement'] = ['required', 'string'];
        }

        if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
            $rules['data.projectId'] = ['required'];
        }

        if ($isDeputation) {
            $rules['data.previousDepartmentName'] = ['required', 'string', 'max:255'];
            $rules['data.previousDesignationWithBps'] = ['required', 'string', 'max:255'];
            $rules['data.parentOfficePayScale'] = ['nullable', 'string', 'max:100'];
            $rules['data.occupationalGroupCtp'] = ['nullable', 'string', 'max:255'];
            $rules['data.governmentServiceEntryDate'] = ['required', 'string'];
            $rules['data.dateOfRetirement'] = ['required', 'string'];
            $rules['data.initialDeputationPeriodYears'] = ['required'];
            $rules['data.deputationCompletionDate'] = ['required', 'string'];
            $rules['data.firstTimePostingInNavttc'] = ['required', Rule::in(['yes', 'no'])];
            $rules['data.deputationExtensionYears'] = ['nullable', 'integer', 'min:1', 'max:10'];
            if (($this->data['firstTimePostingInNavttc'] ?? null) === 'no') {
                $rules['data.deputationTermNumber'] = ['required'];
                $rules['data.deputationFileNo'] = ['required', 'string', 'max:100'];
            }
        }

        if ($isContract) {
            $rules['data.initialContractPeriodMonths'] = ['required'];
        }

        try {
            $this->validate($rules, $this->personalTabValidationMessages());
            // Require complete org placement and reject full seats (shared with Edit employment save).
            $this->assertOrgPlacementValidForSave();
        } catch (ValidationException $exception) {
            $this->createTab = $this->createTabForValidationErrors(array_keys($exception->errors()));
            throw $exception;
        }
    }

    protected function getRedirectUrl(): string
    {
        if (! session()->has('alertType')) {
            \App\Support\HrmsPageAlert::success(__('Employee created successfully.'));
        }

        return HrmsEmployeeResource::getUrl('index');
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.orgunits.partials.org-unit-create-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-employee-form-footer w-full hidden']);
    }

    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-employee-form']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employees';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.($resource::getModelLabel() ?? 'Employee'),
        ];
    }
}
