<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeActionModals;
use App\Filament\Resources\HrmsEmployees\Concerns\ProvidesHrmsEmployeeModuleRequiredFormFieldsForMissing;
use App\Filament\Resources\HrmsEmployees\Concerns\ProvidesHrmsEmployeeRequiredFormFieldsForMissing;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeOrgPlacementForm;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeDeputationOuts;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeDisciplinaryRecords;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeMedicalReimbursements;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeTrainings;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\RefGender;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeePersonalInfoRules;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsEmployeeTypeDetail;
use App\Support\HrmsEmployeeTypeDetailWriter;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsValidationAttributes;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use App\Support\HrmsSeatCapacityService;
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
    use ManagesHrmsEmployeeDeputationOuts;
    use ManagesHrmsEmployeeFamilyMembers;
    use ManagesHrmsEmployeeOrgPlacementForm;
    use ManagesHrmsEmployeePendingDocuments;
    use ManagesHrmsEmployeeDisciplinaryRecords;
    use ManagesHrmsEmployeeMedicalReimbursements;
    use ManagesHrmsEmployeeServiceRecords;
    use ManagesHrmsEmployeeTrainings;
    use ProvidesHrmsEmployeeModuleRequiredFormFieldsForMissing;
    use ProvidesHrmsEmployeeRequiredFormFieldsForMissing;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.edit-hrms-employee';

    public string $alertType = '';

    public string $alertMessage = '';

    /**
     * Raw Employment Detail form values retained while virtual fields are stripped.
     *
     * @var array<string, mixed>
     */
    protected array $typeDetailFormPayload = [];

    /**
     * Modules whose forms have been lazy-initialized (avoids rendering empty form arrays).
     *
     * @var array<string, bool>
     */
    public array $readyModules = [];

    /**
     * Bumps wire:key per module so Alpine dropdowns remount with fresh DB data on each open.
     *
     * @var array<string, int>
     */
    public array $moduleReloadEpoch = [];

    /**
     * Only the focused module form HTML is rendered — keeps Add/Remove/Save remorphs fast.
     */
    public ?string $focusedEmployeeModule = null;

    /**
     * Cached header/breadcrumb payload for Edit view (avoid recomputing on every Livewire remorph).
     * Must be public so Livewire persists it across requests (protected was reset every round-trip).
     *
     * @var array<string, mixed>|null
     */
    public ?array $cachedEditViewHeader = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        // Header + personal/employment fill only — heavy collections load when their panel opens.
        $this->getRecord()->loadMissing([
            ...HrmsEmployeeViewData::headerRelations(),
            'familyMembers',
        ]);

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

        $deepLinkModule = HrmsEmployeeModuleCatalog::editModuleKeyFromQuery(
            request()->query('module') ?? request()->query('section')
        );

        if (
            $deepLinkModule !== null
            && $record instanceof HrmsEmployee
            && HrmsEmployeeModuleCatalog::isAvailable($deepLinkModule, $record)
        ) {
            // Dedicated module page ? Edit: hydrate + open the same accordion section.
            $this->ensureModuleFormReady($deepLinkModule);
            $this->js(
                'window.dispatchEvent(new CustomEvent("hrms-employee-panels-open", { detail: { key: '
                .json_encode($deepLinkModule)
                .' } }))'
            );
        } else {
            // Always land on Edit with panels collapsed (SPA / wire:ignore can otherwise restore open state).
            $this->js('window.dispatchEvent(new CustomEvent("hrms-employee-panels-close"))');
        }
    }

    /**
     * Open personal / employment accordion: always reload form data from DB (same Loading� as first open).
     */
    public function focusEmployeeModule(string $moduleKey): void
    {
        $this->focusedEmployeeModule = $moduleKey;
        // Drop other module payloads so the next click's Livewire snapshot stays small/fast.
        $this->releaseInactiveModuleFormState(null);

        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $record->refresh();
            if ($moduleKey === 'personal-information') {
                $record->load('familyMembers');
                $this->hydrateFamilyMembersFromEmployee($record);
            }
        }

        // Shared $this->data for personal + employment — refill from the latest DB row.
        $this->fillForm();

        $this->readyModules[$moduleKey] = true;
        $this->bumpModuleReloadEpoch($moduleKey);
        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    /**
     * Lightweight Livewire ping after load (no module hydrate — that desynced DOM under wire:ignore.self).
     */
    public function warmEditPage(): void
    {
        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    /**
     * Lazy-load / refresh one module form when its accordion opens (Alpine already opened the panel).
     * Every open re-initializes from DB so the panel shows fresh data with Loading�.
     * Does NOT call fillForm() — that remorphs personal/employment and races concurrent opens.
     */
    public function ensureModuleFormReady(string $moduleKey): void
    {
        $this->focusedEmployeeModule = $moduleKey;
        // Clear sibling module state before hydrate — large snapshots delay the *next* click's request.
        $this->releaseInactiveModuleFormState($moduleKey);

        $employeeId = (int) $this->getRecord()->getKey();
        $this->actionEmployeeId = $employeeId;
        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $record->refresh();
            $this->actionEmployeeLabel = trim($record->full_name);
        }

        match ($moduleKey) {
            'posting' => $this->initializePostingForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'extension' => $this->initializeExtensionForm(),
            'death_case' => $this->initializeDeathCaseForm(),
            'disciplinary' => $this->initializeDisciplinaryForm(),
            'deputation' => $this->initializeDeputationForm(),
            'education' => $this->initializeEducationForm(),
            'education_training' => $this->initializeTrainingForm(),
            'documents' => $this->initializeDocumentsForm(),
            'house_requisition' => $this->initializeHouseRequisitionForm(),
            'medical_reimbursement' => $this->initializeMedicalReimbursementForm(),
            'charges' => $this->initializeChargeForm(),
            default => null,
        };

        $this->readyModules[$moduleKey] = true;
        $this->bumpModuleReloadEpoch($moduleKey);
        $this->activeEmployeeActionModal = null;
        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    protected function bumpModuleReloadEpoch(string $moduleKey): void
    {
        $this->moduleReloadEpoch[$moduleKey] = (int) ($this->moduleReloadEpoch[$moduleKey] ?? 0) + 1;
    }

    /**
     * Empty inactive module form public props so Livewire does not re-encode them on every click.
     * Keeps click ? network fast after several accordion opens (Posting, �).
     *
     * @param  string|null  $keepModuleKey  Module to retain; null clears all action-module forms.
     */
    protected function releaseInactiveModuleFormState(?string $keepModuleKey): void
    {
        $formsByModule = [
            'posting' => ['postingForm'],
            'service_records' => ['serviceRecordRows'],
            'extension' => ['extensionForm'],
            'death_case' => ['deathCaseForm', 'existingDeathCases'],
            'charges' => ['chargeForm', 'existingCharges'],
            'disciplinary' => ['disciplinaryForm', 'disciplinaryRows'],
            'deputation' => ['deputationForm'],
            'education' => ['educationForm', 'educationSpecializationRows', 'educationTechnicalQualificationRows', 'existingEducations', 'qualificationOptions'],
            'education_training' => ['trainingForm', 'existingTrainings', 'trainingRows'],
            'documents' => ['documentsForm', 'existingDocuments', 'pendingDocumentTypes', 'pendingDocumentFiles', 'existingDocumentReplacementFiles'],
            'house_requisition' => ['houseRequisitionForm', 'existingHouseRequisitions', 'houseBudgetStatus'],
            'medical_reimbursement' => ['medicalReimbursementForm', 'medicalReimbursementRows', 'existingMedicalReimbursements', 'medicalBudgetStatus'],
        ];

        foreach ($formsByModule as $moduleKey => $properties) {
            if ($keepModuleKey !== null && $moduleKey === $keepModuleKey) {
                continue;
            }
            foreach ($properties as $property) {
                if (property_exists($this, $property)) {
                    $this->{$property} = [];
                }
            }
        }
    }

    public function openEmployeeModuleAction(string $action): void
    {
        $employeeId = (int) $this->getRecord()->getKey();

        if (! $this->prepareEmployeeActionModal($employeeId)) {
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
     * Same pattern as registration_sys: page banner via x-alert.
     */
    protected function notifyEditToast(string $status, string $title, ?string $body = null, ?int $seconds = null): void
    {
        $type = match ($status) {
            'danger', 'error' => 'error',
            'warning' => 'warning',
            'info' => 'info',
            default => 'success',
        };

        $this->alertType = $type;
        $this->alertMessage = filled($body) ? ($title.': '.$body) : $title;
    }

    /**
     * Human-readable labels for nested validation keys (no "data." / form prefixes).
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return HrmsValidationAttributes::all();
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
        $set('initialDeputationPeriodMonths', null);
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
            $set('initialDeputationPeriodMonths', 36);
            $set('firstTimePostingInNavttc', 'yes');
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
        // Do not clear Place of Posting — owned by Posting / Transfer.
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        [$set] = $this->dataSetGet();
        HrmsEmployeeForm::syncPayScaleGradeFromDesignation($set, $value);
        // Sync role only; Place of Posting stays on Posting / Transfer (preserve existing seats).
        $this->syncCreateRoleLevelFromDesignation($value, resetPlaceOfPosting: false);
    }

    protected function orgPlacementExcludeEmployeeId(): ?int
    {
        $record = $this->getRecord();

        return $record instanceof HrmsEmployee ? (int) $record->getKey() : null;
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

    public function updatedDatainitialDeputationPeriodMonths(): void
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
            'data.bioEmpId' => [
                'required',
                'string',
                'max:50',
                Rule::unique('hrms_employees', 'bioEmpId')->ignore($recordId),
            ],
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

        // Validate outside the DB try — let Livewire finish the request cleanly (avoids stuck Save loader).
        try {
            $this->validate($rules, [
                'data.bioEmpId.required' => __('Employee ID is required.'),
                'data.bioEmpId.unique' => __('This Employee ID is already assigned to another employee.'),
                'data.bioEmpId.max' => __('Employee ID may not be greater than :max characters.'),
            ]);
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
            $data['bioEmpId'] = filled($data['bioEmpId'] ?? null)
                ? trim((string) $data['bioEmpId'])
                : null;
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

            // Personal save only updates employee columns. Always reconcile Regular/Deputation
            // retirement from DOB so listing "Employment Ends In" cannot stay on a stale end date
            // (e.g. DOB saved earlier without this sync, or form DOB already matched DB).
            $this->syncRetirementDateFromDateOfBirthAfterPersonalSave();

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
            $this->cachedEditViewHeader = null;
            $this->rememberData();
            $this->fillForm();
            $this->hydrateFamilyMembersFromEmployee($this->record->load('familyMembers'));

            $this->notifyEditToast('success', __('Personal information saved successfully.'));
            $this->dispatch('hrms-scroll-to-top');
            $this->dispatch('hrms-flatpickr-refresh');
            // Family Tree UI is Alpine + wire:ignore — push fresh rows after save.
            $this->js(
                'window.dispatchEvent(new CustomEvent("hrms-family-members-hydrate", { detail: { rows: '
                .json_encode($this->familyMemberRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)
                .' } }))'
            );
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
     * Persist DOB-derived superannuation onto type-detail rows used by Employment Ends In.
     * Personal Information save does not run Employment Detail sync by default.
     */
    protected function syncRetirementDateFromDateOfBirthAfterPersonalSave(): void
    {
        $employee = $this->record;
        if (! $employee instanceof HrmsEmployee) {
            return;
        }

        $typeId = $employee->employeeTypeId;
        $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
        $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
        if (! $isRegular && ! $isDeputation) {
            return;
        }

        $employee->loadMissing(['employeeType', 'regularDetail', 'deputationIn']);

        $ageYears = $isRegular
            ? (int) ($employee->employeeType?->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
            : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;

        $retirementYmd = HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth, $ageYears);
        if (! filled($retirementYmd)) {
            return;
        }

        $currentEnd = $isRegular
            ? $employee->regularDetail?->dateOfRetirement?->toDateString()
            : ($employee->deputationIn?->dateOfRetirement?->toDateString());

        // Skip write when already aligned (keeps personal saves cheap).
        if ($currentEnd === $retirementYmd) {
            $this->data['dateOfRetirement'] = \Carbon\Carbon::parse($retirementYmd)->format('d-m-Y');
            $remaining = HrmsEmployeeTypeTerms::remainingUntilLabel($retirementYmd);
            if (filled($remaining)) {
                $this->data['duration'] = $remaining;
            }

            return;
        }

        // Only override retirement; TypeDetailWriter falls back to employee accessors for other fields.
        $form = [
            'employeeTypeId' => $typeId,
            'dateOfBirth' => $employee->dateOfBirth?->toDateString(),
            'dateOfRetirement' => $retirementYmd,
        ];

        app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm($employee, $form);

        $employee->unsetRelation('regularDetail');
        $employee->unsetRelation('deputationIn');
        $employee->refresh();
        $employee->loadMissing(['employeeType', 'regularDetail', 'deputationIn']);

        $this->data['dateOfRetirement'] = \Carbon\Carbon::parse($retirementYmd)->format('d-m-Y');
        $remaining = HrmsEmployeeTypeTerms::remainingUntilLabel($retirementYmd);
        if (filled($remaining)) {
            $this->data['duration'] = $remaining;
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

            $rules = [
                'data.employeeTypeId' => ['required'],
            ];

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
                $rules['data.initialDeputationPeriodMonths'] = ['required'];
                $rules['data.deputationCompletionDate'] = ['required', 'string'];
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

            $this->assertOrgPlacementValidForSave();

            $this->beginDatabaseTransaction();
            $transactionStarted = true;
            $this->typeDetailFormPayload = $this->data;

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

            // Place of Posting / org seats are not part of Employment Detail — do not overwrite them.
            $merged = array_merge($this->record->attributesToArray(), $data);
            $merged = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($merged));
            $data = array_intersect_key($merged, array_flip(self::employmentDetailSaveKeys()));
            unset($data['payScaleGrade']);

            $this->record->update($data);
            $this->record->refresh();
            app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm(
                $this->record,
                $this->typeDetailFormPayload,
            );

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
            'bioEmpId',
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
        // Place of Posting / org seat FKs are saved via Posting / Transfer only.
        return [
            'employeeTypeId',
            'designationId',
            'joiningDate',
        ];
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->successNotification(null)
                ->after(function (HrmsEmployee $record): void {
                    HrmsEmployeeResource::flashDisableSuccess($record);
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
            'initialDeputationPeriodMonths',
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

        $fillDesignation = filled($data['designationId'] ?? null)
            ? \App\Models\HrmsDesignation::query()->with('orgType')->find((int) $data['designationId'])
            : null;
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            \App\Support\HrmsDesignationPlacement::roleLevelCodeForDesignation($fillDesignation)
            ?? ($data['roleLevelCode'] ?? null)
        );
        $data = NavttcHqHierarchyMapper::fillOfficeScopeKeys($data);

        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = array_merge(
                $data,
                NavttcHqHierarchyMapper::hierarchyKeysFromEmployee(
                    $data['roleLevelCode'] ?? null,
                    isset($data['orgWingId']) ? (int) $data['orgWingId'] : null,
                    isset($data['directorId']) ? (int) $data['directorId'] : null,
                    isset($data['deputyDirectorId']) ? (int) $data['deputyDirectorId'] : null,
                    isset($data['assistantDirectorId']) ? (int) $data['assistantDirectorId'] : null,
                ),
            );
        } else {
            $placement = [
                'orgHeadId' => $data['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                'orgWingId' => $data['orgWingId'] ?? null,
                'directorId' => $data['directorId'] ?? null,
                'deputyDirectorId' => $data['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $data['assistantDirectorId'] ?? null,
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
            $data = HrmsEmployeeTypeDetail::hydrateFormData($this->record, $data);

            $terms = HrmsEmployeeTypeTerms::resolveForEmployee($this->record);
            if (filled($terms['duration'])) {
                $data['duration'] = $terms['duration'];
            }
            if (filled($terms['dateOfRetirement'])) {
                $data['dateOfRetirement'] = $terms['dateOfRetirement'];
            }

            $typeId = $data['employeeTypeId'] ?? $this->record->employeeTypeId;
            if (HrmsEmployeeForm::isRegularEmploymentType($typeId)
                || HrmsEmployeeForm::isDeputationEmploymentType($typeId)
            ) {
                if (blank($data['dateOfRetirement'] ?? null)) {
                    $ageYears = HrmsEmployeeForm::isRegularEmploymentType($typeId)
                        ? (int) ($this->record->employeeType?->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
                        : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;
                    $computedRetirement = HrmsEmployeeTypeTerms::serviceRetirementDate(
                        $data['dateOfBirth'] ?? $this->record->dateOfBirth,
                        $ageYears,
                    );
                    if (filled($computedRetirement)) {
                        $data['dateOfRetirement'] = $computedRetirement;
                    }
                }

                $remaining = HrmsEmployeeTypeTerms::remainingUntilLabel($data['dateOfRetirement'] ?? null);
                if (filled($remaining)) {
                    $data['duration'] = $remaining;
                }
            }
        }

        // Short Term uses SPPS designations without a project.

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
            'deputationExtendedFrom',
            'deputationExpiryDate',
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
        $this->typeDetailFormPayload = array_merge($data, $this->data ?? []);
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
            $data['initialDeputationPeriodMonths'] = null;
            $data['deputationCompletionDate'] = null;
            $data['firstTimePostingInNavttc'] = null;
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        } elseif (($data['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        }

        // Project-scoped types (PSDP / SPPS / Short Term) keep projectId; others clear it.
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

        $designation = filled($data['designationId'] ?? null)
            ? \App\Models\HrmsDesignation::query()->find((int) $data['designationId'])
            : null;
        $inferredRole = $this->resolveCreateRoleLevelCode($designation);
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            $data['roleLevelCode'] ?? $inferredRole
        );

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        // Org placement is owned by Posting / Transfer — only normalize when Place of Posting is set.
        if (filled($data['officeScope'] ?? null)) {
            if (filled($data['roleLevelCode'] ?? null) && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
                $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
            } elseif (($data['roleLevelCode'] ?? null) === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
                $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
            } elseif (filled($data['roleLevelCode'] ?? null)) {
                HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
                HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
                $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
            }
        }

        $data = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));
        unset($data['payScaleGrade']);

        return $data;
    }

    protected function beforeValidate(): void
    {
        $roleCode = $this->data['roleLevelCode'] ?? null;

        // Employment information (role / organogram) is temporarily commented out.
        if (! filled($roleCode)) {
            return;
        }

        // Place of Posting is owned by Posting / Transfer — skip when not set yet.
        if (! filled($this->data['officeScope'] ?? null)) {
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

                $currentEmployeeId = ($this->getRecord() instanceof HrmsEmployee) ? (int) $this->getRecord()->id : null;
                [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData($this->data);

                if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId, $currentEmployeeId)) {
                    $this->addError('navttcWing', 'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy ? '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.');

                    return;
                }
            } else {
                $placement = [
                    'orgHeadId' => $this->data['orgHeadId'] ?? null,
                    'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                    'orgWingId' => $this->data['orgWingId'] ?? null,
                    'directorId' => $this->data['directorId'] ?? null,
                    'deputyDirectorId' => $this->data['deputyDirectorId'] ?? null,
                    'assistantDirectorId' => $this->data['assistantDirectorId'] ?? null,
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
            'directorId' => $this->data['directorId'] ?? null,
            'deputyDirectorId' => $this->data['deputyDirectorId'] ?? null,
            'assistantDirectorId' => $this->data['assistantDirectorId'] ?? null,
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

        $currentEmployeeId = ($this->getRecord() instanceof HrmsEmployee) ? (int) $this->getRecord()->id : null;
        [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData($this->data);

        if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId, $currentEmployeeId)) {
            $this->addError('orgWingId', 'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy ? '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.');
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm(
            $record->refresh(),
            $this->typeDetailFormPayload !== [] ? $this->typeDetailFormPayload : $this->data,
        );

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

    /**
     * Keep the accordion that owns field errors open so messages stay under inputs
     * (Edit Employee no longer shows a page-top validation list).
     */
    public function dehydrateOpenEmployeePanelsWithErrors(): void
    {
        if ($this->getErrorBag()->isEmpty()) {
            return;
        }

        $employmentKeys = array_flip(self::employmentDetailSaveKeys());
        $panels = [];

        foreach (array_keys($this->getErrorBag()->messages()) as $field) {
            $field = (string) $field;

            $panel = match (true) {
                str_starts_with($field, 'familyMemberRows.') => 'personal-information',
                str_starts_with($field, 'extensionForm.') => 'extension',
                str_starts_with($field, 'postingForm.') => 'posting',
                str_starts_with($field, 'serviceRecordRows.') => 'service_records',
                str_starts_with($field, 'deathCaseForm.') => 'death_case',
                str_starts_with($field, 'chargeForm.') => 'charges',
                str_starts_with($field, 'disciplinaryForm.'),
                str_starts_with($field, 'disciplinaryRows.') => 'disciplinary',
                str_starts_with($field, 'deputationForm.'),
                str_starts_with($field, 'deputationRows.') => 'deputation',
                str_starts_with($field, 'educationForm.')
                || str_starts_with($field, 'educationSpecializationRows.')
                || str_starts_with($field, 'educationTechnicalQualificationRows.') => 'education',
                str_starts_with($field, 'trainingForm.'),
                str_starts_with($field, 'trainingRows.') => 'education_training',
                str_starts_with($field, 'pendingDocument') => 'documents',
                str_starts_with($field, 'houseRequisitionForm.') => 'house_requisition',
                str_starts_with($field, 'medicalReimbursementForm.')
                || str_starts_with($field, 'medicalReimbursementRows.') => 'medical_reimbursement',
                str_starts_with($field, 'data.') => isset($employmentKeys[substr($field, 5)])
                    ? 'employment-detail'
                    : 'personal-information',
                default => null,
            };

            if ($panel !== null) {
                $panels[$panel] = true;
            }
        }

        if ($panels === []) {
            return;
        }

        $this->js(
            'window.dispatchEvent(new CustomEvent("hrms-employee-panel-open", { detail: { panels: '
            .json_encode(array_keys($panels))
            .' } }))'
        );
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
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
        /** @var \App\Models\HrmsEmployee $employee */
        $employee = $this->getRecord();

        if ($this->cachedEditViewHeader === null) {
            $resource = static::getResource();
            $plural = $resource::getPluralModelLabel() ?? 'Employee';
            $employee->loadMissing(HrmsEmployeeViewData::headerRelations());

            $this->cachedEditViewHeader = [
                'sectionLabel' => $plural,
                'pageLabel' => __('Edit'),
                'listUrl' => $resource::getUrl('index'),
                'viewUrl' => $resource::canView($employee)
                    ? $resource::getUrl('view', ['record' => $employee])
                    : null,
                'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
                'headingName' => HrmsEmployeeViewData::headingName($employee),
                'placementSteps' => HrmsEmployeeViewData::placementSteps($employee),
                'placementPath' => HrmsEmployeeViewData::placementPath($employee),
                'wingLabel' => HrmsEmployeeViewData::wingLabel($employee),
                'upperHierarchyPath' => HrmsEmployeeViewData::upperHierarchyPath($employee),
            ];
        }

        return array_merge($this->cachedEditViewHeader, [
            'employee' => $employee,
        ]);
    }
}
