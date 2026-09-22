<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Services\Hrms\HrmsEmployeeLoginProvisioner;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Services\HrmsEmployeeFileNumber;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeAppointmentPeriodWriter;
use App\Support\HrmsEmployeeDeputationWriter;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsOrganogram;
use App\Support\HrmsEmployeePersonalInfoRules;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsValidationAttributes;
use App\Support\HrmsSeatCapacityService;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;

class CreateHrmsEmployee extends CreateRecord
{
    use AppliesHrmsEmployeeTypeTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeFamilyMembers;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $options = HrmsAdPortalAccess::employmentTypeSelectOptions();
        $preferred = HrmsEmployeeType::defaultEmploymentDetailTypeId();
        $defaultType = ($preferred !== null && array_key_exists($preferred, $options))
            ? $preferred
            : (array_key_first($options) !== null ? (int) array_key_first($options) : null);

        $this->data['employeeTypeId'] = $this->data['employeeTypeId'] ?? $defaultType;
        $this->data['maritalStatus'] = $this->data['maritalStatus'] ?? null;
        $this->data['status'] = $this->data['status'] ?? 'active';
        $this->data['officeScope'] = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (blank($this->data['empNumber'] ?? null)) {
            $this->data['empNumber'] = HrmsEmployeeFileNumber::next();
        }

        if (HrmsEmployeeForm::isContractEmploymentType($this->data['employeeTypeId'] ?? null)) {
            if (HrmsEmployeeForm::isContractSpps($this->data['employeeTypeId'] ?? null)) {
                $this->data['contractScheme'] = $this->data['contractScheme'] ?? 'spps';
            } else {
                $this->data['contractScheme'] = $this->data['contractScheme'] ?? 'psdp';
            }
            $this->data['initialContractPeriodMonths'] = $this->data['initialContractPeriodMonths'] ?? 12;
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($this->data['employeeTypeId'] ?? null)) {
            $this->data['initialDeputationPeriodYears'] = $this->data['initialDeputationPeriodYears'] ?? 3;
        }

        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($this->data['employeeTypeId'] ?? null)
            || HrmsEmployeeForm::isShortTermEmploymentType($this->data['employeeTypeId'] ?? null)
        ) {
            $this->data['resourcePersonTermDays'] = $this->data['resourcePersonTermDays'] ?? 89;
        }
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
            $set('initialDeputationPeriodYears', 3);
            $set('firstTimePostingInNavttc', 'yes');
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

    public function updatedDataOfficeScope(): void
    {
        $this->data['orgRegionalOfficeId'] = null;
        $this->data['orgSubOfficeId'] = null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgRegionalOfficeId(): void
    {
        $this->data['orgSubOfficeId'] = null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgSubOfficeId(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgWingId(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
    }

    public function updatedDataOrgSectionId(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    }

    public function updatedDataOrgSubSection1Id(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    }

    public function createOrgPlacementVisible(): bool
    {
        $roleCode = $this->createOrgRoleLevelCode();

        return filled($roleCode) && NavttcHqHierarchy::isHqPostRole($roleCode);
    }

    public function createOrgRoleLevelCode(): ?string
    {
        $fromData = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($this->data['roleLevelCode'] ?? null);
        if (filled($fromData)) {
            return $fromData;
        }

        $designationId = $this->data['designationId'] ?? null;
        if (! filled($designationId)) {
            return null;
        }

        $designation = HrmsDesignation::query()->find((int) $designationId);

        return $this->resolveCreateRoleLevelCode($designation);
    }

    public function createOrgLevelVisible(string $level): bool
    {
        if (HrmsOfficeScope::isAdminPool($this->data['officeScope'] ?? null)) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->createOrgRoleLevelCode(), $level);
    }

    public function createOrgLevelRequired(string $level): bool
    {
        return $this->createOrgLevelVisible($level);
    }

    /**
     * @return array<int|string, string>
     */
    public function createOrgOptions(string $level): array
    {
        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->createWingParentId();
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->data[$parentField] ?? null))
                ? (int) $this->data[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->createOrgRoleLevelCode()),
            $officeScope,
        );

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($this->createOrgRoleLevelCode());
        if ($targetLevel === $level) {
            $options = HrmsSeatCapacityService::filterVacantOptions($level, $options);
        }

        return $options;
    }

    protected function createWingParentId(): ?int
    {
        $scope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($this->data['orgRegionalOfficeId'] ?? null)
                ? (int) $this->data['orgRegionalOfficeId']
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($this->data['orgSubOfficeId'] ?? null)
                ? (int) $this->data['orgSubOfficeId']
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    protected function resolveCreateRoleLevelCode(?HrmsDesignation $designation): ?string
    {
        if (! $designation) {
            return null;
        }

        if (filled($designation->roleLevelCode)) {
            return HrmsNavttcRoleLevels::normalizeEmployeeFormRole((string) $designation->roleLevelCode);
        }

        return HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            HrmsDesignationPlacement::inferRoleCodeFromName((string) $designation->name)
        );
    }

    protected function syncCreateRoleLevelFromDesignation(mixed $designationId): void
    {
        if (! filled($designationId)) {
            $this->data['roleLevelCode'] = null;
            $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);

            return;
        }

        $designation = HrmsDesignation::query()->find((int) $designationId);
        $this->data['roleLevelCode'] = $this->resolveCreateRoleLevelCode($designation);
    }

    protected function clearCreateOrgFromLevel(string $fromLevel): void
    {
        $clear = false;

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            if ($level === $fromLevel) {
                $clear = true;
            }

            if (! $clear) {
                continue;
            }

            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            if ($field && $field !== 'orgHeadId') {
                $this->data[$field] = null;
            }
        }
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
        // Custom Blade binds to $this->data; merge so create still works without Filament field components.
        $data = array_merge($this->data ?? [], $data);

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

        if (! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            $data['projectId'] = null;
        } elseif (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
        } elseif (($data['contractScheme'] ?? null) === 'spps') {
            $data['projectId'] = null;
        } elseif (($data['contractScheme'] ?? null) !== 'psdp') {
            $data['contractScheme'] = null;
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
            $hasOrgIds = filled($data['orgWingId'] ?? null)
                || filled($data['orgSectionId'] ?? null)
                || filled($data['orgSubSection1Id'] ?? null)
                || filled($data['orgSubSection2Id'] ?? null);

            if ($hasOrgIds) {
                $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
            } else {
                $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
            }
        } elseif (filled($data['roleLevelCode'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        return HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));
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
            Notification::make()
                ->warning()
                ->title(__('Employee saved, but family members were not saved. Please review Family Tree on edit.'))
                ->send();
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
        $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $this->data['contractScheme'] ?? null);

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
            'data.employeeTypeId' => ['required'],
        ];

        if (($this->data['maritalStatus'] ?? null) === 'married' && ($this->data['spouseInService'] ?? null) === 'yes') {
            $rules['data.spouseDepartment'] = ['required', 'string', 'max:250'];
        }

        if (($this->data['dualNationality'] ?? null) === 'yes') {
            $rules['data.dualNationalityCountry'] = ['required', 'string', 'max:100'];
        }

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
            $rules['data.previousDepartmentName'] = ['required', 'string', 'max:255'];
            $rules['data.previousDesignationWithBps'] = ['required', 'string', 'max:255'];
            $rules['data.parentOfficePayScale'] = ['nullable', 'string', 'max:100'];
            $rules['data.occupationalGroupCtp'] = ['nullable', 'string', 'max:255'];
            $rules['data.governmentServiceEntryDate'] = ['required', 'string'];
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

        $this->validate($rules);

        $roleCode = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            $this->data['roleLevelCode'] ?? $this->createOrgRoleLevelCode()
        );
        $this->data['roleLevelCode'] = $roleCode;

        if (! filled($roleCode)) {
            return;
        }

        if (! filled($this->data['officeScope'] ?? null)) {
            $this->data['officeScope'] = HrmsOfficeScope::HEAD_OFFICE;
        }

        $officeScope = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (HrmsOfficeScope::isAdminPool(is_string($officeScope) ? $officeScope : null)) {
            return;
        }

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            $hasOrgIds = filled($this->data['orgWingId'] ?? null)
                || filled($this->data['orgSectionId'] ?? null)
                || filled($this->data['orgSubSection1Id'] ?? null)
                || filled($this->data['orgSubSection2Id'] ?? null);

            if ($hasOrgIds || ! filled($this->data['navttcWing'] ?? null)) {
                $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                    [
                        'orgHeadId' => HrmsOrganogram::headUnitId(),
                        'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                        'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                        'orgWingId' => $this->data['orgWingId'] ?? null,
                        'orgSectionId' => $this->data['orgSectionId'] ?? null,
                        'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
                        'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
                    ],
                    $roleCode,
                    is_string($officeScope) ? $officeScope : null,
                );

                if ($message) {
                    $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode);
                    $errorField = $targetLevel
                        ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? 'orgSubSection2Id')
                        : 'orgSubSection2Id';
                    $this->addError('data.'.$errorField, $message);
                    $this->halt();
                }

                [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData([
                    'roleLevelCode' => $roleCode,
                    'officeScope' => $officeScope,
                    'orgWingId' => $this->data['orgWingId'] ?? null,
                    'orgSectionId' => $this->data['orgSectionId'] ?? null,
                    'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
                    'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
                ]);

                if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId)) {
                    $this->addError(
                        'data.'.(HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$capLevel] ?? 'orgSubSection2Id'),
                        'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy → '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.'
                    );
                    $this->halt();
                }

                return;
            }

            if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
                $message = NavttcHqHierarchy::validateSelection(
                    $roleCode,
                    $this->data['navttcWing'] ?? null,
                    $this->data['navttcDirector'] ?? null,
                    $this->data['navttcDd'] ?? null,
                    $this->data['navttcAdPost'] ?? null,
                );

                if ($message) {
                    $this->addError('data.navttcAdPost', $message);
                    $this->halt();
                }

                [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData($this->data);

                if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId)) {
                    $this->addError('data.navttcAdPost', 'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy → '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.');
                    $this->halt();
                }
            }

            return;
        }

        if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
            $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                [
                    'orgHeadId' => HrmsOrganogram::headUnitId(),
                    'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                    'orgWingId' => $this->data['orgWingId'] ?? null,
                    'orgSectionId' => $this->data['orgSectionId'] ?? null,
                    'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
                    'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
                ],
                $roleCode,
                is_string($officeScope) ? $officeScope : null,
            );

            if ($message) {
                $this->addError('data.orgSubSection2Id', $message);
                $this->halt();
            }

            [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData($this->data);

            if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId)) {
                $this->addError('data.orgSubSection2Id', 'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy → '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.');
                $this->halt();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        session()->flash('success', 'Employee created successfully.');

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
        $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $this->data['contractScheme'] ?? null);

        $fields = [
            'fullName' => 'Full Name',
            'empNumber' => 'File Number',
            'maritalStatus' => 'Marital status',
            'email' => 'Email Address (Personal)',
            'phone' => 'Mobile Number',
            'emergencyContactNumber' => 'Emergency contact number',
            'cnic' => 'CNIC No.',
            'dateOfBirth' => 'Date of Birth',
            'domicileProvinceId' => 'Domicile (Province)',
            'gender' => 'Gender',
            'bloodGroup' => 'Blood group',
            'address' => 'Residential/Postal Address',
            'employeeTypeId' => 'Type of Employment',
        ];

        if (($this->data['maritalStatus'] ?? null) === 'married' && ($this->data['spouseInService'] ?? null) === 'yes') {
            $fields['spouseDepartment'] = 'Name of department with city';
        }

        if (($this->data['dualNationality'] ?? null) === 'yes') {
            $fields['dualNationalityCountry'] = 'Name of the Country';
        }

        if ($isPsdp || $isShortTerm) {
            $fields['projectId'] = 'Project Name';
        }

        if ($isRegular || $isDeputation || $isContract || $isResource || $isShortTerm) {
            $fields['designationId'] = $isDeputation ? 'Deputation against the post of' : 'Designation';
            $fields['joiningDate'] = 'Date of joining in NAVTTC';
        }

        if ($isRegular) {
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['quotaId'] = 'Quota';
        }

        if ($isRegular || $isDeputation || $isContract || $isShortTerm) {
            $fields['payScaleGrade'] = $isDeputation ? 'Pay Scale in NAVTTC' : 'Pay Scale Grade';
        }

        if ($isDeputation) {
            $fields['previousDepartmentName'] = 'Parent Office';
            $fields['previousDesignationWithBps'] = 'Designation in parent office';
            $fields['governmentServiceEntryDate'] = 'Date of Entry into Government Service';
            $fields['initialDeputationPeriodYears'] = 'Initial deputation period (in years)';
            $fields['firstTimePostingInNavttc'] = 'Whether it is first time posting in NAVTTC?';
            if (($this->data['firstTimePostingInNavttc'] ?? null) === 'no') {
                $fields['deputationTermNumber'] = 'If No (Term: 2nd, 3rd..)';
                $fields['deputationFileNo'] = 'File No.';
            }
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
