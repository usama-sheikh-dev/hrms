<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeOrgPlacementForm;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Services\Hrms\HrmsEmployeeLoginProvisioner;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Services\HrmsEmployeeFileNumber;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeAppointmentPeriodWriter;
use App\Support\HrmsEmployeeDeputationWriter;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsOrganogram;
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

        // Leave Type of Employment empty so the dropdown shows its placeholder
        // ("Select Employment Type") like other create-form selects.
        $this->data['employeeTypeId'] = $this->data['employeeTypeId'] ?? null;
        $this->data['maritalStatus'] = $this->data['maritalStatus'] ?? null;
        $this->data['status'] = $this->data['status'] ?? 'active';
        $this->data['officeScope'] = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (blank($this->data['empNumber'] ?? null)) {
            $this->data['empNumber'] = HrmsEmployeeFileNumber::next();
        }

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
        $this->validate($this->personalTabValidationRules());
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
            'data.maritalStatus' => ['required', Rule::in(['single', 'married'])],
            'data.email' => ['required', 'email', 'max:150', Rule::unique('hrms_employees', 'email')],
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

        return $rules;
    }

    /**
     * @param  list<string>  $errorKeys
     */
    protected function createTabForValidationErrors(array $errorKeys): string
    {
        $personalPrefixes = [
            'data.fullName',
            'data.empNumber',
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
        $set('orgSectionId', null);
        $set('orgSubSection1Id', null);
        $set('orgSubSection2Id', null);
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
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        [$set] = $this->dataSetGet();
        HrmsEmployeeForm::syncPayScaleGradeFromDesignation($set, $value);
        $this->syncCreateRoleLevelFromDesignation($value);
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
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
        // so org placement IDs (orgWingId / orgSectionId / …) are not dropped on create.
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

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            $data['roleLevelCode'] ?? $this->resolveCreateRoleLevelCode(
                filled($data['designationId'] ?? null)
                    ? HrmsDesignation::query()->find((int) $data['designationId'])
                    : null
            )
        );

        if (! filled($data['officeScope'] ?? null)) {
            $data['officeScope'] = HrmsOfficeScope::HEAD_OFFICE;
        }

        $data = HrmsEmployeeForm::applyReportingManagerToFormData($data);

        if (HrmsOfficeScope::isAdminPool($data['officeScope'] ?? null)) {
            $data['orgRegionalOfficeId'] = null;
            $data['orgSubOfficeId'] = null;
            $data['orgWingId'] = null;
            $data['orgSectionId'] = null;
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        } elseif (filled($data['roleLevelCode'] ?? null) && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            // Always prefer explicit org IDs from the Blade cascade (merged/snapshot above).
            // Do not fall back to name-key mapper when IDs were selected — empty dehydrated
            // state used to skip normalize and leave seats unoccupied in capacity counts.
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        } elseif (filled($data['roleLevelCode'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        $data = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));
        $this->assertMutatedOrgPlacementHasTargetSeat($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->record) {
            return;
        }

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

        HrmsEmployeeAppointmentPeriodWriter::recordInitialTerm($this->record);
        HrmsEmployeeDeputationWriter::syncFromEmployeeForm($this->record, $this->data ?? []);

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

        if ($isRegular || $isDeputation || $isContract || $isShortTerm) {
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
            $this->validate($rules);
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

    /**
     * Required personal-tab fields for Alpine Next button + "Missing:" line.
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredPersonalFormFieldsForMissing(): array
    {
        return [
            'fullName' => 'Full Name',
            'empNumber' => 'File Number',
            'maritalStatus' => 'Marital Status',
            'email' => 'Personal Email Address',
            'phone' => 'Mobile Number',
            'emergencyContactNumber' => 'Emergency Contact Number',
            'cnic' => 'CNIC Number',
            'dateOfBirth' => 'Date of Birth',
            'domicileProvinceId' => 'Domicile Province',
            'gender' => 'Gender',
            'bloodGroup' => 'Blood Group',
            'address' => 'Residential/Postal Address',
            // Conditional — filtered client-side via isFieldRequired when not applicable.
            'spouseDepartment' => 'Name of Department with City',
            'dualNationalityCountry' => 'Name of the Country',
        ];
    }

    /**
     * Required fields for Alpine "Missing:" line (org-unit / deputy-directors create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        $typeId = $this->data['employeeTypeId'] ?? null;
        $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
        $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
        $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
        $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
        $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);

        $fields = array_merge($this->getRequiredPersonalFormFieldsForMissing(), [
            'employeeTypeId' => 'Type of Employment',
        ]);

        if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
            $fields['projectId'] = 'Project Name';
        }

        if ($isRegular || $isDeputation || $isContract || $isResource || $isShortTerm) {
            $fields['designationId'] = $isDeputation ? 'Deputation against the post of' : 'Designation';
            $fields['joiningDate'] = 'Date of joining in NAVTTC';
        }

        if ($isRegular) {
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['quotaId'] = 'Quota';
            $fields['dateOfRetirement'] = 'Date of Superannuation / Retirement';
        }

        if ($isRegular || $isDeputation || $isContract || $isShortTerm) {
            $fields['payScaleGrade'] = $isDeputation ? 'Pay Scale in NAVTTC' : 'Pay Scale Grade';
        }

        if ($isDeputation) {
            $fields['previousDepartmentName'] = 'Parent Office';
            $fields['previousDesignationWithBps'] = 'Designation in parent office';
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['dateOfRetirement'] = 'Date of Superannuation / Retirement';
            $fields['initialDeputationPeriodYears'] = 'Initial deputation period (in years)';
            $fields['firstTimePostingInNavttc'] = 'Whether it is first time posting in NAVTTC?';
            // Always listed; Alpine isFieldRequired gates these when firstTimePostingInNavttc === 'no'.
            $fields['deputationTermNumber'] = 'If No (Term: 2nd, 3rd..)';
            $fields['deputationFileNo'] = 'File No.';
        }

        if ($isContract) {
            $fields['initialContractPeriodMonths'] = 'Initial Contract period (in months)';
        }

        return $fields;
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
