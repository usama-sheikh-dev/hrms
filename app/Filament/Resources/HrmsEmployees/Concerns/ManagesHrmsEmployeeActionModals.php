<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDeputation;
use App\Models\HrmsEmployeeAppointmentPeriod;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDeathCase;
use App\Models\HrmsEmployeeDocument;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeEducation;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeTraining;
use App\Models\HrmsEmployeeTransfer;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsProject;
use App\Models\HrmsQualification;
use App\Models\HrmsQuota;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Services\Hrms\HrmsHospitalRegistrationFormService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDeathCaseOptions;
use App\Support\HrmsDisciplinaryPenalties;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeEmploymentTypeChange;
use App\Support\HrmsEmployeeAppointmentPeriodWriter;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeTypeTerms;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsFyBudgetService;
use App\Support\HrmsMedicalReimbursementOptions;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsReportingOrgPlacement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\HrmsPostingChargeTypes;
use App\Support\HrmsPostingOps;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsEmployeeTransferPlacement;
use App\Support\HrmsEmployeeRecordStorage;
use App\Support\HrmsOrganogram;
use App\Support\HrmsEmployeeSanctionedStrengthCapacity;
use App\Support\HrmsSeatCapacityService;
use App\Support\HrmsSelectOptions;
use App\Support\NavttcHqHierarchy;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

trait ManagesHrmsEmployeeActionModals
{
    public ?int $actionEmployeeId = null;

    public string $actionEmployeeLabel = '';

    public ?string $activeEmployeeActionModal = null;

    public ?string $employeeActionNotice = null;

    /** When true (Edit page), module forms render inline and action modals stay closed. */
    public bool $employeeModulesInline = false;

    protected function shouldPrefillActionFormsFromExistingRecords(): bool
    {
        return (bool) $this->employeeModulesInline;
    }

    /** @var array<string, mixed> */
    public array $postingForm = [];

    /** @var array<string, mixed> */
    public array $disciplinaryForm = [];

    /** Bumped on init/save so wire:ignore disciplinary dropdowns remount cleanly. */
    public int $disciplinaryFormEpoch = 0;

    public ?int $editingDisciplinaryId = null;

    /** @var array<string, mixed> */
    public array $transferForm = [];

    /** Bumped on init/save so wire:ignore placement dropdowns remount with fresh values. */
    public int $transferFormEpoch = 0;

    /**
     * When a transfer placement parent is re-synced to the same value (dropdown remount),
     * skip clearing descendants so From prefill is not wiped.
     *
     * @var array<string, bool>
     */
    protected array $transferPendingCascadeClear = [];

    /** @var array<string, mixed> */
    public array $deputationForm = [];

    /** Bumped on init/save so deferred deputation inputs remount with seeded values. */
    public int $deputationFormEpoch = 0;

    /** @var array<string, mixed> */
    public array $trainingForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingTrainings = [];

    /** @var array<string, mixed> */
    public array $houseRequisitionForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingHouseRequisitions = [];

    /** @var array<string, mixed> */
    public array $medicalReimbursementForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingMedicalReimbursements = [];

    /**
     * Dynamic FY Budget Status for Medical Reimbursement (org-wide).
     *
     * @var array<string, mixed>
     */
    public array $medicalBudgetStatus = [];

    /**
     * Dynamic FY Budget Status for House Requisition (org-wide).
     *
     * @var array<string, mixed>
     */
    public array $houseBudgetStatus = [];

    /** @var array<string, mixed> */
    public array $extensionForm = [];

    /** @var array<string, mixed> */
    public array $employmentTypeChangeForm = [];

    /** @var array<string, mixed> */
    public array $documentsForm = [];

    /**
     * Saved employee documents shown in More → Documents (and Edit Documents).
     *
     * @var list<array{id: int, documentType: string, fileName: string, filePath: string, uploadedAt: string}>
     */
    public array $existingDocuments = [];

    /** @var array<string, mixed> */
    public array $educationForm = [];

    /** Bumped on init/save so wire:ignore education dropdowns remount cleanly. */
    public int $educationFormEpoch = 0;

    public ?int $editingEducationId = null;

    /**
     * Kept for Livewire snapshot compatibility (education list moved to profile).
     *
     * @var list<array<string, mixed>>
     */
    public array $existingEducations = [];

    /** @var array<int, string> */
    public array $qualificationOptions = [];

    /** @var array<string, mixed> */
    public array $deathCaseForm = [];

    /** Bumped on init/save so wire:ignore death-case dropdowns remount cleanly. */
    public int $deathCaseFormEpoch = 0;

    public ?int $editingDeathCaseId = null;

    public ?string $deathCaseExistingDocumentPath = null;

    /** @var list<array<string, mixed>> */
    public array $existingDeathCases = [];

    public mixed $deathCaseDocumentFile = null;

    /** @var array<string, mixed> */
    public array $hospitalRegistrationForm = [];

    public function openMoreActionsModal(int $employeeId): void
    {
        if (! $this->prepareEmployeeActionModal($employeeId)) {
            return;
        }

        $this->resetEmployeeActionForms();
        $this->employeeActionNotice = null;
        $this->activeEmployeeActionModal = 'picker';
    }

    public function selectEmployeeMoreAction(string $action): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $this->employeeActionNotice = null;

        match ($action) {
            'posting' => $this->initializePostingForm(),
            'disciplinary' => $this->initializeDisciplinaryForm(),
            'transfer' => $this->initializeTransferForm(),
            'deputation' => $this->actionEmployeeIsRegular()
                ? $this->initializeDeputationForm()
                : $this->setEmployeeActionAlert('error', __('Deputation actions are only available for Regular employees.')),
            'education_training' => $this->initializeTrainingForm(),
            'education' => $this->initializeEducationForm(),
            'house_requisition' => HrmsAdPortalAccess::canManageHouseRequisition()
                ? $this->initializeHouseRequisitionForm()
                : $this->setEmployeeActionAlert('error', __('You do not have permission to manage house requisitions.')),
            'medical_reimbursement' => HrmsAdPortalAccess::canManageMedicalReimbursement()
                ? $this->initializeMedicalReimbursementForm()
                : $this->setEmployeeActionAlert('error', __('You do not have permission to manage medical reimbursements.')),
            'extension' => $this->initializeExtensionForm(),
            'documents' => $this->initializeDocumentsForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'death_case' => $this->initializeDeathCaseForm(),
            'hospital_registration' => HrmsAdPortalAccess::canAccessHospitalRegistrationForm()
                ? $this->initializeHospitalRegistrationForm()
                : $this->setEmployeeActionAlert('error', __('You do not have permission to view the hospital registration form.')),
            default => null,
        };
    }

    public function backToEmployeeMoreActionsPicker(): void
    {
        if ($this->actionEmployeeId === null) {
            $this->closeEmployeeActionModal();

            return;
        }

        $this->resetEmployeeActionForms();
        $this->employeeActionNotice = null;
        $this->activeEmployeeActionModal = 'picker';
    }

    public function closeEmployeeActionModal(): void
    {
        if ($this->employeeModulesInline) {
            $this->activeEmployeeActionModal = null;
            $this->employeeActionNotice = null;

            return;
        }

        $this->actionEmployeeId = null;
        $this->actionEmployeeLabel = '';
        $this->activeEmployeeActionModal = null;
        $this->employeeActionNotice = null;
        $this->postingForm = [];
        $this->disciplinaryForm = [];
        $this->editingDisciplinaryId = null;
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->trainingForm = [];
        $this->existingTrainings = [];
        $this->houseRequisitionForm = [];
        $this->existingHouseRequisitions = [];
        $this->medicalReimbursementForm = [];
        $this->existingMedicalReimbursements = [];
        $this->medicalBudgetStatus = [];
        $this->houseBudgetStatus = [];
        $this->extensionForm = [];
        $this->employmentTypeChangeForm = [];
        $this->documentsForm = [];
        $this->existingDocuments = [];
        $this->educationForm = [];
        $this->existingEducations = [];
        $this->qualificationOptions = [];
        $this->editingEducationId = null;
        $this->serviceRecordRows = [];
        if (property_exists($this, 'familyMemberRows')) {
            $this->familyMemberRows = [];
        }
        $this->pendingDocumentTypes = [];
        $this->pendingDocumentFiles = [];
        $this->deathCaseForm = [];
        $this->existingDeathCases = [];
        $this->deathCaseDocumentFile = null;
        $this->editingDeathCaseId = null;
        $this->deathCaseExistingDocumentPath = null;
        $this->hospitalRegistrationForm = [];
    }

    protected function resetEmployeeActionForms(): void
    {
        $this->postingForm = [];
        $this->disciplinaryForm = [];
        $this->editingDisciplinaryId = null;
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->trainingForm = [];
        $this->existingTrainings = [];
        $this->houseRequisitionForm = [];
        $this->existingHouseRequisitions = [];
        $this->medicalReimbursementForm = [];
        $this->existingMedicalReimbursements = [];
        $this->medicalBudgetStatus = [];
        $this->houseBudgetStatus = [];
        $this->extensionForm = [];
        $this->employmentTypeChangeForm = [];
        $this->documentsForm = [];
        $this->existingDocuments = [];
        $this->educationForm = [];
        $this->existingEducations = [];
        $this->qualificationOptions = [];
        $this->editingEducationId = null;
        $this->deathCaseForm = [];
        $this->existingDeathCases = [];
        $this->hospitalRegistrationForm = [];
        if (property_exists($this, 'serviceRecordRows')) {
            $this->serviceRecordRows = [];
        }
        if (property_exists($this, 'familyMemberRows')) {
            $this->familyMemberRows = [];
        }
        if (method_exists($this, 'clearPendingDocumentUploads')) {
            $this->clearPendingDocumentUploads();
        }
        $this->deathCaseDocumentFile = null;
        $this->editingDeathCaseId = null;
        $this->deathCaseExistingDocumentPath = null;
    }

    protected function initializeHospitalRegistrationForm(): void
    {
        if (! HrmsAdPortalAccess::canAccessHospitalRegistrationForm()) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to view the hospital registration form.'));

            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['designation', 'familyMembers'])
            ->find($this->actionEmployeeId);

        if (! $employee) {
            $this->setEmployeeActionAlert('error', __('Employee not found.'));

            return;
        }

        $this->hospitalRegistrationForm = app(HrmsHospitalRegistrationFormService::class)->viewData($employee);
        $this->activeEmployeeActionModal = 'hospital_registration';
    }

    protected function initializePostingForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['employeeType', 'currentPosting', 'designation'])
            ->find($this->actionEmployeeId);

        $current = $employee?->currentPosting;
        $terms = $employee
            ? HrmsEmployeeTypeTerms::resolveForEmployee($employee)
            : ['duration' => null, 'dateOfRetirement' => null];

        $officeScope = $current?->officeScope
            ?: $this->inferOfficeScopeFromEmployee($employee)
            ?: '';

        // Posting designation is locked to Employment Detail (not editable here).
        $designationId = null;
        if (is_array($this->data ?? null) && filled($this->data['designationId'] ?? null)) {
            $designationId = (int) $this->data['designationId'];
        } elseif (filled($employee?->designationId)) {
            $designationId = (int) $employee->designationId;
        }

        $designation = null;
        if ($designationId) {
            $designation = ($employee?->designation && (int) $employee->designation->getKey() === $designationId)
                ? $employee->designation
                : HrmsDesignation::query()->with('payScale:id,name')->find($designationId);
        }

        $projectId = $employee?->projectId;
        if (is_array($this->data ?? null) && array_key_exists('projectId', $this->data)) {
            $projectId = filled($this->data['projectId'] ?? null) ? $this->data['projectId'] : null;
        }

        $this->postingForm = [
            'employeeTypeId' => (string) ($employee?->employeeTypeId ?: ''),
            'employeeTypeName' => $this->formatPostingEmploymentTypeLabel($employee, $designationId),
            'projectId' => (string) ($projectId ?: ''),
            'officeScope' => $officeScope,
            'orgHeadId' => (string) ($current?->orgHeadId ?: $employee?->orgHeadId ?: HrmsOrganogram::headUnitId() ?: ''),
            'orgRegionalOfficeId' => (string) ($current?->orgRegionalOfficeId ?: $employee?->orgRegionalOfficeId ?: ''),
            'orgSubOfficeId' => (string) ($current?->orgSubOfficeId ?: $employee?->orgSubOfficeId ?: ''),
            'orgWingId' => (string) ($current?->orgWingId ?: $employee?->orgWingId ?: ''),
            'directorId' => (string) ($current?->directorId ?: $employee?->directorId ?: ''),
            'deputyDirectorId' => (string) ($current?->deputyDirectorId ?: $employee?->deputyDirectorId ?: ''),
            'assistantDirectorId' => (string) ($current?->assistantDirectorId ?: $employee?->assistantDirectorId ?: ''),
            'designationId' => (string) ($designationId ?: ''),
            'designationName' => $this->formatPostingDesignationLabel($designation, $employee),
            'dateFrom' => $this->formatPostingDateForForm($current?->dateFrom ?? $employee?->joiningDate),
            'dateTo' => $this->formatPostingDateForForm($current?->dateTo),
            'duration' => $current?->duration ?: '',
            'opsEnabled' => (bool) ($current?->opsEnabled ?? false),
            'opsDesignationId' => filled($current?->opsDesignationId) ? (string) $current->opsDesignationId : '',
            'opsPayScaleName' => '',
            'durationRemaining' => $terms['duration'] ?? '',
            'endDate' => $this->formatPostingDateForForm($terms['dateOfRetirement'] ?? null),
            'remarks' => $current?->remarks ?: '',
            'reportingOrgTypeId' => '',
            'reportingSeatId' => '',
        ];

        $this->syncPostingOpsFields();

        $roleForReporting = $this->resolvePostingRoleLevelCode($designation);
        if (
            HrmsReportingOrgPlacement::usesReportingPlacement($roleForReporting, $designationId)
            || ($employee?->roleLevelCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE)
        ) {
            $inferred = HrmsReportingOrgPlacement::inferFormFieldsFromPlacement([
                'orgHeadId' => $this->postingForm['orgHeadId'] ?: null,
                'orgWingId' => $this->postingForm['orgWingId'] ?: null,
                'directorId' => $this->postingForm['directorId'] ?: null,
                'deputyDirectorId' => $this->postingForm['deputyDirectorId'] ?: null,
                'assistantDirectorId' => $this->postingForm['assistantDirectorId'] ?: null,
            ]);
            $this->postingForm['reportingOrgTypeId'] = $inferred['reportingOrgTypeId'] ?? '';
            $this->postingForm['reportingSeatId'] = $inferred['reportingSeatId'] ?? '';
        }

        $this->syncPostingOrgCascadeToSelectedRole();
        $this->recalculatePostingDuration();
        $this->activeEmployeeActionModal = 'posting';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * Nested EmployeePostingForm syncs postingForm via Modelable.
     * Skip Edit-page HTML remorph — cascade UI is handled by the child + JS.
     */
    protected function skipInlinePostingParentRemorph(): bool
    {
        if (! ($this->employeeModulesInline ?? false)) {
            return false;
        }

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }

        return true;
    }

    public function updatedPostingForm(mixed $value = null, ?string $key = null): void
    {
        $this->skipInlinePostingParentRemorph();
    }

    public function updatedPostingFormProjectId(): void
    {
        // Edit page: nested EmployeePostingForm owns cascade (Organization-sized round-trip).
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        // Designation is locked to Employment Detail — do not clear on project change.
        $this->forgetPostingDesignationMemo();
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormDesignationId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->forgetPostingDesignationMemo();
        $this->resetPostingOpsFields(keepEnabled: false);
        $this->syncPostingOpsFields();

        $this->postingForm['officeScope'] = '';
        $this->postingForm['orgRegionalOfficeId'] = '';
        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->refreshPostingEmploymentTypeLabel();
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOpsEnabled(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        if (! ($this->postingForm['opsEnabled'] ?? false)) {
            $this->postingForm['opsDesignationId'] = '';
        }

        $this->syncPostingOpsFields();

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }

        $this->pushPostingCascadeDomUpdate(
            includeOptions: false,
            includeDesignations: false,
            optionLevels: [],
        );
    }

    public function updatedPostingFormOfficeScope(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->postingForm['orgRegionalOfficeId'] = '';
        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function postingUsesPeriodFields(): bool
    {
        return true;
    }

    public function postingIsAdminPool(): bool
    {
        return HrmsOfficeScope::isAdminPool($this->postingForm['officeScope'] ?? null);
    }

    public function updatedPostingFormOrgRegionalOfficeId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgSubOfficeId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $subOfficeId = filled($this->postingForm['orgSubOfficeId'] ?? null)
            ? (int) $this->postingForm['orgSubOfficeId']
            : null;
        $this->postingForm['orgRegionalOfficeId'] = $subOfficeId
            ? (string) (HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId) ?? '')
            : '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormReportingOrgTypeId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormReportingSeatId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $level = HrmsReportingOrgPlacement::levelForOrgTypeId($this->postingForm['reportingOrgTypeId'] ?? null);
        $seatId = filled($this->postingForm['reportingSeatId'] ?? null)
            ? (int) $this->postingForm['reportingSeatId']
            : null;

        if (! $level || ! $seatId) {
            $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);

            return;
        }

        $applied = HrmsReportingOrgPlacement::applyReportingSeatToData($this->postingForm, $level, $seatId);
        foreach ([
            'roleLevelCode',
            'orgHeadId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
        ] as $key) {
            if (array_key_exists($key, $applied)) {
                $this->postingForm[$key] = filled($applied[$key] ?? null) ? (string) $applied[$key] : '';
            }
        }
    }

    public function updatedPostingFormOrgWingId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgSectionId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgSubSection1Id(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgSubSection2Id(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    public function updatedPostingFormDateFrom(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(includeOptions: false);
    }

    public function updatedPostingFormDateTo(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(includeOptions: false);
    }

    /**
     * Org-style cascade: only fetch options for levels whose parent is already chosen.
     * Selecting Designation clears Wing+ so this usually returns just Wing (one list query).
     *
     * @return list<string>
     */
    protected function postingReadyOptionLevels(): array
    {
        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        if (HrmsOfficeScope::isAdminPool($scope)) {
            return [];
        }

        $ready = [];

        if ($scope === HrmsOfficeScope::REGIONAL_OFFICE) {
            $ready[] = HrmsOrganogram::LEVEL_REGIONAL_OFFICE;
        }

        if ($scope === HrmsOfficeScope::SUB_OFFICE) {
            $ready[] = HrmsOrganogram::LEVEL_SUB_OFFICE;
        }

        if ($this->postingUsesReportingPlacement()) {
            if ($this->postingReportingOfficeReady()) {
                $ready[] = 'reporting_org_type';
                if (filled($this->postingForm['reportingOrgTypeId'] ?? null)) {
                    $ready[] = 'reporting_seat';
                }
            }

            return array_values(array_unique($ready));
        }

        foreach (HrmsEmployeeRoleOrgPlacement::postingCascadeLevelsForRole($this->postingRoleLevelCode()) as $level) {
            if ($this->postingOrgLevelParentReady($level)) {
                $ready[] = $level;
            }
        }

        return array_values(array_unique($ready));
    }

    protected function postingOrgLevelParentReady(string $level): bool
    {
        if ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return true;
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            return $this->postingWingParentId() !== null;
        }

        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentField = $parentLevel
            ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null)
            : null;

        return $parentField !== null && filled($this->postingForm[$parentField] ?? null);
    }

    /**
     * Edit Employee remorph of the whole page is the cascade bottleneck (~seconds).
     * Skip HTML render and push a small DOM payload; only rebuild option lists that changed.
     *
     * @param  list<string>|null  $optionLevels  Organogram levels to rebuild options for (null = all visible).
     */
    protected function pushPostingCascadeDomUpdate(
        bool $includeOptions = true,
        bool $includeDesignations = false,
        ?array $optionLevels = null,
    ): void {
        if (! ($this->employeeModulesInline ?? false)) {
            return;
        }

        if (! method_exists($this, 'skipRender')) {
            return;
        }

        $this->postingOrgOptionsRequestCache = [];
        $payload = $this->buildPostingCascadeDomPayload($includeOptions, $includeDesignations, $optionLevels);
        $this->skipRender();
        $this->js(
            'window.hrmsApplyPostingCascade && window.hrmsApplyPostingCascade('
            .json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
            .')'
        );
    }

    /**
     * @param  list<string>|null  $optionLevels
     * @return array<string, mixed>
     */
    protected function buildPostingCascadeDomPayload(
        bool $includeOptions = true,
        bool $includeDesignations = false,
        ?array $optionLevels = null,
    ): array {
        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        $isAdminPool = HrmsOfficeScope::isAdminPool($scope);

        $payload = [
            'employeeTypeName' => (string) ($this->postingForm['employeeTypeName'] ?? ''),
            'duration' => (string) ($this->postingForm['duration'] ?? ''),
            'adminPool' => $isAdminPool,
            'opsAllowed' => $this->postingAllowsOps(),
            'opsPayScaleName' => (string) ($this->postingForm['opsPayScaleName'] ?? ''),
            'opsDesignationId' => filled($this->postingForm['opsDesignationId'] ?? null)
                ? (string) $this->postingForm['opsDesignationId']
                : '',
            'opsDesignations' => HrmsSelectOptions::list($this->postingOpsDesignationOptions()),
        ];

        if (! $includeOptions) {
            return $payload;
        }

        $showRegional = ! $isAdminPool && $scope === HrmsOfficeScope::REGIONAL_OFFICE;
        $showSubOffice = ! $isAdminPool && $scope === HrmsOfficeScope::SUB_OFFICE;

        $shouldLoadOptions = static function (string $level, bool $visible) use ($includeOptions, $optionLevels): bool {
            if (! $includeOptions || ! $visible) {
                return false;
            }

            return $optionLevels === null || in_array($level, $optionLevels, true);
        };

        $levelMeta = function (string $wireModel, string $level, bool $visible, mixed $value) use ($shouldLoadOptions): array {
            $meta = [
                'wireModel' => $wireModel,
                'visible' => $visible,
                'value' => filled($value) ? (string) $value : '',
            ];

            if ($shouldLoadOptions($level, $visible)) {
                $meta['options'] = HrmsSelectOptions::list($this->postingOrgOptions($level));
            }

            return $meta;
        };

        $payload['designationId'] = filled($this->postingForm['designationId'] ?? null)
            ? (string) $this->postingForm['designationId']
            : '';

        if ($includeDesignations) {
            $payload['designations'] = HrmsSelectOptions::list($this->postingDesignationOptions());
        }

        $usesReporting = $this->postingUsesReportingPlacement();
        $reportingReady = $usesReporting && $this->postingReportingOfficeReady();
        $showReportingOrgType = $reportingReady;
        $showReportingSeat = $reportingReady && filled($this->postingForm['reportingOrgTypeId'] ?? null);

        $payload['reportingPlacement'] = $usesReporting;
        $payload['levels'] = [
            'regional' => $levelMeta(
                'postingForm.orgRegionalOfficeId',
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                $showRegional,
                $this->postingForm['orgRegionalOfficeId'] ?? '',
            ),
            'sub_office' => $levelMeta(
                'postingForm.orgSubOfficeId',
                HrmsOrganogram::LEVEL_SUB_OFFICE,
                $showSubOffice,
                $this->postingForm['orgSubOfficeId'] ?? '',
            ),
            'wing' => $levelMeta(
                'postingForm.orgWingId',
                HrmsOrganogram::LEVEL_WING,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING),
                $this->postingForm['orgWingId'] ?? '',
            ),
            'section' => $levelMeta(
                'postingForm.directorId',
                HrmsOrganogram::LEVEL_SECTION,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION),
                $this->postingForm['directorId'] ?? '',
            ),
            'sub_section_1' => $levelMeta(
                'postingForm.deputyDirectorId',
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1),
                $this->postingForm['deputyDirectorId'] ?? '',
            ),
            'sub_section_2' => $levelMeta(
                'postingForm.assistantDirectorId',
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2),
                $this->postingForm['assistantDirectorId'] ?? '',
            ),
            'reporting_org_type' => [
                'wireModel' => 'postingForm.reportingOrgTypeId',
                'visible' => $showReportingOrgType,
                'value' => filled($this->postingForm['reportingOrgTypeId'] ?? null)
                    ? (string) $this->postingForm['reportingOrgTypeId']
                    : '',
                ...(($showReportingOrgType && ($optionLevels === null || in_array('reporting_org_type', $optionLevels, true)))
                    ? ['options' => HrmsSelectOptions::list($this->postingReportingOrgTypeOptions())]
                    : []),
            ],
            'reporting_seat' => [
                'wireModel' => 'postingForm.reportingSeatId',
                'visible' => $showReportingSeat,
                'value' => filled($this->postingForm['reportingSeatId'] ?? null)
                    ? (string) $this->postingForm['reportingSeatId']
                    : '',
                ...(($showReportingSeat && ($optionLevels === null || in_array('reporting_seat', $optionLevels, true)))
                    ? ['options' => HrmsSelectOptions::list($this->postingReportingSeatOptions())]
                    : []),
            ],
        ];

        return $payload;
    }

    public function savePostingAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->with('employeeType')->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to update posting details.'));

            return;
        }

        foreach ([
            'projectId',
            'officeScope',
            'orgHeadId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
            'designationId',
            'opsDesignationId',
            'dateTo',
            'duration',
            'remarks',
            'reportingOrgTypeId',
            'reportingSeatId',
        ] as $field) {
            if (($this->postingForm[$field] ?? null) === '') {
                $this->postingForm[$field] = null;
            }
        }

        $isAdminPool = HrmsOfficeScope::isAdminPool($this->postingForm['officeScope'] ?? null);
        $usesReportingForRules = $this->postingUsesReportingPlacement();

        $this->postingForm['dateFrom'] = $this->parsePostingDateInput($this->postingForm['dateFrom'] ?? null);
        $this->postingForm['dateTo'] = $this->parsePostingDateInput($this->postingForm['dateTo'] ?? null);

        $validated = $this->validate([
            'postingForm.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'postingForm.projectId' => ['nullable', 'integer', 'exists:hrms_projects,id'],
            'postingForm.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'postingForm.officeScope' => ['required', 'string', 'in:'.implode(',', HrmsOfficeScope::values())],
            'postingForm.orgRegionalOfficeId' => [
                (! $isAdminPool && ($this->postingForm['officeScope'] ?? null) === HrmsOfficeScope::REGIONAL_OFFICE)
                    ? 'required'
                    : 'nullable',
                'integer',
                'exists:hrms_org_regional_offices,id',
            ],
            'postingForm.orgSubOfficeId' => [
                (! $isAdminPool && ($this->postingForm['officeScope'] ?? null) === HrmsOfficeScope::SUB_OFFICE)
                    ? 'required'
                    : 'nullable',
                'integer',
                'exists:hrms_org_sub_offices,id',
            ],
            'postingForm.orgWingId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_WING) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_wings,id',
            ],
            'postingForm.directorId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_directors,id',
            ],
            'postingForm.deputyDirectorId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_deputy_directors,id',
            ],
            'postingForm.assistantDirectorId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_assistant_directors,id',
            ],
            'postingForm.reportingOrgTypeId' => [
                ($usesReportingForRules && ! $isAdminPool) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_types,id',
            ],
            'postingForm.reportingSeatId' => [
                ($usesReportingForRules && ! $isAdminPool) ? 'required' : 'nullable',
                'integer',
            ],
            'postingForm.dateFrom' => ['required', 'date', 'before_or_equal:today'],
            'postingForm.dateTo' => ['nullable', 'date', 'after_or_equal:postingForm.dateFrom'],
            'postingForm.duration' => ['nullable', 'string', 'max:100'],
            'postingForm.opsEnabled' => ['nullable', 'boolean'],
            'postingForm.opsDesignationId' => [
                ($this->postingForm['opsEnabled'] ?? false) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_designations,id',
            ],
            'postingForm.remarks' => [$isAdminPool ? 'required' : 'nullable', 'string', 'max:5000'],
        ], [], [
            'postingForm.officeScope' => __('Place of Posting'),
            'postingForm.remarks' => __('Description'),
            'postingForm.dateFrom' => __('Period From'),
            'postingForm.dateTo' => __('Period To'),
            'postingForm.opsDesignationId' => __('OPS Designation'),
            'postingForm.reportingOrgTypeId' => __('Org Type'),
            'postingForm.reportingSeatId' => __('Reporting seat'),
            'postingForm.orgRegionalOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? 'Regional Office'),
            'postingForm.orgSubOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? 'Sub Office'),
        ]);

        $form = $validated['postingForm'];

        // Prefer Livewire postingForm org IDs when Alpine/wire:ignore left validated payload empty.
        foreach ([
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
            'officeScope',
            'designationId',
            'opsDesignationId',
            'reportingOrgTypeId',
            'reportingSeatId',
        ] as $orgField) {
            if (! filled($form[$orgField] ?? null) && filled($this->postingForm[$orgField] ?? null)) {
                $form[$orgField] = $this->postingForm[$orgField];
            }
        }

        $designation = HrmsDesignation::query()->find((int) $form['designationId']);
        $inferredRole = $this->resolvePostingRoleLevelCode($designation);
        $usesReporting = HrmsReportingOrgPlacement::usesReportingPlacement(
            $inferredRole,
            $form['designationId'] ?? null,
        );

        if ($usesReporting) {
            $roleLevelCode = HrmsNavttcRoleLevels::ROLE_EMPLOYEE;
            $level = HrmsReportingOrgPlacement::levelForOrgTypeId(
                $form['reportingOrgTypeId'] ?? $this->postingForm['reportingOrgTypeId'] ?? null
            );
            $seatId = filled($form['reportingSeatId'] ?? $this->postingForm['reportingSeatId'] ?? null)
                ? (int) ($form['reportingSeatId'] ?? $this->postingForm['reportingSeatId'])
                : null;

            if ($level && $seatId) {
                $form = HrmsReportingOrgPlacement::applyReportingSeatToData(
                    array_merge($form, [
                        'officeScope' => $form['officeScope'] ?? $this->postingForm['officeScope'] ?? null,
                        'orgRegionalOfficeId' => $form['orgRegionalOfficeId'] ?? $this->postingForm['orgRegionalOfficeId'] ?? null,
                        'orgSubOfficeId' => $form['orgSubOfficeId'] ?? $this->postingForm['orgSubOfficeId'] ?? null,
                        'reportingOrgTypeId' => $form['reportingOrgTypeId'] ?? $this->postingForm['reportingOrgTypeId'] ?? null,
                        'reportingSeatId' => $seatId,
                    ]),
                    $level,
                    $seatId,
                );
            }
        } else {
            $roleLevelCode = $inferredRole ?: HrmsDesignationPlacement::roleLevelCodeForDesignation(
                $employee->designation ?? $designation
            );
        }

        $opsEnabled = (bool) ($this->postingForm['opsEnabled'] ?? false);
        $opsDesignationId = $opsEnabled && filled($form['opsDesignationId'] ?? null)
            ? (int) $form['opsDesignationId']
            : null;

        if ($opsEnabled) {
            $allowedOpsIds = array_map('intval', array_keys($this->postingOpsDesignationOptions()));
            if ($opsDesignationId === null || ! in_array($opsDesignationId, $allowedOpsIds, true)) {
                $this->addError('postingForm.opsDesignationId', __('Select a valid OPS designation for the next pay scale.'));

                return;
            }
        }

        $officeScope = (string) ($form['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        $orgHeadId = HrmsOrganogram::headUnitId();

        if ($usesReporting && ! $isAdminPool) {
            $reportingMessage = HrmsReportingOrgPlacement::validateForSave(
                [
                    'officeScope' => $officeScope,
                    'orgRegionalOfficeId' => $form['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $form['orgSubOfficeId'] ?? null,
                    'reportingOrgTypeId' => $form['reportingOrgTypeId'] ?? $this->postingForm['reportingOrgTypeId'] ?? null,
                    'reportingSeatId' => $form['reportingSeatId'] ?? $this->postingForm['reportingSeatId'] ?? null,
                ],
                (int) $employee->getKey(),
            );

            if ($reportingMessage) {
                $this->addError('postingForm.reportingSeatId', $reportingMessage);

                return;
            }
        }

        $placement = HrmsEmployeeOrgPlacement::normalizeForSave([
            'roleLevelCode' => $roleLevelCode,
            'officeScope' => $officeScope,
            'orgHeadId' => $orgHeadId,
            'orgRegionalOfficeId' => filled($form['orgRegionalOfficeId'] ?? null) ? (int) $form['orgRegionalOfficeId'] : null,
            'orgSubOfficeId' => filled($form['orgSubOfficeId'] ?? null) ? (int) $form['orgSubOfficeId'] : null,
            'orgWingId' => filled($form['orgWingId'] ?? null) ? (int) $form['orgWingId'] : null,
            'directorId' => filled($form['directorId'] ?? null) ? (int) $form['directorId'] : null,
            'deputyDirectorId' => filled($form['deputyDirectorId'] ?? null) ? (int) $form['deputyDirectorId'] : null,
            'assistantDirectorId' => filled($form['assistantDirectorId'] ?? null) ? (int) $form['assistantDirectorId'] : null,
        ]);

        if ($isAdminPool) {
            $placement['orgRegionalOfficeId'] = null;
            $placement['orgSubOfficeId'] = null;
            $placement['orgWingId'] = null;
            $placement['directorId'] = null;
            $placement['deputyDirectorId'] = null;
            $placement['assistantDirectorId'] = null;
        } elseif (! $isAdminPool && ! $usesReporting && filled($roleLevelCode) && NavttcHqHierarchy::isHqPostRole($roleLevelCode)) {
            $placementMessage = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                [
                    'orgHeadId' => $placement['orgHeadId'] ?? $orgHeadId,
                    'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                    'orgWingId' => $placement['orgWingId'] ?? null,
                    'directorId' => $placement['directorId'] ?? null,
                    'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                    'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
                ],
                $roleLevelCode,
                $officeScope,
            );

            if ($placementMessage) {
                $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleLevelCode);
                $errorField = $targetLevel
                    ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? 'orgWingId')
                    : 'orgWingId';

                $this->addError('postingForm.'.$errorField, $placementMessage);

                return;
            }

            [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData([
                'roleLevelCode' => $roleLevelCode,
                'officeScope' => $officeScope,
                'orgWingId' => $placement['orgWingId'] ?? null,
                'directorId' => $placement['directorId'] ?? null,
                'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
            ]);

            if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity($capLevel, $capUnitId, (int) $employee->getKey())) {
                $this->addError(
                    'postingForm.'.(HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$capLevel] ?? 'assistantDirectorId'),
                    __('All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy → :level.', [
                        'level' => HrmsOrganogram::LEVEL_LABELS[$capLevel] ?? $capLevel,
                    ]),
                );

                return;
            }
        } elseif ($usesReporting && ! $isAdminPool) {
            try {
                HrmsEmployeeSanctionedStrengthCapacity::assertHasCapacity(
                    $designation,
                    filled($form['employeeTypeId'] ?? null)
                        ? (int) $form['employeeTypeId']
                        : (filled($employee->employeeTypeId) ? (int) $employee->employeeTypeId : null),
                    (int) $employee->getKey(),
                    filled($form['projectId'] ?? null)
                        ? (int) $form['projectId']
                        : (filled($employee->projectId) ? (int) $employee->projectId : null),
                    'postingForm.designationId',
                );
            } catch (\Illuminate\Validation\ValidationException $e) {
                $messages = $e->errors();
                $this->addError(
                    'postingForm.designationId',
                    (string) ($messages['postingForm.designationId'][0] ?? __('Sanctioned strength for this designation is full.')),
                );

                return;
            }
        }

        $this->recalculatePostingDuration();

        $terms = $employee->employeeType
            ? HrmsEmployeeTypeTerms::resolve(
                $employee->employeeType,
                $employee->dateOfBirth,
                $form['dateFrom'] ?: $employee->joiningDate,
            )
            : HrmsEmployeeTypeTerms::resolveForEmployee($employee);

        DB::transaction(function () use (
            $employee,
            $form,
            $designation,
            $opsEnabled,
            $opsDesignationId,
            $officeScope,
            $orgHeadId,
            $terms,
            $roleLevelCode,
            $placement,
            $isAdminPool,
        ): void {
            HrmsEmployeePosting::query()
                ->where('employeeId', (int) $employee->getKey())
                ->where('isCurrent', true)
                ->update(['isCurrent' => false]);

            HrmsEmployeePosting::query()->create(HrmsOfficeScope::syncPlaceOfPostingIdOnPostingPayload([
                'employeeId' => (int) $employee->getKey(),
                'employeeTypeId' => filled($employee->employeeTypeId) ? (int) $employee->employeeTypeId : null,
                'officeScope' => $officeScope,
                'designationId' => $designation ? (int) $designation->getKey() : null,
                'orgHeadId' => $placement['orgHeadId'] ?? $orgHeadId,
                'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                'orgWingId' => $placement['orgWingId'] ?? null,
                'directorId' => $placement['directorId'] ?? null,
                'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
                'reportingSeatId' => filled($form['reportingSeatId'] ?? null)
                    ? (int) $form['reportingSeatId']
                    : (filled($this->postingForm['reportingSeatId'] ?? null)
                        ? (int) $this->postingForm['reportingSeatId']
                        : null),
                'dateFrom' => $form['dateFrom'] ?? null,
                'dateTo' => $form['dateTo'] ?: null,
                'duration' => $this->postingForm['duration'] ?: ($form['duration'] ?? null),
                'opsEnabled' => $opsEnabled,
                'opsDesignationId' => $opsDesignationId,
                'remarks' => $form['remarks'] ?: null,
                'isCurrent' => true,
                'postedBy' => Auth::id() ? (int) Auth::id() : null,
            ]));

            $employee->projectId = filled($form['projectId'] ?? null)
                ? (int) $form['projectId']
                : null;
            if ($designation) {
                $employee->designationId = (int) $designation->getKey();
            }
            // roleLevelCode is virtual (from designation Org Type) — not persisted.
            $employee->orgHeadId = $placement['orgHeadId'] ?? $orgHeadId;
            $employee->orgRegionalOfficeId = $placement['orgRegionalOfficeId'] ?? null;
            $employee->orgSubOfficeId = $placement['orgSubOfficeId'] ?? null;
            $employee->orgWingId = $placement['orgWingId'] ?? null;
            $employee->directorId = $placement['directorId'] ?? null;
            $employee->deputyDirectorId = $placement['deputyDirectorId'] ?? null;
            $employee->assistantDirectorId = $placement['assistantDirectorId'] ?? null;

            if (! filled($employee->joiningDate) && filled($form['dateFrom'])) {
                $employee->joiningDate = $form['dateFrom'];
            }
            if (filled($terms['duration'] ?? null)) {
                $employee->duration = $terms['duration'];
            }
            if (filled($terms['dateOfRetirement'] ?? null)) {
                $employee->dateOfRetirement = $terms['dateOfRetirement'];
            }
            $employee->save();

            $employee->refresh();

            if (
                ! $isAdminPool
                && filled($roleLevelCode)
                && NavttcHqHierarchy::isHqPostRole($roleLevelCode)
            ) {
                $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleLevelCode);
                $targetField = $targetLevel
                    ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? null)
                    : null;
                $expectedSeatId = $targetField ? ($placement[$targetField] ?? null) : null;

                if ($targetField && filled($expectedSeatId)
                    && (int) ($employee->{$targetField} ?? 0) !== (int) $expectedSeatId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'postingForm.'.$targetField => __(
                            'Organogram seat could not be saved. Please re-select Wing / Director / seat and save again.'
                        ),
                    ]);
                }

                if ($targetField && ! filled($employee->{$targetField} ?? null)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'postingForm.'.$targetField => __(
                            'Organogram seat is required for this designation. Please complete the hierarchy and save again.'
                        ),
                    ]);
                }
            }
        });

        $employee->refresh();
        $employee->load([
            'designation',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'currentPosting',
        ]);

        // Keep edit-page header / placement path in sync (otherwise only designation shows).
        if (property_exists($this, 'record')
            && $this->record instanceof HrmsEmployee
            && (int) $this->record->getKey() === (int) $employee->getKey()
        ) {
            $this->record->refresh();
            $this->record->load([
                'designation',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
                'currentPosting',
                'postings',
            ]);

            if (isset($this->data) && is_array($this->data)) {
                $this->data['roleLevelCode'] = $employee->roleLevelCode;
                $this->data['designationId'] = $employee->designationId;
                $this->data['orgWingId'] = $employee->orgWingId;
                $this->data['directorId'] = $employee->directorId;
                $this->data['deputyDirectorId'] = $employee->deputyDirectorId;
                $this->data['assistantDirectorId'] = $employee->assistantDirectorId;
                $this->data['orgRegionalOfficeId'] = $employee->orgRegionalOfficeId;
                $this->data['orgSubOfficeId'] = $employee->orgSubOfficeId;
            }
        }

        $emailRows = $this->postingEmailDetailRows($employee, $form, $designation, $officeScope, $opsEnabled, $opsDesignationId);

        $this->closeEmployeeActionModal();
        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::POSTING, $emailRows);
        $this->setEmployeeActionAlert('success', __('Posting details saved for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<int, array{label: string, value: string}>
     */
    protected function postingEmailDetailRows(
        HrmsEmployee $employee,
        array $form,
        ?HrmsDesignation $designation,
        string $officeScope,
        bool $opsEnabled = false,
        ?int $opsDesignationId = null,
    ): array {
        $employee->refresh()->loadMissing([
            'employeeType',
            'designation',
            'project',
            'orgHead',
            'orgRegionalOffice',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
        ]);

        $rows = [
            ['label' => 'Employment type', 'value' => (string) ($employee->employeeType?->name ?: '—')],
            ['label' => 'Designation', 'value' => (string) ($designation?->name ?? $employee->designation?->name ?? '—')],
            ['label' => 'Office type / place of posting', 'value' => HrmsOfficeScope::label($officeScope)],
        ];

        if ($employee->project) {
            $rows[] = ['label' => 'Project', 'value' => (string) $employee->project->name];
        }

        if ($employee->orgRegionalOffice) {
            $rows[] = [
                'label' => 'Regional office',
                'value' => HrmsOfficeScope::formatOfficeBranchLabel((string) $employee->orgRegionalOffice->name, 'RO'),
            ];
        }

        $subOfficeId = filled($form['orgSubOfficeId'] ?? null) ? (int) $form['orgSubOfficeId'] : (int) ($employee->orgSubOfficeId ?? 0);
        if ($subOfficeId > 0) {
            $subOffice = HrmsOrgSubOffice::query()
                ->with(['regionalOffice:id,name'])
                ->whereKey($subOfficeId)
                ->first(['id', 'name', 'regionalOfficeId']);
            $subOfficeName = (string) ($subOffice?->name ?? '');
            if ($subOfficeName !== '') {
                $roName = (string) ($subOffice?->regionalOffice?->name
                    ?? $employee->orgRegionalOffice?->name
                    ?? '');
                $rows[] = [
                    'label' => 'Sub office',
                    'value' => $roName !== ''
                        ? HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($roName, $subOfficeName)
                        : HrmsOfficeScope::formatOfficeBranchLabel($subOfficeName, 'SO'),
                ];
            }
        }

        if ($employee->orgWing) {
            $rows[] = ['label' => 'Wing', 'value' => (string) $employee->orgWing->name];
        }
        if ($employee->orgSection) {
            $rows[] = ['label' => 'Section / Director', 'value' => (string) $employee->orgSection->name];
        }
        if ($employee->orgSubSection1) {
            $rows[] = ['label' => 'Deputy Director unit', 'value' => (string) $employee->orgSubSection1->name];
        }
        if ($employee->orgSubSection2) {
            $rows[] = ['label' => 'Assistant Director unit', 'value' => (string) $employee->orgSubSection2->name];
        }

        $rows[] = ['label' => 'Joining date / period from', 'value' => (string) ($form['dateFrom'] ?? '—')];
        $rows[] = ['label' => 'Period to', 'value' => (string) (($form['dateTo'] ?? null) ?: '—')];

        $duration = trim((string) (($this->postingForm['duration'] ?? null) ?: ($form['duration'] ?? '')));
        if ($duration !== '') {
            $rows[] = ['label' => 'Duration', 'value' => $duration];
        }

        if ($opsEnabled) {
            $opsPayScale = (string) ($this->postingForm['opsPayScaleName'] ?? '');
            $opsDesignation = $opsDesignationId
                ? HrmsDesignation::query()->find($opsDesignationId)
                : null;
            $rows[] = ['label' => 'On Pay Scale', 'value' => 'Yes'];
            $rows[] = ['label' => 'OPS Pay Scale', 'value' => $opsPayScale !== '' ? $opsPayScale : '—'];
            $rows[] = ['label' => 'OPS Designation', 'value' => (string) ($opsDesignation?->name ?: '—')];
        }

        $remarks = trim((string) ($form['remarks'] ?? ''));
        if ($remarks !== '') {
            $rows[] = ['label' => 'Description / remarks', 'value' => $remarks];
        }

        return $rows;
    }

    /**
     * Per-request memo so Blade options + wire:key do not rebuild the same level twice.
     *
     * @var array<string, array<int|string, string>>
     */
    protected array $postingOrgOptionsRequestCache = [];

    /**
     * @return array<int|string, string>
     */
    public function postingOrgOptions(string $level): array
    {
        if (array_key_exists($level, $this->postingOrgOptionsRequestCache)) {
            return $this->postingOrgOptionsRequestCache[$level];
        }

        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->postingWingParentId();
        } elseif (
            $level === HrmsOrganogram::LEVEL_SUB_OFFICE
            && $officeScope === HrmsOfficeScope::SUB_OFFICE
        ) {
            $parentId = null;
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->postingForm[$parentField] ?? null))
                ? (int) $this->postingForm[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->postingRoleLevelCode()),
            $officeScope,
        );

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($this->postingRoleLevelCode());
        if ($targetLevel === $level) {
            $excludeEmployeeId = $this->actionEmployeeId ? (int) $this->actionEmployeeId : null;
            $options = HrmsSeatCapacityService::filterVacantOptions($level, $options, $excludeEmployeeId);
        }

        return $this->postingOrgOptionsRequestCache[$level] = $options;
    }

    /**
     * Lightweight remount key for wire:ignore — parent + role only.
     * Avoid rebuilding vacant-seat option lists just for wire:key.
     */
    public function postingOrgOptionsKey(string $level): string
    {
        $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[HrmsOrganogram::parentLevelFor($level) ?? ''] ?? null;

        return implode(':', [
            $level,
            (string) ($this->postingRoleLevelCode() ?? ''),
            (string) ($this->postingForm['officeScope'] ?? ''),
            (string) ($this->postingForm['designationId'] ?? ''),
            (string) ($this->postingWingParentId() ?? ''),
            $parentField ? (string) ($this->postingForm[$parentField] ?? '') : '',
        ]);
    }

    /** @var array{id: int|null, code: string|null}|null */
    protected ?array $postingRoleLevelCodeMemo = null;

    /** @var array{id: int|null, model: ?HrmsDesignation}|null */
    protected ?array $postingDesignationMemo = null;

    protected function forgetPostingDesignationMemo(): void
    {
        $this->postingDesignationMemo = null;
        $this->postingRoleLevelCodeMemo = null;
    }

    protected function postingDesignationModel(): ?HrmsDesignation
    {
        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        if (
            $this->postingDesignationMemo !== null
            && ($this->postingDesignationMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingDesignationMemo['model'];
        }

        $model = $designationId
            ? HrmsDesignation::query()->with('payScale:id,name')->find($designationId)
            : null;

        $this->postingDesignationMemo = ['id' => $designationId, 'model' => $model];

        return $model;
    }

    public function postingRoleLevelCode(): ?string
    {
        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        if (
            $this->postingRoleLevelCodeMemo !== null
            && ($this->postingRoleLevelCodeMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingRoleLevelCodeMemo['code'];
        }

        if ($designationId === null) {
            $this->postingRoleLevelCodeMemo = ['id' => null, 'code' => null];

            return null;
        }

        $code = $this->resolvePostingRoleLevelCode($this->postingDesignationModel());
        $this->postingRoleLevelCodeMemo = ['id' => $designationId, 'code' => $code];

        return $code;
    }

    public function postingOrgLevelVisible(string $level): bool
    {
        if (! filled($this->postingForm['officeScope'] ?? null)) {
            return false;
        }

        if ($this->postingIsAdminPool()) {
            return false;
        }

        if ($this->postingUsesReportingPlacement()) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->postingRoleLevelCode(), $level);
    }

    public function postingOrgLevelRequired(string $level): bool
    {
        return $this->postingOrgLevelVisible($level);
    }

    public function postingUsesReportingPlacement(): bool
    {
        return HrmsReportingOrgPlacement::usesReportingPlacement(
            $this->postingRoleLevelCode(),
            $this->postingForm['designationId'] ?? null,
        );
    }

    public function postingReportingOfficeReady(): bool
    {
        return HrmsReportingOrgPlacement::officeSelectionReady(
            is_string($this->postingForm['officeScope'] ?? null) ? $this->postingForm['officeScope'] : null,
            $this->postingForm['orgRegionalOfficeId'] ?? null,
            $this->postingForm['orgSubOfficeId'] ?? null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function postingReportingOrgTypeOptions(): array
    {
        if (! $this->postingUsesReportingPlacement() || ! $this->postingReportingOfficeReady()) {
            return [];
        }

        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::orgTypeOptionsWithOccupiedSeats(
            $scope,
            filled($this->postingForm['orgRegionalOfficeId'] ?? null) ? (int) $this->postingForm['orgRegionalOfficeId'] : null,
            filled($this->postingForm['orgSubOfficeId'] ?? null) ? (int) $this->postingForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function postingReportingSeatOptions(): array
    {
        if (! $this->postingUsesReportingPlacement() || ! $this->postingReportingOfficeReady()) {
            return [];
        }

        $level = HrmsReportingOrgPlacement::levelForOrgTypeId($this->postingForm['reportingOrgTypeId'] ?? null);
        if (! $level) {
            return [];
        }

        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::occupiedSeatOptions(
            $level,
            $scope,
            filled($this->postingForm['orgRegionalOfficeId'] ?? null) ? (int) $this->postingForm['orgRegionalOfficeId'] : null,
            filled($this->postingForm['orgSubOfficeId'] ?? null) ? (int) $this->postingForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    protected function resolvePostingRoleLevelCode(?HrmsDesignation $designation): ?string
    {
        return HrmsDesignationPlacement::roleLevelCodeForDesignation($designation);
    }

    protected function syncPostingOrgCascadeToSelectedRole(): void
    {
        $cascade = HrmsEmployeeRoleOrgPlacement::postingCascadeLevelsForRole($this->postingRoleLevelCode());

        foreach ([
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ] as $level) {
            if (in_array($level, $cascade, true)) {
                continue;
            }

            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            if ($field) {
                $this->postingForm[$field] = '';
            }
        }
    }

    /**
     * Designation options for the employee's employment type (Regular, Contract, etc.).
     *
     * @return array<int|string, string>
     */
    public function postingDesignationOptions(): array
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;
        $usesProject = $this->postingUsesProjectPositions();
        $projectId = $usesProject ? ($this->postingForm['projectId'] ?? null) : null;

        $options = HrmsDesignation::selectOptionsForEmployeeType(
            $typeId,
            $projectId,
            withoutProject: ! $usesProject,
        );

        $selectedId = $this->postingForm['designationId'] ?? null;
        if (filled($selectedId) && ! array_key_exists((int) $selectedId, $options) && ! array_key_exists((string) $selectedId, $options)) {
            $selected = HrmsDesignation::query()->find((int) $selectedId);
            if ($selected) {
                $options[(string) $selected->id] = (string) $selected->name;
            }
        }

        return $options;
    }

    public function postingDurationUsesMonths(): bool
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        return HrmsEmployeeForm::isRegularEmploymentType($typeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    }

    public function postingDurationUnitLabel(): string
    {
        return $this->postingDurationUsesMonths() ? __('Duration') : __('Duration (days)');
    }

    public function postingUsesProjectPositions(): bool
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        // Posting Project field: Contract (PSDP) and Short Term — SPPS is not project-scoped.
        return HrmsEmployeeForm::usesProjectDesignations($typeId);
    }

    /**
     * @return array<int|string, string>
     */
    public function postingProjectOptions(): array
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        return HrmsProject::selectOptionsForEmployeeType($typeId);
    }

    public function postingAllowsOps(): bool
    {
        return HrmsPostingOps::isAllowed(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );
    }

    /**
     * @deprecated Use postingAllowsOps()
     */
    public function postingSelectedDesignationAllowsTimeScale(): bool
    {
        return $this->postingAllowsOps();
    }

    /**
     * @return array<int|string, string>
     */
    public function postingOpsDesignationOptions(): array
    {
        $options = HrmsPostingOps::designationOptions(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );

        $selectedId = $this->postingForm['opsDesignationId'] ?? null;
        if (filled($selectedId) && ! array_key_exists((string) $selectedId, $options) && ! array_key_exists((int) $selectedId, $options)) {
            $selected = HrmsDesignation::query()->find((int) $selectedId);
            if ($selected) {
                $options[(string) $selected->id] = (string) $selected->name;
            }
        }

        return $options;
    }

    public function postingOpsPayScaleLabel(): string
    {
        return HrmsPostingOps::nextPayScaleLabel(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );
    }

    protected function syncPostingOpsFields(): void
    {
        $this->postingForm['opsPayScaleName'] = $this->postingOpsPayScaleLabel();

        if (! ($this->postingForm['opsEnabled'] ?? false)) {
            $this->postingForm['opsDesignationId'] = '';
        }
    }

    protected function resetPostingOpsFields(bool $keepEnabled = false): void
    {
        if (! $keepEnabled) {
            $this->postingForm['opsEnabled'] = false;
        }
        $this->postingForm['opsDesignationId'] = '';
        $this->postingForm['opsPayScaleName'] = '';
    }

    protected function postingWingParentId(): ?int
    {
        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($this->postingForm['orgRegionalOfficeId'] ?? null)
                ? (int) $this->postingForm['orgRegionalOfficeId']
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($this->postingForm['orgSubOfficeId'] ?? null)
                ? (int) $this->postingForm['orgSubOfficeId']
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    protected function clearPostingOrgFromLevel(string $fromLevel): void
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
            if ($field) {
                $this->postingForm[$field] = '';
            }
        }
    }

    protected function refreshPostingEmploymentTypeLabel(): void
    {
        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        $current = trim((string) ($this->postingForm['employeeTypeName'] ?? ''));
        $typeName = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $current));

        // Prefer already-hydrated type name; avoid reloading the whole employee on each cascade.
        if ($typeName === '') {
            $employee = null;
            if (method_exists($this, 'getRecord')) {
                $record = $this->getRecord();
                if ($record instanceof HrmsEmployee) {
                    $record->loadMissing(['employeeType']);
                    $employee = $record;
                }
            }

            if (! $employee && $this->actionEmployeeId !== null) {
                $employee = HrmsEmployee::query()
                    ->with(['employeeType'])
                    ->find($this->actionEmployeeId);
            }

            $typeName = trim((string) ($employee?->employeeType?->name ?? ''));
        }

        if ($typeName === '') {
            $this->postingForm['employeeTypeName'] = '';

            return;
        }

        $bps = $this->resolvePostingBpsLabel(null, $designationId);
        $this->postingForm['employeeTypeName'] = filled($bps) ? $typeName.' ('.$bps.')' : $typeName;
    }

    protected function formatPostingEmploymentTypeLabel(?HrmsEmployee $employee, ?int $designationId = null): string
    {
        $typeName = trim((string) ($employee?->employeeType?->name ?? ''));
        if ($typeName === '') {
            return '';
        }

        $bps = $this->resolvePostingBpsLabel($employee, $designationId);

        return filled($bps) ? $typeName.' ('.$bps.')' : $typeName;
    }

    protected function formatPostingDesignationLabel(?HrmsDesignation $designation, ?HrmsEmployee $employee = null): string
    {
        if (! $designation) {
            return '';
        }

        return trim(HrmsNavttcRoleLevels::designationDisplayName($designation, $employee));
    }

    protected function resolvePostingBpsLabel(?HrmsEmployee $employee, ?int $designationId = null): ?string
    {
        $candidates = [];

        if ($designationId) {
            $formDesignationId = filled($this->postingForm['designationId'] ?? null)
                ? (int) $this->postingForm['designationId']
                : null;
            $designation = $formDesignationId === $designationId
                ? $this->postingDesignationModel()
                : HrmsDesignation::query()->with('payScale:id,name')->find($designationId);
            if (filled($designation?->payScaleLabel())) {
                $candidates[] = (string) $designation->payScaleLabel();
            }
        }

        if (filled($employee?->designation?->payScaleLabel())) {
            $candidates[] = (string) $employee->designation->payScaleLabel();
        }

        if (filled($employee?->resolvedPayScaleGrade())) {
            $candidates[] = (string) $employee->resolvedPayScaleGrade();
        }

        foreach ($candidates as $candidate) {
            $normalized = $this->normalizeBpsLabel($candidate);
            if (filled($normalized)) {
                return $normalized;
            }
        }

        return null;
    }

    protected function normalizeBpsLabel(string $label): ?string
    {
        $label = trim($label);
        if ($label === '') {
            return null;
        }

        if (preg_match('/bps\s*[-]?\s*(\d+)/i', $label, $m)) {
            return 'BPS-'.$m[1];
        }

        if (preg_match('/^\d+$/', $label)) {
            return 'BPS-'.$label;
        }

        return $label;
    }

    protected function inferOfficeScopeFromEmployee(?HrmsEmployee $employee): string
    {
        if (! $employee) {
            return '';
        }

        if (filled($employee->orgSubOfficeId)) {
            return HrmsOfficeScope::SUB_OFFICE;
        }

        if (filled($employee->orgRegionalOfficeId)) {
            return HrmsOfficeScope::REGIONAL_OFFICE;
        }

        if (filled($employee->orgWingId)) {
            $wingScope = \App\Models\HrmsOrgWing::query()
                ->whereKey((int) $employee->orgWingId)
                ->value('officeScope');

            return filled($wingScope) ? (string) $wingScope : HrmsOfficeScope::HEAD_OFFICE;
        }

        if (
            filled($employee->orgHeadId)
            && (
                NavttcHqHierarchy::isHqPostRole($employee->roleLevelCode)
                || filled($employee->directorId)
                || filled($employee->deputyDirectorId)
                || filled($employee->assistantDirectorId)
            )
        ) {
            return HrmsOfficeScope::HEAD_OFFICE;
        }

        // No known placement — keep empty so Place of Posting shows its placeholder.
        return '';
    }

    protected function recalculatePostingDuration(): void
    {
        $from = $this->parsePostingDateInput($this->postingForm['dateFrom'] ?? null);
        $to = $this->parsePostingDateInput($this->postingForm['dateTo'] ?? null);

        if (! filled($from) || ! filled($to)) {
            $this->postingForm['duration'] = '';

            return;
        }

        try {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->startOfDay();
            if ($end->lt($start)) {
                $this->postingForm['duration'] = '';

                return;
            }

            if ($this->postingDurationUsesMonths()) {
                // Whole calendar months only — do not round a short span up to 1.
                $months = (int) $start->diffInMonths($end);
                $this->postingForm['duration'] = (string) max(0, $months);
            } else {
                $this->postingForm['duration'] = (string) ((int) $start->diffInDays($end) + 1);
            }
        } catch (\Throwable) {
            $this->postingForm['duration'] = '';
        }
    }

    protected function refreshPostingComputedTerms(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->with('employeeType')->find($this->actionEmployeeId);
        if (! $employee) {
            return;
        }

        $dateFrom = $this->parsePostingDateInput($this->postingForm['dateFrom'] ?? null);
        $terms = filled($dateFrom) && $employee->employeeType
            ? HrmsEmployeeTypeTerms::resolve(
                $employee->employeeType,
                $employee->dateOfBirth,
                $dateFrom,
            )
            : HrmsEmployeeTypeTerms::resolveForEmployee($employee);

        $this->postingForm['durationRemaining'] = $terms['duration'] ?? '';
        $this->postingForm['endDate'] = $this->formatPostingDateForForm($terms['dateOfRetirement'] ?? null);
    }

    protected function formatPostingDateForForm(mixed $date): string
    {
        if (! filled($date)) {
            return '';
        }

        try {
            if ($date instanceof \Carbon\CarbonInterface) {
                return $date->format('d-m-Y');
            }

            return Carbon::parse((string) $date)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    protected function parsePostingDateInput(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return $value;
            }
        }
    }

    protected function formatInclusiveDuration(Carbon $start, Carbon $end): string
    {
        $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;

        return $days.' day'.($days === 1 ? '' : 's');
    }

    protected function initializeDisciplinaryForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['disciplinaryActions' => fn ($q) => $q->orderByDesc('actionDate')->orderByDesc('id')])
            ->find($this->actionEmployeeId);

        $existing = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->disciplinaryActions->first()
            : null;

        $this->disciplinaryFormEpoch++;
        $this->editingDisciplinaryId = $existing ? (int) $existing->id : null;

        $penaltyType = (string) ($existing?->severity ?: HrmsDisciplinaryPenalties::TYPE_MINOR);
        if (! array_key_exists($penaltyType, HrmsDisciplinaryPenalties::typeOptions())) {
            $penaltyType = HrmsDisciplinaryPenalties::TYPE_MINOR;
        }

        $penalty = (string) ($existing?->actionType ?: '');
        if ($penalty !== '' && ! HrmsDisciplinaryPenalties::isValidPenaltyForType($penaltyType, $penalty)) {
            $penalty = '';
        }

        $this->disciplinaryForm = [
            'penaltyType' => $penaltyType,
            'penalty' => $penalty,
            'dateOfPenalty' => $existing?->actionDate?->format('d-m-Y') ?: now()->format('d-m-Y'),
            'authority' => (string) ($existing?->authority ?: ''),
            'remarks' => (string) ($existing?->remarks ?: ''),
        ];

        $this->activeEmployeeActionModal = 'disciplinary';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDisciplinaryFormPenaltyType(): void
    {
        $type = (string) ($this->disciplinaryForm['penaltyType'] ?? '');
        $penalty = (string) ($this->disciplinaryForm['penalty'] ?? '');

        if ($penalty !== '' && ! HrmsDisciplinaryPenalties::isValidPenaltyForType($type, $penalty)) {
            $this->disciplinaryForm['penalty'] = '';
        }
    }

    public function saveDisciplinaryAction(): void
    {
        if ($this->actionEmployeeId === null && method_exists($this, 'getRecord')) {
            $record = $this->getRecord();
            if ($record) {
                $this->prepareEmployeeActionModal((int) $record->getKey());
            }
        }

        if ($this->actionEmployeeId === null) {
            $this->setEmployeeActionAlert('error', __('Employee context was lost. Refresh the page and try again.'));

            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record disciplinary actions.'));

            return;
        }

        foreach (['authority', 'remarks'] as $field) {
            if (($this->disciplinaryForm[$field] ?? null) === '') {
                $this->disciplinaryForm[$field] = null;
            }
        }

        $this->disciplinaryForm['dateOfPenalty'] = $this->parsePostingDateInput($this->disciplinaryForm['dateOfPenalty'] ?? null);

        try {
            $validated = $this->validate([
                'disciplinaryForm.penaltyType' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsDisciplinaryPenalties::typeOptions()))],
                'disciplinaryForm.penalty' => ['required', 'string', 'max:100'],
                'disciplinaryForm.dateOfPenalty' => ['required', 'date'],
                'disciplinaryForm.authority' => ['nullable', 'string', 'max:255'],
                'disciplinaryForm.remarks' => ['nullable', 'string', 'max:2000'],
            ]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->setEmployeeActionAlert('error', __('Select Type of Penalty, Penalty, and Date of Penalty, then click Save.'));
            if (class_exists(\Filament\Notifications\Notification::class)) {
                \Filament\Notifications\Notification::make()
                    ->danger()
                    ->title(__('Disciplinary form incomplete'))
                    ->body(__('Penalty is still on “Select penalty”. Choose a penalty, then save.'))
                    ->send();
            }
            $this->dispatch('hrms-scroll-to-top');

            throw $exception;
        }

        $form = $validated['disciplinaryForm'];

        if (! HrmsDisciplinaryPenalties::isValidPenaltyForType($form['penaltyType'], $form['penalty'])) {
            $this->addError('disciplinaryForm.penalty', __('Select a valid penalty for the selected type.'));
            $this->setEmployeeActionAlert('error', __('Select a valid penalty for the selected type.'));

            return;
        }

        $case = null;
        if ($this->editingDisciplinaryId) {
            $case = HrmsEmployeeDisciplinaryAction::query()
                ->whereKey($this->editingDisciplinaryId)
                ->where('employeeId', (int) $employee->getKey())
                ->first();
        }
        $wasUpdate = $case !== null;

        $attributes = [
            'actionType' => $form['penalty'],
            'severity' => $form['penaltyType'],
            'actionDate' => $form['dateOfPenalty'],
            'authority' => $form['authority'] ?: null,
            'remarks' => $form['remarks'] ?: null,
        ];

        if ($case) {
            $case->update($attributes);
        } else {
            HrmsEmployeeDisciplinaryAction::query()->create(array_merge(
                ['employeeId' => (int) $employee->getKey()],
                $attributes,
            ));
        }

        if ($this->employeeModulesInline) {
            $this->initializeDisciplinaryForm();
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::DISCIPLINARY, [
            ['label' => 'Penalty type', 'value' => (string) ($form['penaltyType'] ?? '—')],
            ['label' => 'Penalty', 'value' => (string) ($form['penalty'] ?? '—')],
            ['label' => 'Date of penalty', 'value' => (string) ($form['dateOfPenalty'] ?? '—')],
            ['label' => 'Authority', 'value' => (string) (($form['authority'] ?? null) ?: '—')],
        ]);
        $this->setEmployeeActionAlert(
            'success',
            $wasUpdate
                ? __('Disciplinary proceeding updated for :name.', ['name' => $employee->full_name])
                : __('Disciplinary proceeding recorded for :name.', ['name' => $employee->full_name])
        );
        $this->dispatch('hrms-scroll-to-top');
    }

    protected function initializeHouseRequisitionForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['designation', 'employeeType', 'houseRequisitions'])
            ->find($this->actionEmployeeId);

        $snapshot = $this->employeeActionSnapshot($employee);
        $latestHouse = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->houseRequisitions?->sortByDesc('id')->first()
            : null;

        $typeOfAccommodation = (string) ($latestHouse?->typeOfAccommodation ?: '');

        $this->houseRequisitionForm = [
            'nameOfEmployee' => $snapshot['employeeName'],
            'designation' => $snapshot['designation'],
            'payScaleGrade' => $snapshot['payScale'],
            'employmentType' => $snapshot['employmentType'],
            'remainingPeriodOfDeputationService' => $latestHouse?->remainingPeriodOfDeputationService
                ?: ($snapshot['remainingPeriod'] ?: ''),
            'typeOfAccommodation' => $typeOfAccommodation,
            'accommodationAllottedBy' => (string) ($latestHouse?->accommodationAllottedBy ?: ''),
            'allottedAccommodationAddress' => (string) ($latestHouse?->allottedAccommodationAddress ?: ''),
            'standardRentRatePerMonth' => filled($latestHouse?->standardRentRatePerMonth)
                ? (string) $latestHouse->standardRentRatePerMonth
                : '',
            'paidFromDate' => $this->formatPostingDateForForm($latestHouse?->paidFromDate),
            'paidToDate' => $this->formatPostingDateForForm($latestHouse?->paidToDate),
            'standardRentPaidPeriod' => (string) ($latestHouse?->standardRentPaidPeriod ?: ''),
            'hiringType' => (string) ($latestHouse?->hiringType ?: ''),
            'nameOfOwner' => (string) ($latestHouse?->nameOfOwner ?: ''),
            'hiredHouseAddress' => (string) ($latestHouse?->hiredHouseAddress ?: ''),
            'periodOfLeaseAgreementYears' => filled($latestHouse?->periodOfLeaseAgreementYears)
                ? (string) $latestHouse->periodOfLeaseAgreementYears
                : '',
            'startDateOfLeaseAgreement' => $this->formatPostingDateForForm($latestHouse?->startDateOfLeaseAgreement),
            'endDateOfLeaseAgreement' => $this->formatPostingDateForForm($latestHouse?->endDateOfLeaseAgreement),
            'hiringRate' => filled($latestHouse?->hiringRate) ? (string) $latestHouse->hiringRate : '',
            'hiringPaidFromDate' => $this->formatPostingDateForForm($latestHouse?->hiringPaidFromDate),
            'hiringPaidToDate' => $this->formatPostingDateForForm($latestHouse?->hiringPaidToDate),
            'amountPaidForThePeriod' => filled($latestHouse?->amountPaidForThePeriod)
                ? (string) $latestHouse->amountPaidForThePeriod
                : '',
        ];

        $this->existingHouseRequisitions = ($this->shouldPrefillActionFormsFromExistingRecords() && $employee)
            ? $employee->houseRequisitions
                ->map(fn (HrmsEmployeeHouseRequisition $row): array => [
                    'id' => (int) $row->id,
                    'typeOfAccommodation' => HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation),
                    'paidFromDate' => ($row->paidFromDate ?? $row->hiringPaidFromDate)?->format('d-m-Y') ?: '—',
                    'paidToDate' => ($row->paidToDate ?? $row->hiringPaidToDate)?->format('d-m-Y') ?: '—',
                ])
                ->values()
                ->all()
            : [];

        $this->refreshHouseBudgetStatus();

        $this->activeEmployeeActionModal = 'house_requisition';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedHouseRequisitionFormTypeOfAccommodation(): void
    {
        $type = (string) ($this->houseRequisitionForm['typeOfAccommodation'] ?? '');

        // Clear opposite-branch fields whenever type changes (or is cleared).
        $this->houseRequisitionForm['accommodationAllottedBy'] = '';
        $this->houseRequisitionForm['allottedAccommodationAddress'] = '';
        $this->houseRequisitionForm['standardRentRatePerMonth'] = '';
        $this->houseRequisitionForm['paidFromDate'] = null;
        $this->houseRequisitionForm['paidToDate'] = null;
        $this->houseRequisitionForm['standardRentPaidPeriod'] = '';
        $this->houseRequisitionForm['hiringType'] = '';
        $this->houseRequisitionForm['nameOfOwner'] = '';
        $this->houseRequisitionForm['hiredHouseAddress'] = '';
        $this->houseRequisitionForm['periodOfLeaseAgreementYears'] = '';
        $this->houseRequisitionForm['startDateOfLeaseAgreement'] = null;
        $this->houseRequisitionForm['endDateOfLeaseAgreement'] = null;
        $this->houseRequisitionForm['hiringRate'] = '';
        $this->houseRequisitionForm['hiringPaidFromDate'] = null;
        $this->houseRequisitionForm['hiringPaidToDate'] = null;
        $this->houseRequisitionForm['amountPaidForThePeriod'] = '';

        $this->resetErrorBag([
            'houseRequisitionForm.accommodationAllottedBy',
            'houseRequisitionForm.allottedAccommodationAddress',
            'houseRequisitionForm.standardRentRatePerMonth',
            'houseRequisitionForm.paidFromDate',
            'houseRequisitionForm.paidToDate',
            'houseRequisitionForm.standardRentPaidPeriod',
            'houseRequisitionForm.hiringType',
            'houseRequisitionForm.nameOfOwner',
            'houseRequisitionForm.hiredHouseAddress',
            'houseRequisitionForm.periodOfLeaseAgreementYears',
            'houseRequisitionForm.startDateOfLeaseAgreement',
            'houseRequisitionForm.endDateOfLeaseAgreement',
            'houseRequisitionForm.hiringRate',
            'houseRequisitionForm.hiringPaidFromDate',
            'houseRequisitionForm.hiringPaidToDate',
            'houseRequisitionForm.amountPaidForThePeriod',
        ]);

        if ($type !== '') {
            $this->dispatch('hrms-flatpickr-refresh');
        }
    }

    public function saveHouseRequisitionAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['designation', 'employeeType'])
            ->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee) || ! HrmsAdPortalAccess::canManageHouseRequisition()) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record house requisitions.'));

            return;
        }

        $this->normalizeHouseRequisitionDates();

        $typeOfAccommodation = (string) ($this->houseRequisitionForm['typeOfAccommodation'] ?? '');

        $rules = [
            'houseRequisitionForm.typeOfAccommodation' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::accommodationTypeOptions()))],
            'houseRequisitionForm.remainingPeriodOfDeputationService' => ['nullable', 'string', 'max:100'],
        ];

        if (HrmsHouseRequisitionOptions::isGovernmentOwned($typeOfAccommodation)) {
            $rules = array_merge($rules, [
                'houseRequisitionForm.accommodationAllottedBy' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::allottedByOptions()))],
                'houseRequisitionForm.allottedAccommodationAddress' => ['nullable', 'string', 'max:500'],
                'houseRequisitionForm.standardRentRatePerMonth' => ['nullable', 'numeric', 'min:0'],
                'houseRequisitionForm.paidFromDate' => ['nullable', 'date'],
                'houseRequisitionForm.paidToDate' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.paidFromDate'],
                'houseRequisitionForm.standardRentPaidPeriod' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif (HrmsHouseRequisitionOptions::isHired($typeOfAccommodation)) {
            $rules = array_merge($rules, [
                'houseRequisitionForm.hiringType' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::hiringTypeOptions()))],
                'houseRequisitionForm.nameOfOwner' => ['nullable', 'string', 'max:255'],
                'houseRequisitionForm.hiredHouseAddress' => ['nullable', 'string', 'max:500'],
                'houseRequisitionForm.periodOfLeaseAgreementYears' => ['nullable', 'integer', 'min:1', 'max:99'],
                'houseRequisitionForm.startDateOfLeaseAgreement' => ['nullable', 'date'],
                'houseRequisitionForm.endDateOfLeaseAgreement' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.startDateOfLeaseAgreement'],
                'houseRequisitionForm.hiringRate' => ['nullable', 'numeric', 'min:0'],
                'houseRequisitionForm.hiringPaidFromDate' => ['nullable', 'date'],
                'houseRequisitionForm.hiringPaidToDate' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.hiringPaidFromDate'],
                'houseRequisitionForm.amountPaidForThePeriod' => ['nullable', 'numeric', 'min:0'],
            ]);
        }

        $validated = $this->validate($rules);
        $form = $validated['houseRequisitionForm'];
        $snapshot = $this->employeeActionSnapshot($employee);

        $payload = [
            'employeeId' => (int) $employee->getKey(),
            'nameOfEmployee' => $snapshot['employeeName'] ?: null,
            'designation' => $snapshot['designation'] ?: null,
            'payScaleGrade' => $snapshot['payScale'] ?: null,
            'employmentType' => $snapshot['employmentType'] ?: null,
            'remainingPeriodOfDeputationService' => $form['remainingPeriodOfDeputationService'] ?: ($snapshot['remainingPeriod'] ?: null),
            'typeOfAccommodation' => $form['typeOfAccommodation'],
            'accommodationAllottedBy' => null,
            'allottedAccommodationAddress' => null,
            'standardRentRatePerMonth' => null,
            'paidFromDate' => null,
            'paidToDate' => null,
            'standardRentPaidPeriod' => null,
            'hiringType' => null,
            'nameOfOwner' => null,
            'hiredHouseAddress' => null,
            'periodOfLeaseAgreementYears' => null,
            'startDateOfLeaseAgreement' => null,
            'endDateOfLeaseAgreement' => null,
            'hiringRate' => null,
            'hiringPaidFromDate' => null,
            'hiringPaidToDate' => null,
            'amountPaidForThePeriod' => null,
        ];

        if (HrmsHouseRequisitionOptions::isGovernmentOwned($form['typeOfAccommodation'] ?? null)) {
            $payload['accommodationAllottedBy'] = $form['accommodationAllottedBy'] ?? null;
            $payload['allottedAccommodationAddress'] = $form['allottedAccommodationAddress'] ?? null;
            $payload['standardRentRatePerMonth'] = $this->nullableDecimal($form['standardRentRatePerMonth'] ?? null);
            $payload['paidFromDate'] = $form['paidFromDate'] ?? null;
            $payload['paidToDate'] = $form['paidToDate'] ?? null;
            $payload['standardRentPaidPeriod'] = $form['standardRentPaidPeriod'] ?? null;
        } else {
            $payload['hiringType'] = $form['hiringType'] ?? null;
            $payload['nameOfOwner'] = $form['nameOfOwner'] ?? null;
            $payload['hiredHouseAddress'] = $form['hiredHouseAddress'] ?? null;
            $payload['periodOfLeaseAgreementYears'] = filled($form['periodOfLeaseAgreementYears'] ?? null) ? (int) $form['periodOfLeaseAgreementYears'] : null;
            $payload['startDateOfLeaseAgreement'] = $form['startDateOfLeaseAgreement'] ?? null;
            $payload['endDateOfLeaseAgreement'] = $form['endDateOfLeaseAgreement'] ?? null;
            $payload['hiringRate'] = $this->nullableDecimal($form['hiringRate'] ?? null);
            $payload['hiringPaidFromDate'] = $form['hiringPaidFromDate'] ?? null;
            $payload['hiringPaidToDate'] = $form['hiringPaidToDate'] ?? null;
            $payload['amountPaidForThePeriod'] = $this->nullableDecimal($form['amountPaidForThePeriod'] ?? null);
        }

        HrmsEmployeeHouseRequisition::query()->create($payload);

        $emailRows = $this->houseRequisitionEmailDetailRows($snapshot, $form);

        $this->closeEmployeeActionModal();
        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::HOUSE_REQUISITION, $emailRows);
        $this->setEmployeeActionAlert('success', __('House requisition recorded for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @param  array{employeeName: string, designation: string, payScale: string, employmentType: string, remainingPeriod: string}  $snapshot
     * @param  array<string, mixed>  $form
     * @return array<int, array{label: string, value: string}>
     */
    protected function houseRequisitionEmailDetailRows(array $snapshot, array $form): array
    {
        $rows = [
            ['label' => 'Name of employee', 'value' => (string) ($snapshot['employeeName'] ?: '—')],
            ['label' => 'Designation', 'value' => (string) ($snapshot['designation'] ?: '—')],
            ['label' => 'Pay scale grade', 'value' => (string) ($snapshot['payScale'] ?: '—')],
            ['label' => 'Employment type', 'value' => (string) ($snapshot['employmentType'] ?: '—')],
            [
                'label' => 'Remaining period of deputation / service',
                'value' => (string) (($form['remainingPeriodOfDeputationService'] ?? null) ?: ($snapshot['remainingPeriod'] ?: '—')),
            ],
            [
                'label' => 'Type of accommodation',
                'value' => HrmsHouseRequisitionOptions::accommodationLabel($form['typeOfAccommodation'] ?? null) ?: '—',
            ],
        ];

        if (HrmsHouseRequisitionOptions::isGovernmentOwned($form['typeOfAccommodation'] ?? null)) {
            $allottedBy = (string) ($form['accommodationAllottedBy'] ?? '');
            $rows[] = [
                'label' => 'Accommodation allotted by',
                'value' => HrmsHouseRequisitionOptions::allottedByOptions()[$allottedBy] ?? ($allottedBy !== '' ? $allottedBy : '—'),
            ];
            $rows[] = [
                'label' => 'Allotted accommodation address',
                'value' => (string) (($form['allottedAccommodationAddress'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Standard rent rate per month',
                'value' => filled($form['standardRentRatePerMonth'] ?? null)
                    ? (string) $form['standardRentRatePerMonth']
                    : '—',
            ];
            $rows[] = [
                'label' => 'Paid from',
                'value' => (string) (($form['paidFromDate'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Paid to',
                'value' => (string) (($form['paidToDate'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Standard rent paid period',
                'value' => (string) (($form['standardRentPaidPeriod'] ?? null) ?: '—'),
            ];
        } else {
            $hiringType = (string) ($form['hiringType'] ?? '');
            $rows[] = [
                'label' => 'Hiring type',
                'value' => HrmsHouseRequisitionOptions::hiringTypeOptions()[$hiringType] ?? ($hiringType !== '' ? $hiringType : '—'),
            ];
            $rows[] = [
                'label' => 'Name of owner',
                'value' => (string) (($form['nameOfOwner'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Hired house address',
                'value' => (string) (($form['hiredHouseAddress'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Period of lease agreement (years)',
                'value' => filled($form['periodOfLeaseAgreementYears'] ?? null)
                    ? (string) $form['periodOfLeaseAgreementYears']
                    : '—',
            ];
            $rows[] = [
                'label' => 'Lease start date',
                'value' => (string) (($form['startDateOfLeaseAgreement'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Lease end date',
                'value' => (string) (($form['endDateOfLeaseAgreement'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Hiring rate',
                'value' => filled($form['hiringRate'] ?? null) ? (string) $form['hiringRate'] : '—',
            ];
            $rows[] = [
                'label' => 'Hiring paid from',
                'value' => (string) (($form['hiringPaidFromDate'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Hiring paid to',
                'value' => (string) (($form['hiringPaidToDate'] ?? null) ?: '—'),
            ];
            $rows[] = [
                'label' => 'Amount paid for the period',
                'value' => filled($form['amountPaidForThePeriod'] ?? null)
                    ? (string) $form['amountPaidForThePeriod']
                    : '—',
            ];
        }

        return $rows;
    }

    public function deleteHouseRequisitionAction(int $requisitionId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee) || ! HrmsAdPortalAccess::canManageHouseRequisition()) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete house requisitions.'));

            return;
        }

        HrmsEmployeeHouseRequisition::query()
            ->whereKey($requisitionId)
            ->where('employeeId', (int) $employee->getKey())
            ->delete();

        $this->initializeHouseRequisitionForm();
        $this->setEmployeeActionAlert('success', __('House requisition removed.'));
    }

    protected function initializeMedicalReimbursementForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['designation', 'employeeType', 'medicalReimbursements'])
            ->find($this->actionEmployeeId);

        $snapshot = $this->employeeActionSnapshot($employee);
        $latestMedical = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->medicalReimbursements?->sortByDesc('id')->first()
            : null;

        $this->medicalReimbursementForm = [
            'nameOfEmployee' => $snapshot['employeeName'],
            'designation' => $snapshot['designation'],
            'payScaleGrade' => $snapshot['payScale'],
            'employmentType' => $snapshot['employmentType'],
            'reimbursementAmount' => filled($latestMedical?->reimbursementAmount)
                ? (string) $latestMedical->reimbursementAmount
                : '',
            'dateOfSanction' => $this->formatPostingDateForForm($latestMedical?->dateOfSanction)
                ?: now()->format('d-m-Y'),
            'natureOfTreatment' => (string) (
                $latestMedical?->natureOfTreatment
                ?: HrmsMedicalReimbursementOptions::NATURE_NORMAL
            ),
        ];

        $this->existingMedicalReimbursements = ($this->shouldPrefillActionFormsFromExistingRecords() && $employee)
            ? $employee->medicalReimbursements
                ->map(fn (HrmsEmployeeMedicalReimbursement $row): array => [
                    'id' => (int) $row->id,
                    'amount' => number_format((float) $row->reimbursementAmount, 2),
                    'dateOfSanction' => $row->dateOfSanction?->format('d-m-Y') ?: '—',
                    'nature' => HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment),
                ])
                ->values()
                ->all()
            : [];

        $this->refreshMedicalBudgetStatus();

        $this->activeEmployeeActionModal = 'medical_reimbursement';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedMedicalBudgetStatusBudgetAllocatedForTheFy(): void
    {
        $this->recalculateMedicalBudgetStatusBalance(persist: false);
    }

    public function updatedMedicalBudgetStatusReappropriation(): void
    {
        $this->recalculateMedicalBudgetStatusBalance(persist: false);
    }

    protected function refreshMedicalBudgetStatus(): void
    {
        $this->medicalBudgetStatus = $this->budgetStatusFromSnapshot(HrmsFyBudgetService::medicalSnapshot());
    }

    protected function refreshHouseBudgetStatus(): void
    {
        $this->houseBudgetStatus = $this->budgetStatusFromSnapshot(HrmsFyBudgetService::houseSnapshot());
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    protected function budgetStatusFromSnapshot(array $snapshot): array
    {
        return [
            'fyLabel' => $snapshot['fyLabel'] ?? '',
            'fyStart' => $snapshot['fyStart'] ?? '',
            'fyEnd' => $snapshot['fyEnd'] ?? '',
            'claimCount' => (int) ($snapshot['claimCount'] ?? 0),
            'budgetAllocatedForTheFy' => $snapshot['budgetAllocatedForTheFy'] ?? '0.00',
            'reappropriation' => $snapshot['reappropriation'] ?? '0.00',
            'expenditure' => $snapshot['expenditure'] ?? '0.00',
            'balance' => $snapshot['balance'] ?? '0.00',
        ];
    }

    protected function recalculateMedicalBudgetStatusBalance(bool $persist = false): void
    {
        $allocated = HrmsBudgetCalculator::toFloat($this->medicalBudgetStatus['budgetAllocatedForTheFy'] ?? 0);
        $reappropriation = HrmsBudgetCalculator::toFloat($this->medicalBudgetStatus['reappropriation'] ?? 0);
        $expenditure = HrmsBudgetCalculator::toFloat(
            str_replace(',', '', (string) ($this->medicalBudgetStatus['expenditure'] ?? 0))
        );

        $computed = HrmsBudgetCalculator::compute([
            'budgetAllocated' => $allocated,
            'reappropriation' => $reappropriation,
            'expenditure' => $expenditure,
        ]);

        $this->medicalBudgetStatus['balance'] = $computed['balance'];

        if ($persist) {
            HrmsFyBudgetService::upsertSettings(
                HrmsFyBudgetService::CATEGORY_MEDICAL,
                $allocated,
                $reappropriation,
            );
        }
    }

    public function saveMedicalReimbursementAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['designation', 'employeeType'])
            ->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee) || ! HrmsAdPortalAccess::canManageMedicalReimbursement()) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record medical reimbursements.'));

            return;
        }

        if (($this->medicalReimbursementForm['dateOfSanction'] ?? null) === '') {
            $this->medicalReimbursementForm['dateOfSanction'] = null;
        }

        $this->medicalReimbursementForm['dateOfSanction'] = $this->parsePostingDateInput($this->medicalReimbursementForm['dateOfSanction'] ?? null);

        $validated = $this->validate([
            'medicalReimbursementForm.reimbursementAmount' => ['required', 'numeric', 'min:0'],
            'medicalReimbursementForm.dateOfSanction' => ['nullable', 'date'],
            'medicalReimbursementForm.natureOfTreatment' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsMedicalReimbursementOptions::natureOfTreatmentOptions()))],
        ]);

        $form = $validated['medicalReimbursementForm'];
        $snapshot = $this->employeeActionSnapshot($employee);

        HrmsEmployeeMedicalReimbursement::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'nameOfEmployee' => $snapshot['employeeName'] ?: null,
            'designation' => $snapshot['designation'] ?: null,
            'payScaleGrade' => $snapshot['payScale'] ?: null,
            'employmentType' => $snapshot['employmentType'] ?: null,
            'reimbursementAmount' => $form['reimbursementAmount'],
            'dateOfSanction' => $form['dateOfSanction'] ?: null,
            'natureOfTreatment' => $form['natureOfTreatment'],
        ]);

        if ($this->employeeModulesInline) {
            $this->initializeMedicalReimbursementForm();
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::MEDICAL_REIMBURSEMENT, [
            ['label' => 'Name of employee', 'value' => (string) ($snapshot['employeeName'] ?: '—')],
            ['label' => 'Designation', 'value' => (string) ($snapshot['designation'] ?: '—')],
            ['label' => 'Pay scale grade', 'value' => (string) ($snapshot['payScale'] ?: '—')],
            ['label' => 'Employment type', 'value' => (string) ($snapshot['employmentType'] ?: '—')],
            ['label' => 'Reimbursement amount', 'value' => (string) $form['reimbursementAmount']],
            ['label' => 'Date of sanction', 'value' => (string) (($form['dateOfSanction'] ?? null) ?: '—')],
            ['label' => 'Nature of treatment', 'value' => HrmsMedicalReimbursementOptions::natureLabel($form['natureOfTreatment'] ?? null)],
        ]);
        $this->setEmployeeActionAlert('success', __('Medical reimbursement recorded for :name.', ['name' => $employee->full_name]));
    }

    public function deleteMedicalReimbursementAction(int $reimbursementId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee) || ! HrmsAdPortalAccess::canManageMedicalReimbursement()) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete medical reimbursements.'));

            return;
        }

        HrmsEmployeeMedicalReimbursement::query()
            ->whereKey($reimbursementId)
            ->where('employeeId', (int) $employee->getKey())
            ->delete();

        $this->initializeMedicalReimbursementForm();
        $this->setEmployeeActionAlert('success', __('Medical reimbursement removed.'));
    }

    protected function initializeExtensionForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['employeeType', 'designation', 'appointmentPeriods'])
            ->find($this->actionEmployeeId);
        $typeId = $employee?->employeeTypeId;
        $mode = 'unsupported';

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $mode = 'deputation';
        } elseif (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            $mode = 'contract';
        } elseif (
            HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            || HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            $mode = 'fixed_term';
        } elseif (HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $mode = 'charge';
        }

        $latest = null;
        if ($this->shouldPrefillActionFormsFromExistingRecords() && $employee) {
            $latest = $employee->appointmentPeriods
                ->sortByDesc('id')
                ->first(fn (HrmsEmployeeAppointmentPeriod $row): bool => $row->isExtensionRecord());
        }

        $chargeType = (string) ($latest?->contextValue('chargeType') ?: '');
        $chargeDesignationId = filled($latest?->contextValue('chargeDesignationId'))
            ? (string) $latest->contextValue('chargeDesignationId')
            : '';
        $chargeDesignationName = (string) ($latest?->contextValue('chargeDesignationName') ?: '');
        $chargePeriod = (string) ($latest?->contextValue('chargePeriod') ?: '');
        $chargeDuration = (string) ($latest?->contextValue('chargeDuration') ?: '');

        $lastPeriodTo = $latest?->contextValue('chargePeriodTo')
            ?? $latest?->extensionTo
            ?? $latest?->periodTo;
        $periodFrom = null;
        if (filled($lastPeriodTo)) {
            try {
                $periodFrom = Carbon::parse((string) $lastPeriodTo)->addDay()->format('d-m-Y');
            } catch (\Throwable) {
                $periodFrom = $this->formatPostingDateForForm($lastPeriodTo);
            }
        }

        $this->extensionForm = [
            'mode' => $mode,
            'employeeTypeName' => $employee?->employeeType?->name ?: '',
            'chargeType' => $chargeType,
            'chargeDesignationId' => $chargeDesignationId,
            'chargeDesignationName' => $chargeDesignationName,
            'chargePeriod' => $chargePeriod,
            'chargePeriodFrom' => $periodFrom ?: now()->format('d-m-Y'),
            'chargePeriodTo' => '',
            'chargeDuration' => $chargeDuration,
        ];

        if ($chargeType !== '') {
            $this->syncExtensionChargePosition();
            $this->recalculateExtensionChargePeriodTo();
            $this->recalculateExtensionChargeDuration();
        }

        $this->activeEmployeeActionModal = 'extension';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedExtensionFormChargeType(): void
    {
        $this->syncExtensionChargePosition();
        $this->dispatch('hrms-extension-charge-options-updated');
    }

    public function updatedExtensionFormChargeDesignationId(): void
    {
        $this->syncExtensionChargeDesignationName();
    }

    public function updatedExtensionFormChargePeriod(): void
    {
        $this->recalculateExtensionChargePeriodTo();
        $this->recalculateExtensionChargeDuration();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedExtensionFormChargePeriodFrom(): void
    {
        $this->recalculateExtensionChargePeriodTo();
        $this->recalculateExtensionChargeDuration();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedExtensionFormChargePeriodTo(): void
    {
        $this->recalculateExtensionChargeDuration();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveExtensionAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->with(['employeeType', 'designation'])->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record extensions.'));

            return;
        }

        $mode = (string) ($this->extensionForm['mode'] ?? 'unsupported');
        if ($mode === 'unsupported') {
            $this->setEmployeeActionAlert('error', __('Extension is not applicable for this employment type.'));

            return;
        }

        $this->syncExtensionChargeDesignationName();

        $this->extensionForm['chargePeriodFrom'] = $this->parsePostingDateInput($this->extensionForm['chargePeriodFrom'] ?? null);
        $this->recalculateExtensionChargePeriodTo();
        $this->extensionForm['chargePeriodTo'] = $this->parsePostingDateInput($this->extensionForm['chargePeriodTo'] ?? null);
        $this->recalculateExtensionChargeDuration();

        $validated = $this->validate([
            'extensionForm.chargeType' => ['required', 'string', 'in:'.implode(',', HrmsPostingChargeTypes::values())],
            'extensionForm.chargeDesignationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'extensionForm.chargeDesignationName' => ['nullable', 'string', 'max:255'],
            'extensionForm.chargePeriod' => ['required', 'string', 'max:50'],
            'extensionForm.chargePeriodFrom' => ['required', 'date'],
            'extensionForm.chargePeriodTo' => ['required', 'date', 'after_or_equal:extensionForm.chargePeriodFrom'],
            'extensionForm.chargeDuration' => ['nullable', 'string', 'max:100'],
        ]);

        $form = array_merge($this->extensionForm, $validated['extensionForm']);

        $designationId = (int) ($form['chargeDesignationId'] ?? 0);
        $periodFrom = (string) ($form['chargePeriodFrom'] ?? '');
        $periodTo = (string) ($form['chargePeriodTo'] ?? '');

        if ($this->extensionDuplicateExists((int) $employee->getKey(), $designationId, $periodFrom, $periodTo)) {
            $this->addError(
                'extensionForm.chargePeriodTo',
                __('An extension with the same designation and period already exists.')
            );

            return;
        }

        HrmsEmployeeAppointmentPeriod::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'employeeTypeId' => $employee->employeeTypeId,
            'periodFrom' => $form['chargePeriodFrom'] ?? null,
            'periodTo' => $form['chargePeriodTo'] ?? null,
            'extensionFrom' => $form['chargePeriodFrom'] ?? null,
            'extensionTo' => $form['chargePeriodTo'] ?? null,
            'status' => 'active',
            'context' => $this->extensionChargeContext($form, 'extension_action', [
                'extensionMode' => $mode,
            ]),
        ]);

        if ($this->employeeModulesInline) {
            $this->initializeExtensionForm();
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction(
            $employee,
            HrmsEmailActivityType::EXTENSION,
            $this->extensionEmailDetailRows($mode, $form),
        );
        $this->setEmployeeActionAlert('success', __('Extension recorded for :name.', ['name' => $employee->full_name]));
    }

    protected function extensionDuplicateExists(
        int $employeeId,
        int $designationId,
        string $periodFrom,
        string $periodTo,
    ): bool {
        if ($designationId <= 0 || $periodFrom === '' || $periodTo === '') {
            return false;
        }

        $normalizeDate = function (mixed $value): ?string {
            if (! filled($value)) {
                return null;
            }

            if ($value instanceof \Carbon\CarbonInterface) {
                return $value->toDateString();
            }

            try {
                return Carbon::parse((string) $value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        };

        return HrmsEmployeeAppointmentPeriod::query()
            ->where('employeeId', $employeeId)
            ->get()
            ->contains(function (HrmsEmployeeAppointmentPeriod $row) use ($designationId, $periodFrom, $periodTo, $normalizeDate): bool {
                if (! $row->isExtensionRecord()) {
                    return false;
                }

                if ((int) $row->contextValue('chargeDesignationId') !== $designationId) {
                    return false;
                }

                $existingFrom = $normalizeDate($row->contextValue('chargePeriodFrom'))
                    ?? $normalizeDate($row->periodFrom)
                    ?? $normalizeDate($row->extensionFrom);
                $existingTo = $normalizeDate($row->contextValue('chargePeriodTo'))
                    ?? $normalizeDate($row->periodTo)
                    ?? $normalizeDate($row->extensionTo);

                return $existingFrom === $periodFrom && $existingTo === $periodTo;
            });
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<int, array{label: string, value: string}>
     */
    protected function extensionEmailDetailRows(string $mode, array $form): array
    {
        $chargeOptions = HrmsPostingChargeTypes::options();
        $periodOptions = HrmsPostingChargeTypes::periodOptions();
        $chargeLabel = $chargeOptions[(string) ($form['chargeType'] ?? '')] ?? (string) ($form['chargeType'] ?? '—');
        $periodLabel = $periodOptions[(string) ($form['chargePeriod'] ?? '')] ?? (string) (($form['chargePeriod'] ?? null) ?: '—');

        $designationName = trim((string) ($form['chargeDesignationName'] ?? ''));
        if ($designationName === '' && filled($form['chargeDesignationId'] ?? null)) {
            $designationName = (string) (HrmsDesignation::query()
                ->whereKey((int) $form['chargeDesignationId'])
                ->value('name') ?? '');
        }

        $rows = [
            ['label' => 'Extension type', 'value' => match ($mode) {
                'deputation' => 'Deputation extension',
                'contract' => 'Contract extension',
                'fixed_term' => 'Resource person / fixed-term extension',
                'charge' => 'Charge period',
                default => ucfirst(str_replace('_', ' ', $mode)),
            }],
            ['label' => 'Type of Charge', 'value' => $chargeLabel],
            ['label' => 'Designation', 'value' => $designationName !== '' ? $designationName : '—'],
            ['label' => 'Charge Period', 'value' => $periodLabel],
            ['label' => 'Period from', 'value' => (string) (($form['chargePeriodFrom'] ?? null) ?: '—')],
            ['label' => 'Period to', 'value' => (string) (($form['chargePeriodTo'] ?? null) ?: '—')],
        ];

        if (filled($form['chargeDuration'] ?? null)) {
            $rows[] = ['label' => 'Duration', 'value' => (string) $form['chargeDuration']];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function extensionChargeContext(array $form, string $source, array $extra = []): array
    {
        $context = array_merge(['source' => $source], $extra);

        if (filled($form['chargeType'] ?? null)) {
            $context['chargeType'] = $form['chargeType'];
            $context['chargeDesignationId'] = filled($form['chargeDesignationId'] ?? null)
                ? (int) $form['chargeDesignationId']
                : null;
            $context['chargeDesignationName'] = $form['chargeDesignationName'] ?? null;
            $context['chargePeriod'] = $form['chargePeriod'] ?? null;
            $context['chargePeriodFrom'] = $form['chargePeriodFrom'] ?? null;
            $context['chargePeriodTo'] = $form['chargePeriodTo'] ?? null;
            $context['chargeDuration'] = $form['chargeDuration'] ?? null;
        }

        return $context;
    }

    protected function syncExtensionChargePosition(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $chargeType = $this->extensionForm['chargeType'] ?? null;
        if (! filled($chargeType)) {
            $this->extensionForm['chargeDesignationId'] = '';
            $this->extensionForm['chargeDesignationName'] = '';

            return;
        }

        $employee = HrmsEmployee::query()->with('designation')->find($this->actionEmployeeId);
        if (! $employee) {
            return;
        }

        $options = HrmsPostingChargeTypes::designationOptionsForCharge($employee, (string) $chargeType);
        $selectedId = (string) ($this->extensionForm['chargeDesignationId'] ?? '');
        $validIds = array_column($options, 'id');

        if ($selectedId === '' || ! in_array($selectedId, $validIds, true)) {
            $this->extensionForm['chargeDesignationId'] = $options[0]['id'] ?? '';
        }

        $this->syncExtensionChargeDesignationName($employee);
    }

    protected function syncExtensionChargeDesignationName(
        ?HrmsEmployee $employee = null,
        ?HrmsDesignation $designation = null,
    ): void {
        $designationId = $this->extensionForm['chargeDesignationId'] ?? null;
        if (! filled($designationId)) {
            $this->extensionForm['chargeDesignationName'] = '';

            return;
        }

        $employee ??= HrmsEmployee::query()->find($this->actionEmployeeId);
        $designation ??= HrmsDesignation::query()->find((int) $designationId);

        $this->extensionForm['chargeDesignationName'] = $designation
            ? HrmsNavttcRoleLevels::designationDisplayName($designation, $employee)
            : '';
    }

    protected function recalculateExtensionChargePeriodTo(): void
    {
        $period = $this->extensionForm['chargePeriod'] ?? null;
        $from = $this->parsePostingDateInput($this->extensionForm['chargePeriodFrom'] ?? null);
        $end = HrmsPostingChargeTypes::periodEndDate(is_string($period) ? $period : null, $from);

        if ($end) {
            $this->extensionForm['chargePeriodTo'] = $end->format('d-m-Y');
        }
    }

    protected function recalculateExtensionChargeDuration(): void
    {
        $from = $this->parsePostingDateInput($this->extensionForm['chargePeriodFrom'] ?? null);
        $to = $this->parsePostingDateInput($this->extensionForm['chargePeriodTo'] ?? null);

        if (! filled($from) || ! filled($to)) {
            return;
        }

        try {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->startOfDay();
            if ($end->lt($start)) {
                return;
            }

            $this->extensionForm['chargeDuration'] = $this->formatInclusiveDuration($start, $end);
        } catch (\Throwable) {
            // Keep existing duration on parse errors.
        }
    }

    protected function initializeEmploymentTypeChangeForm(): void
    {
        $employee = HrmsEmployee::query()->with('employeeType')->find($this->actionEmployeeId);
        if (! $employee) {
            return;
        }

        $this->employmentTypeChangeForm = [
            'currentTypeName' => (string) ($employee->employeeType?->name ?? '—'),
            'dateOfBirth' => $employee->dateOfBirth?->toDateString(),
            'employeeTypeId' => $employee->employeeTypeId ? (string) $employee->employeeTypeId : '',
            'contractScheme' => '',
            'projectId' => $employee->projectId ? (string) $employee->projectId : '',
            'designationId' => $employee->designationId ? (string) $employee->designationId : '',
            'payScaleGrade' => (string) ($employee->resolvedPayScaleGrade() ?? ''),
            'joiningDate' => $this->formatPostingDateForForm($employee->joiningDate),
            'governmentServiceEntryDate' => $this->formatPostingDateForForm($employee->governmentServiceEntryDate),
            'quotaId' => $employee->quotaId ? (string) $employee->quotaId : '',
            'dateOfRetirement' => $this->formatPostingDateForForm($employee->dateOfRetirement),
            'previousDepartmentName' => (string) ($employee->previousDepartmentName ?? ''),
            'previousDesignationWithBps' => (string) ($employee->previousDesignationWithBps ?? ''),
            'initialDeputationPeriodYears' => $employee->initialDeputationPeriodYears
                ? (string) $employee->initialDeputationPeriodYears
                : '3',
            'deputationCompletionDate' => $this->formatPostingDateForForm($employee->deputationCompletionDate),
            'firstTimePostingInNavttc' => (string) ($employee->firstTimePostingInNavttc ?? ''),
            'deputationTermNumber' => (string) ($employee->deputationTermNumber ?? ''),
            'deputationFileNo' => (string) ($employee->deputationFileNo ?? ''),
            'initialContractPeriodMonths' => '12',
            'contractInitialExpiryDate' => '',
            'resourcePersonTermDays' => '89',
            'resourcePersonExpiryDate' => '',
            'duration' => (string) ($employee->duration ?? ''),
        ];

        // Prefill contract / fixed-term form helpers from current end when possible.
        if (HrmsEmployeeForm::isContractEmploymentType($employee->employeeTypeId)
            && $employee->joiningDate
            && $employee->dateOfRetirement
        ) {
            $months = (int) $employee->joiningDate->diffInMonths($employee->dateOfRetirement);
            if ($months > 0) {
                $this->employmentTypeChangeForm['initialContractPeriodMonths'] = (string) $months;
            }
            $this->employmentTypeChangeForm['contractInitialExpiryDate'] = $this->formatPostingDateForForm(
                $employee->dateOfRetirement
            );
        }

        if (
            (
                HrmsEmployeeForm::isResourcePersonEmploymentType($employee->employeeTypeId)
                || HrmsEmployeeForm::isShortTermEmploymentType($employee->employeeTypeId)
            )
            && $employee->joiningDate
            && $employee->dateOfRetirement
        ) {
            $days = (int) $employee->joiningDate->diffInDays($employee->dateOfRetirement);
            if ($days > 0) {
                $this->employmentTypeChangeForm['resourcePersonTermDays'] = (string) $days;
            }
            $this->employmentTypeChangeForm['resourcePersonExpiryDate'] = $this->formatPostingDateForForm(
                $employee->dateOfRetirement
            );
        }

        $this->syncEmploymentTypeChangeDerivedFields(false);
        $this->activeEmployeeActionModal = 'employment_type_change';
    }

    public function updatedEmploymentTypeChangeFormEmployeeTypeId(): void
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;

        $this->employmentTypeChangeForm['projectId'] = '';
        $this->employmentTypeChangeForm['contractScheme'] = '';
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleGrade'] = '';
        $this->employmentTypeChangeForm['quotaId'] = '';
        $this->employmentTypeChangeForm['governmentServiceEntryDate'] = '';
        $this->employmentTypeChangeForm['previousDepartmentName'] = '';
        $this->employmentTypeChangeForm['previousDesignationWithBps'] = '';
        $this->employmentTypeChangeForm['initialDeputationPeriodYears'] = '';
        $this->employmentTypeChangeForm['deputationCompletionDate'] = '';
        $this->employmentTypeChangeForm['firstTimePostingInNavttc'] = '';
        $this->employmentTypeChangeForm['deputationTermNumber'] = '';
        $this->employmentTypeChangeForm['deputationFileNo'] = '';
        $this->employmentTypeChangeForm['initialContractPeriodMonths'] = '';
        $this->employmentTypeChangeForm['contractInitialExpiryDate'] = '';
        $this->employmentTypeChangeForm['resourcePersonTermDays'] = '';
        $this->employmentTypeChangeForm['resourcePersonExpiryDate'] = '';
        $this->employmentTypeChangeForm['dateOfRetirement'] = '';
        $this->employmentTypeChangeForm['duration'] = '';

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $this->employmentTypeChangeForm['initialDeputationPeriodYears'] = '3';
        }

        if (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            $this->employmentTypeChangeForm['contractScheme'] = '';
            $this->employmentTypeChangeForm['initialContractPeriodMonths'] = '12';
        }

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            $designationId = HrmsEmployeeForm::resourcePersonDesignationId();
            $this->employmentTypeChangeForm['designationId'] = $designationId ? (string) $designationId : '';
            $this->employmentTypeChangeForm['payScaleGrade'] = HrmsEmployeeEmploymentTypeChange::payScaleGradeForDesignation(
                $designationId
            ) ?? '';
            $this->employmentTypeChangeForm['resourcePersonTermDays'] = '89';
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $this->employmentTypeChangeForm['resourcePersonTermDays'] = '89';
        }

        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormContractScheme(): void
    {
        $this->employmentTypeChangeForm['projectId'] = '';
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleGrade'] = '';
        if (! filled($this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? null)) {
            $this->employmentTypeChangeForm['initialContractPeriodMonths'] = '12';
        }
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormPositionProjectId(): void
    {
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleGrade'] = '';
    }

    public function updatedEmploymentTypeChangeFormDesignationId(): void
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            return;
        }

        $this->employmentTypeChangeForm['payScaleGrade'] = HrmsEmployeeEmploymentTypeChange::payScaleGradeForDesignation(
            $this->employmentTypeChangeForm['designationId'] ?? null
        ) ?? '';
    }

    public function updatedEmploymentTypeChangeFormJoiningDate(): void
    {
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormInitialContractPeriodMonths(): void
    {
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormInitialDeputationPeriodYears(): void
    {
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormResourcePersonTermDays(): void
    {
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormDeputationCompletionDate(): void
    {
        $parsed = $this->parsePostingDateInput($this->employmentTypeChangeForm['deputationCompletionDate'] ?? null);
        $this->employmentTypeChangeForm['deputationCompletionDate'] = $this->formatPostingDateForForm($parsed);
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedEmploymentTypeChangeFormFirstTimePostingInNavttc(): void
    {
        if (($this->employmentTypeChangeForm['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $this->employmentTypeChangeForm['deputationTermNumber'] = '';
            $this->employmentTypeChangeForm['deputationFileNo'] = '';
        }
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangeTypeOptions(): array
    {
        return collect(HrmsEmployeeType::employmentDetailSelectOptions())
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangeProjectOptions(): array
    {
        return HrmsProject::selectOptionsForEmployeeType(
            $this->employmentTypeChangeForm['employeeTypeId'] ?? null,
        );
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangeDesignationOptions(): array
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
        $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
        $usesProject = HrmsEmployeeForm::usesProjectDesignations($typeId);
        $projectId = $this->employmentTypeChangeForm['projectId'] ?? null;

        if ($isResource) {
            return HrmsDesignation::selectOptionsForEmployeeType($typeId, null, true);
        }

        if ($usesProject) {
            return filled($projectId)
                ? HrmsDesignation::selectOptionsForEmployeeType($typeId, $projectId, false)
                : [];
        }

        return HrmsDesignation::selectOptionsForEmployeeType($typeId, null, false);
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangePayScaleOptions(): array
    {
        return HrmsEmployeeEmploymentTypeChange::payScaleOptionsForDesignation(
            $this->employmentTypeChangeForm['designationId'] ?? null,
        );
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangeQuotaOptions(): array
    {
        return collect(HrmsQuota::selectOptions())
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();
    }

    public function employmentTypeChangeCanSelectDesignation(): bool
    {
        return HrmsEmployeeEmploymentTypeChange::canSelectDesignation(
            $this->employmentTypeChangeForm['employeeTypeId'] ?? null,
            $this->employmentTypeChangeForm['contractScheme'] ?? null,
            $this->employmentTypeChangeForm['projectId'] ?? null,
        );
    }

    public function saveEmploymentTypeChangeAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to change employment type.'));

            return;
        }

        $this->employmentTypeChangeForm['joiningDate'] = $this->parsePostingDateInput(
            $this->employmentTypeChangeForm['joiningDate'] ?? null
        );
        $this->employmentTypeChangeForm['governmentServiceEntryDate'] = $this->parsePostingDateInput(
            $this->employmentTypeChangeForm['governmentServiceEntryDate'] ?? null
        );

        $this->syncEmploymentTypeChangeDerivedFields();

        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
        $rules = [
            'employmentTypeChangeForm.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'employmentTypeChangeForm.joiningDate' => ['required', 'date'],
            'employmentTypeChangeForm.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
        ];

        if (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.initialContractPeriodMonths'] = ['required', 'integer', 'min:1', 'max:60'];
            $rules['employmentTypeChangeForm.payScaleGrade'] = ['required', 'string', 'max:50'];
            if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
                $rules['employmentTypeChangeForm.projectId'] = ['required', 'integer', 'exists:hrms_projects,id'];
            }
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.resourcePersonTermDays'] = ['required', 'integer', 'min:1', 'max:365'];
            $rules['employmentTypeChangeForm.payScaleGrade'] = ['required', 'string', 'max:50'];
            if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
                $rules['employmentTypeChangeForm.projectId'] = ['required', 'integer', 'exists:hrms_projects,id'];
            }
        }

        if (HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.payScaleGrade'] = ['required', 'string', 'max:50'];
            $rules['employmentTypeChangeForm.governmentServiceEntryDate'] = ['nullable', 'date'];
            $rules['employmentTypeChangeForm.quotaId'] = ['nullable', 'integer', 'exists:hrms_quotas,id'];
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.payScaleGrade'] = ['required', 'string', 'max:50'];
            $rules['employmentTypeChangeForm.initialDeputationPeriodYears'] = ['required', 'integer', 'min:1', 'max:10'];
            $rules['employmentTypeChangeForm.deputationCompletionDate'] = ['required', 'date'];
            $rules['employmentTypeChangeForm.firstTimePostingInNavttc'] = ['required', 'in:yes,no'];
            if (($this->employmentTypeChangeForm['firstTimePostingInNavttc'] ?? null) === 'no') {
                $rules['employmentTypeChangeForm.deputationTermNumber'] = ['required', 'string', 'max:50'];
                $rules['employmentTypeChangeForm.deputationFileNo'] = ['nullable', 'string', 'max:100'];
            }
        }

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.resourcePersonTermDays'] = ['required', 'integer', 'min:1', 'max:365'];
            unset($rules['employmentTypeChangeForm.designationId']);
            $rules['employmentTypeChangeForm.designationId'] = ['nullable', 'integer', 'exists:hrms_designations,id'];
        }

        $this->validate($rules);

        $payload = HrmsEmployeeEmploymentTypeChange::scrubUnusedFields([
            'employeeTypeId' => filled($this->employmentTypeChangeForm['employeeTypeId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['employeeTypeId']
                : null,
            'contractScheme' => null,
            'projectId' => filled($this->employmentTypeChangeForm['projectId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['projectId']
                : null,
            'designationId' => filled($this->employmentTypeChangeForm['designationId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['designationId']
                : null,
            'payScaleGrade' => filled($this->employmentTypeChangeForm['payScaleGrade'] ?? null)
                ? trim((string) $this->employmentTypeChangeForm['payScaleGrade'])
                : null,
            'joiningDate' => $this->employmentTypeChangeForm['joiningDate'] ?? null,
            'governmentServiceEntryDate' => $this->employmentTypeChangeForm['governmentServiceEntryDate'] ?? null,
            'quotaId' => filled($this->employmentTypeChangeForm['quotaId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['quotaId']
                : null,
            'dateOfRetirement' => $this->parsePostingDateInput($this->employmentTypeChangeForm['dateOfRetirement'] ?? null),
            'previousDepartmentName' => trim((string) ($this->employmentTypeChangeForm['previousDepartmentName'] ?? '')) ?: null,
            'previousDesignationWithBps' => trim((string) ($this->employmentTypeChangeForm['previousDesignationWithBps'] ?? '')) ?: null,
            'initialDeputationPeriodYears' => filled($this->employmentTypeChangeForm['initialDeputationPeriodYears'] ?? null)
                ? (int) $this->employmentTypeChangeForm['initialDeputationPeriodYears']
                : null,
            'deputationCompletionDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['deputationCompletionDate'] ?? null),
            'firstTimePostingInNavttc' => $this->employmentTypeChangeForm['firstTimePostingInNavttc'] ?: null,
            'deputationTermNumber' => trim((string) ($this->employmentTypeChangeForm['deputationTermNumber'] ?? '')) ?: null,
            'deputationFileNo' => trim((string) ($this->employmentTypeChangeForm['deputationFileNo'] ?? '')) ?: null,
            'initialContractPeriodMonths' => filled($this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? null)
                ? (int) $this->employmentTypeChangeForm['initialContractPeriodMonths']
                : null,
            'contractInitialExpiryDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['contractInitialExpiryDate'] ?? null),
            'resourcePersonTermDays' => filled($this->employmentTypeChangeForm['resourcePersonTermDays'] ?? null)
                ? (int) $this->employmentTypeChangeForm['resourcePersonTermDays']
                : null,
            'resourcePersonExpiryDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['resourcePersonExpiryDate'] ?? null),
            'duration' => trim((string) ($this->employmentTypeChangeForm['duration'] ?? '')) ?: null,
        ]);

        $payload = HrmsEmployeeEmploymentTypeChange::syncDerivedFields(
            $payload,
            $this->employmentTypeChangeForm['dateOfBirth'] ?? $employee->dateOfBirth?->toDateString(),
        );

        $employee->fill(HrmsEmployeeEmploymentTypeChange::stripTermFormFields($payload));
        $employee->save();

        HrmsEmployeeAppointmentPeriodWriter::recordInitialTerm($employee, [
            'source' => 'employment_type_change',
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Employment type updated successfully.'));
    }

    protected function syncEmploymentTypeChangeDerivedFields(bool $recomputeDeputationCompletion = true): void
    {
        $ymdForm = [
            'employeeTypeId' => $this->employmentTypeChangeForm['employeeTypeId'] ?? null,
            'joiningDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['joiningDate'] ?? null),
            'initialContractPeriodMonths' => $this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? null,
            'initialDeputationPeriodYears' => $this->employmentTypeChangeForm['initialDeputationPeriodYears'] ?? null,
            'resourcePersonTermDays' => $this->employmentTypeChangeForm['resourcePersonTermDays'] ?? null,
            'contractScheme' => null,
            'contractInitialExpiryDate' => null,
            'deputationCompletionDate' => $recomputeDeputationCompletion
                ? null
                : $this->parsePostingDateInput($this->employmentTypeChangeForm['deputationCompletionDate'] ?? null),
            'resourcePersonExpiryDate' => null,
            'dateOfRetirement' => null,
            'duration' => null,
        ];

        $synced = HrmsEmployeeEmploymentTypeChange::syncDerivedFields(
            $ymdForm,
            $this->employmentTypeChangeForm['dateOfBirth'] ?? null,
        );

        $this->employmentTypeChangeForm['contractInitialExpiryDate'] = $this->formatPostingDateForForm(
            $synced['contractInitialExpiryDate'] ?? null
        );
        $this->employmentTypeChangeForm['deputationCompletionDate'] = $this->formatPostingDateForForm(
            $synced['deputationCompletionDate'] ?? null
        );
        $this->employmentTypeChangeForm['resourcePersonExpiryDate'] = $this->formatPostingDateForForm(
            $synced['resourcePersonExpiryDate'] ?? null
        );
        $this->employmentTypeChangeForm['dateOfRetirement'] = $this->formatPostingDateForForm(
            $synced['dateOfRetirement'] ?? null
        );
        $this->employmentTypeChangeForm['duration'] = (string) ($synced['duration'] ?? '');
        if (filled($synced['resourcePersonTermDays'] ?? null)) {
            $this->employmentTypeChangeForm['resourcePersonTermDays'] = (string) $synced['resourcePersonTermDays'];
        }
    }

    protected function initializeDocumentsForm(): void
    {
        $this->documentsForm = [];
        if ($this->shouldPrefillActionFormsFromExistingRecords()) {
            $this->reloadExistingDocuments();
        } else {
            $this->existingDocuments = [];
        }

        if (method_exists($this, 'clearPendingDocumentUploads')) {
            $this->clearPendingDocumentUploads();
        }

        $this->activeEmployeeActionModal = 'documents';
    }

    protected function reloadExistingDocuments(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['documents' => fn ($query) => $query->orderByDesc('createdAt')])
            ->find($this->actionEmployeeId);

        $this->existingDocuments = $employee
            ? $employee->documents
                ->map(fn (HrmsEmployeeDocument $document): array => [
                    'id' => (int) $document->getKey(),
                    'documentType' => (string) ($document->documentType ?? ''),
                    'fileName' => (string) ($document->fileName ?? ''),
                    'filePath' => (string) ($document->filePath ?? ''),
                    'uploadedAt' => $document->createdAt?->format('d-m-Y') ?? '',
                ])
                ->values()
                ->all()
            : [];
    }

    public function saveDocumentsAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to update documents.'));

            return;
        }

        if (method_exists($this, 'validatePendingDocuments')) {
            $this->validatePendingDocuments();
        }

        $stored = 0;
        if (method_exists($this, 'buildPendingDocumentsFromUploads')) {
            $pending = $this->buildPendingDocumentsFromUploads();
            if ($pending === []) {
                $this->setEmployeeActionAlert('error', __('Wait for the file upload to finish, then save again.'));

                return;
            }

            $stored = HrmsEmployeeDocumentStorage::storePendingForEmployee($employee, $pending);
            $this->clearPendingDocumentUploads();
        }

        if ($stored < 1) {
            $this->setEmployeeActionAlert('error', __('Document upload failed. Please choose the file again and save.'));

            return;
        }

        $this->reloadExistingDocuments();
        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Documents uploaded successfully.'));
    }

    protected function initializeEducationForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['educations.qualification'])
            ->find($this->actionEmployeeId);

        $prefill = $this->shouldPrefillActionFormsFromExistingRecords();
        $latest = $prefill
            ? $employee?->educations?->sortByDesc('id')->first()
            : null;

        $this->educationFormEpoch++;
        $this->editingEducationId = $latest ? (int) $latest->id : null;

        $this->educationForm = [
            'qualificationId' => (string) (
                $latest?->qualificationId
                ?: ($prefill ? $employee?->qualificationId : null)
                ?: ''
            ),
            'degreeName' => (string) (
                $latest?->degreeName
                ?: ($prefill ? $employee?->degreeName : null)
                ?: ''
            ),
            'specialization' => (string) (
                $latest?->specialization
                ?: ($prefill ? $employee?->specialization : null)
                ?: ''
            ),
            'technicalQualification' => (string) (
                $latest?->technicalQualification
                ?: ($prefill ? $employee?->technicalQualification : null)
                ?: ''
            ),
        ];

        $selectedQualificationId = filled($this->educationForm['qualificationId'] ?? null)
            ? (int) $this->educationForm['qualificationId']
            : null;

        // Always from hrms_qualifications (not hrms_employee_educations).
        $this->qualificationOptions = HrmsQualification::optionsForSelect($selectedQualificationId);

        $this->existingEducations = ($employee?->educations ?? collect())
            ->sortByDesc('id')
            ->values()
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'qualification' => (string) ($row->qualification?->name ?: '—'),
                'degreeName' => (string) ($row->degreeName ?: '—'),
                'specialization' => (string) ($row->specialization ?: '—'),
                'technicalQualification' => (string) ($row->technicalQualification ?: '—'),
            ])
            ->all();

        $this->activeEmployeeActionModal = 'education';
    }

    /**
     * Live options for Highest Qualification — always reads `hrms_qualifications`.
     *
     * @return array<string, string>
     */
    public function qualificationOptionsForSelect(): array
    {
        $selectedId = filled($this->educationForm['qualificationId'] ?? null)
            ? (int) $this->educationForm['qualificationId']
            : null;

        // Do not mutate $this->qualificationOptions during render — that remorphs siblings.
        return HrmsQualification::optionsForSelect($selectedId);
    }

    public function saveEducationAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record education details.'));

            return;
        }

        foreach (['qualificationId', 'degreeName', 'specialization', 'technicalQualification'] as $field) {
            if (($this->educationForm[$field] ?? null) === '') {
                $this->educationForm[$field] = null;
            }
        }

        $validated = $this->validate([
            'educationForm.qualificationId' => ['nullable', 'integer', 'exists:hrms_qualifications,id'],
            'educationForm.degreeName' => ['nullable', 'string', 'max:255'],
            'educationForm.specialization' => ['nullable', 'string', 'max:255'],
            'educationForm.technicalQualification' => ['nullable', 'string', 'max:500'],
        ]);

        $form = $validated['educationForm'];

        if (
            blank($form['qualificationId'] ?? null)
            && blank($form['degreeName'] ?? null)
            && blank($form['specialization'] ?? null)
            && blank($form['technicalQualification'] ?? null)
        ) {
            $this->addError('educationForm.qualificationId', __('Enter at least one education field.'));

            return;
        }

        $record = null;
        if ($this->editingEducationId) {
            $record = HrmsEmployeeEducation::query()
                ->whereKey($this->editingEducationId)
                ->where('employeeId', (int) $employee->getKey())
                ->first();
        }
        $wasUpdate = $record !== null;

        $attributes = [
            'qualificationId' => filled($form['qualificationId'] ?? null) ? (int) $form['qualificationId'] : null,
            'degreeName' => $form['degreeName'] ?: null,
            'specialization' => $form['specialization'] ?: null,
            'technicalQualification' => $form['technicalQualification'] ?: null,
        ];

        if ($record) {
            $record->update($attributes);
        } else {
            HrmsEmployeeEducation::query()->create(array_merge(
                ['employeeId' => (int) $employee->getKey()],
                $attributes,
            ));
        }

        // Keep employee snapshot columns in sync for reports/filters that still read them.
        $employee->qualificationId = filled($form['qualificationId'] ?? null) ? (int) $form['qualificationId'] : $employee->qualificationId;
        $employee->degreeName = $form['degreeName'] ?: $employee->degreeName;
        $employee->specialization = $form['specialization'] ?: $employee->specialization;
        $employee->technicalQualification = $form['technicalQualification'] ?: $employee->technicalQualification;
        $employee->save();

        if ($this->employeeModulesInline) {
            $this->initializeEducationForm();
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->setEmployeeActionAlert(
            'success',
            $wasUpdate
                ? __('Education updated for :name.', ['name' => $employee->full_name])
                : __('Education recorded for :name.', ['name' => $employee->full_name])
        );
    }

    public function deleteEmployeeDocument(int $documentId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete documents.'));

            return;
        }

        $document = HrmsEmployeeDocument::query()
            ->whereKey($documentId)
            ->where('employeeId', (int) $employee->getKey())
            ->first();

        if (! $document) {
            return;
        }

        $filePath = (string) ($document->filePath ?? '');
        if ($filePath !== '' && Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
        }

        $document->delete();

        $this->initializeDocumentsForm();
        $this->setEmployeeActionAlert('success', __('Document removed.'));
    }

    protected function initializeServiceRecordsForm(): void
    {
        $employee = HrmsEmployee::query()->with('serviceRecords')->find($this->actionEmployeeId);
        if ($this->shouldPrefillActionFormsFromExistingRecords() && $employee && method_exists($this, 'hydrateServiceRecordsFromEmployee')) {
            $this->hydrateServiceRecordsFromEmployee($employee);
        } else {
            $this->serviceRecordRows = [];
            if (method_exists($this, 'addServiceRecord')) {
                $this->addServiceRecord();
            }
        }

        $this->activeEmployeeActionModal = 'service_records';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveServiceRecordsAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to update service records.'));

            return;
        }

        if (method_exists($this, 'validateServiceRecords')) {
            $this->validateServiceRecords();
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        // Email only newly added rows (not previously saved service history).
        $emailRows = $this->serviceRecordsEmailDetailRows(onlyNew: true);

        if (method_exists($this, 'syncServiceRecordsForEmployee')) {
            $this->syncServiceRecordsForEmployee($employee);
        }

        $this->closeEmployeeActionModal();
        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::SERVICE_RECORDS, $emailRows);
        $this->setEmployeeActionAlert('success', __('Service records updated for :name.', ['name' => $employee->full_name]));
    }

    protected function initializeFamilyMembersForm(): void
    {
        $employee = HrmsEmployee::query()->with('familyMembers')->find($this->actionEmployeeId);
        if ($employee && method_exists($this, 'hydrateFamilyMembersFromEmployee')) {
            $this->hydrateFamilyMembersFromEmployee($employee);
        } elseif (property_exists($this, 'familyMemberRows')) {
            $this->familyMemberRows = [];
        }

        $this->activeEmployeeActionModal = 'family_tree';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveFamilyMembersAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to update family members.'));

            return;
        }

        if (method_exists($this, 'validateFamilyMembers')) {
            $this->resetErrorBag();
            $this->validateFamilyMembers();
            if ($this->getErrorBag()->isNotEmpty()) {
                return;
            }
        }

        if (method_exists($this, 'syncFamilyMembersForEmployee')) {
            $this->syncFamilyMembersForEmployee($employee);
        }

        if ($this->employeeModulesInline && method_exists($this, 'hydrateFamilyMembersFromEmployee')) {
            $employee->unsetRelation('familyMembers');
            $this->hydrateFamilyMembersFromEmployee($employee->load('familyMembers'));
            $this->activeEmployeeActionModal = null;
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->setEmployeeActionAlert('success', __('Family members updated for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    protected function serviceRecordsEmailDetailRows(bool $onlyNew = false): array
    {
        $rows = [];
        $index = 0;

        foreach ($this->serviceRecordRows as $row) {
            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($onlyNew && $dbId !== '') {
                continue;
            }

            $sanctioned = trim((string) ($row['sanctionedDesignation'] ?? ''));
            $working = trim((string) ($row['workingAsDesignation'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));
            $isCurrent = ! empty($row['isCurrent']);

            if ($sanctioned === '' && $working === '' && $from === '' && $to === '') {
                continue;
            }

            $index++;
            $prefix = $index === 1 && $onlyNew
                ? ''
                : 'Record '.$index.' — ';

            $rows[] = [
                'label' => $prefix.'Designation',
                'value' => $sanctioned !== '' ? $sanctioned : '—',
            ];
            $rows[] = [
                'label' => $prefix.'Working as',
                'value' => $working !== '' ? $working : '—',
            ];
            $rows[] = [
                'label' => $prefix.'From',
                'value' => $from !== '' ? $this->formatServiceRecordDateForEmail($from) : '—',
            ];
            $rows[] = [
                'label' => $prefix.'To',
                'value' => $to !== '' ? $this->formatServiceRecordDateForEmail($to) : 'Present',
            ];
            $rows[] = [
                'label' => $prefix.'Current posting',
                'value' => $isCurrent ? 'Yes' : 'No',
            ];
        }

        if ($rows === []) {
            return [['label' => 'Service records', 'value' => $onlyNew
                ? 'No new service record added'
                : 'All service records cleared']];
        }

        if (! $onlyNew) {
            array_unshift($rows, ['label' => 'Total records', 'value' => (string) $index]);
        }

        return $rows;
    }

    protected function formatServiceRecordDateForEmail(string $date): string
    {
        $date = trim($date);
        if ($date === '') {
            return '—';
        }

        try {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
                return Carbon::createFromFormat('d-m-Y', $date)->format('d-m-Y');
            }

            return Carbon::parse($date)->format('d-m-Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    protected function initializeDeathCaseForm(): void
    {
        $employee = HrmsEmployee::query()->with('deathCases')->find($this->actionEmployeeId);
        $existing = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->deathCases->sortByDesc('id')->first()
            : null;

        $this->deathCaseFormEpoch++;
        $this->editingDeathCaseId = $existing ? (int) $existing->id : null;
        $this->deathCaseExistingDocumentPath = $existing?->documentPath;

        $this->deathCaseForm = [
            'dateOfDeath' => $existing?->dateOfDeath?->format('d-m-Y') ?: now()->format('d-m-Y'),
            'placeOfDeath' => (string) ($existing?->placeOfDeath ?: ''),
            'causeOfDeath' => (string) ($existing?->causeOfDeath ?: HrmsDeathCaseOptions::CAUSE_NATURAL),
            'deathCertificateNo' => (string) ($existing?->deathCertificateNo ?: ''),
            'intimationDate' => $existing?->intimationDate?->format('d-m-Y')
                ?: ($existing ? '' : now()->format('d-m-Y')),
            'nextOfKinName' => (string) ($existing?->nextOfKinName ?: ''),
            'nextOfKinRelation' => (string) ($existing?->nextOfKinRelation ?: ''),
            'nextOfKinContact' => (string) ($existing?->nextOfKinContact ?: ''),
            'remarks' => (string) ($existing?->remarks ?: ''),
            'markDeceased' => $existing
                ? (! $employee->isCurrentlyActive())
                : true,
        ];
        $this->deathCaseDocumentFile = null;
        $this->existingDeathCases = [];

        $this->activeEmployeeActionModal = 'death_case';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveDeathCaseAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record death case details.'));

            return;
        }

        foreach ([
            'placeOfDeath',
            'deathCertificateNo',
            'nextOfKinName',
            'nextOfKinRelation',
            'nextOfKinContact',
            'remarks',
        ] as $field) {
            if (($this->deathCaseForm[$field] ?? null) === '') {
                $this->deathCaseForm[$field] = null;
            }
        }

        $this->deathCaseForm['dateOfDeath'] = $this->parsePostingDateInput($this->deathCaseForm['dateOfDeath'] ?? null);
        $this->deathCaseForm['intimationDate'] = $this->parsePostingDateInput($this->deathCaseForm['intimationDate'] ?? null);

        $validated = $this->validate([
            'deathCaseForm.dateOfDeath' => ['required', 'date'],
            'deathCaseForm.placeOfDeath' => ['nullable', 'string', 'max:255'],
            'deathCaseForm.causeOfDeath' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsDeathCaseOptions::causeOptions()))],
            'deathCaseForm.deathCertificateNo' => ['nullable', 'string', 'max:100'],
            'deathCaseForm.intimationDate' => ['nullable', 'date'],
            'deathCaseForm.nextOfKinName' => ['nullable', 'string', 'max:255'],
            'deathCaseForm.nextOfKinRelation' => ['nullable', 'string', 'in:'.implode(',', array_keys(HrmsDeathCaseOptions::nextOfKinRelationOptions()))],
            'deathCaseForm.nextOfKinContact' => ['nullable', 'string', 'max:50'],
            'deathCaseForm.remarks' => ['nullable', 'string', 'max:2000'],
            'deathCaseForm.markDeceased' => ['nullable', 'boolean'],
            'deathCaseDocumentFile' => ['nullable'],
        ]);

        $form = $validated['deathCaseForm'];
        $case = null;
        if ($this->editingDeathCaseId) {
            $case = HrmsEmployeeDeathCase::query()
                ->whereKey($this->editingDeathCaseId)
                ->where('employeeId', (int) $employee->getKey())
                ->first();
        }
        $wasUpdate = $case !== null;

        $documentPath = HrmsEmployeeRecordStorage::storeDeathCaseDocument(
            (int) $employee->getKey(),
            $this->deathCaseDocumentFile,
            $case?->documentPath
        );

        DB::transaction(function () use ($employee, $form, $documentPath, $case): void {
            $attributes = [
                'dateOfDeath' => $form['dateOfDeath'],
                'placeOfDeath' => $form['placeOfDeath'] ?: null,
                'causeOfDeath' => $form['causeOfDeath'],
                'deathCertificateNo' => $form['deathCertificateNo'] ?: null,
                'intimationDate' => $form['intimationDate'] ?: null,
                'nextOfKinName' => $form['nextOfKinName'] ?: null,
                'nextOfKinRelation' => $form['nextOfKinRelation'] ?: null,
                'nextOfKinContact' => $form['nextOfKinContact'] ?: null,
                'remarks' => $form['remarks'] ?: null,
                'documentPath' => $documentPath,
            ];

            if ($case) {
                $case->update($attributes);
            } else {
                HrmsEmployeeDeathCase::query()->create(array_merge(
                    ['employeeId' => (int) $employee->getKey(), 'caseReference' => null],
                    $attributes,
                ));
            }

            // status enum is active|inactive|suspended|resigned — not "deceased".
            if (filter_var($form['markDeceased'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $employee->markInactive(__('Deceased'), $form['dateOfDeath'] ?? null);
            }
        });

        if ($this->employeeModulesInline) {
            $this->initializeDeathCaseForm();
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->setEmployeeActionAlert(
            'success',
            $wasUpdate
                ? __('Death case updated for :name.', ['name' => $employee->full_name])
                : __('Death case recorded for :name.', ['name' => $employee->full_name])
        );
    }

    public function deleteDeathCaseAction(int $caseId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete death case records.'));

            return;
        }

        $case = HrmsEmployeeDeathCase::query()
            ->whereKey($caseId)
            ->where('employeeId', (int) $employee->getKey())
            ->first();

        if (! $case) {
            return;
        }

        HrmsEmployeeRecordStorage::deleteIfExists($case->documentPath);
        $case->delete();

        $this->initializeDeathCaseForm();
        $this->setEmployeeActionAlert('success', __('Death case record removed.'));
    }

    /**
     * @return array{employeeName: string, designation: string, payScale: string, employmentType: string, remainingPeriod: string}
     */
    protected function employeeActionSnapshot(?HrmsEmployee $employee): array
    {
        if (! $employee) {
            return [
                'employeeName' => '',
                'designation' => '',
                'payScale' => '',
                'employmentType' => '',
                'remainingPeriod' => '',
            ];
        }

        $terms = HrmsEmployeeTypeTerms::resolveForEmployee($employee);
        $employmentType = $employee->employeeType?->name ?: '';
        $code = (string) ($employee->employeeType?->code ?? '');
        if (in_array($code, ['regular', 'deputation'], true)) {
            $employmentType = $code === 'deputation' ? __('Deputationist') : __('Regular');
        }

        return [
            'employeeName' => (string) $employee->full_name,
            'designation' => (string) ($employee->designation?->name ?: ''),
            'payScale' => (string) ($employee->resolvedPayScaleGrade()
                ?: $employee->designation?->payScaleLabel()
                ?: ''),
            'employmentType' => $employmentType,
            'remainingPeriod' => (string) ($terms['duration'] ?? ''),
        ];
    }

    protected function normalizeHouseRequisitionDates(): void
    {
        foreach ([
            'paidFromDate', 'paidToDate', 'startDateOfLeaseAgreement', 'endDateOfLeaseAgreement', 'hiringPaidFromDate', 'hiringPaidToDate',
        ] as $field) {
            if (($this->houseRequisitionForm[$field] ?? null) === '') {
                $this->houseRequisitionForm[$field] = null;
            } else {
                $this->houseRequisitionForm[$field] = $this->parsePostingDateInput($this->houseRequisitionForm[$field] ?? null);
            }
        }

        foreach ([
            'accommodationAllottedBy', 'allottedAccommodationAddress', 'standardRentRatePerMonth', 'standardRentPaidPeriod',
            'hiringType', 'nameOfOwner', 'hiredHouseAddress', 'periodOfLeaseAgreementYears', 'hiringRate', 'amountPaidForThePeriod',
            'remainingPeriodOfDeputationService',
        ] as $field) {
            if (($this->houseRequisitionForm[$field] ?? null) === '') {
                $this->houseRequisitionForm[$field] = null;
            }
        }
    }

    protected function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    protected function initializeTransferForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['currentPosting', 'designation', 'postings'])
            ->find($this->actionEmployeeId);

        $this->transferFormEpoch++;
        // Always seed From from the employee's current posting / org placement.
        // Do not overwrite From (or To) from a previous transfer — save always creates a new row.
        $this->transferForm = $employee
            ? HrmsEmployeeTransferPlacement::formStateFromEmployee($employee)
            : HrmsEmployeeTransferPlacement::emptyFormState();

        $this->transferForm['orderDate'] = $this->formatPostingDateForForm(
            $this->transferForm['orderDate'] ?? null
        ) ?: $this->formatPostingDateForForm(now());
        $this->transferForm['effectiveDate'] = $this->formatPostingDateForForm(
            $this->transferForm['effectiveDate'] ?? null
        );

        $this->activeEmployeeActionModal = 'transfer';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    protected function initializeDeputationForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'designation',
                'deputations.deputationAgainstDesignation',
                'orgHead',
                'orgRegionalOffice',
                'orgSubOffice',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
                'postings' => fn ($q) => $q->orderByDesc('id')->limit(1),
            ])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)) {
            $this->setEmployeeActionAlert('error', __('Deputation actions are only available for Regular employees.'));

            return;
        }

        $this->deputationFormEpoch++;

        $latest = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee->deputations->sortByDesc('id')->first()
            : null;

        $designationId = $latest?->deputationAgainstDesignationId
            ?: ($employee->designationId ? (string) $employee->designationId : '');
        $designationId = (string) ($designationId ?: '');

        $currentPayScale = HrmsPayScaleGrades::normalize(
            (string) ($employee->payScaleGrade ?: $employee->designation?->payScaleLabel() ?: '')
        ) ?? '';

        $payScaleInNavttc = HrmsPayScaleGrades::normalize(
            (string) ($latest?->payScaleInNavttc ?: $currentPayScale)
        ) ?? '';

        // Parent Office / Designation in parent office = external parent department fields.
        // Never prefill from NAVTTC organogram path or current NAVTTC designation.
        $designationName = trim((string) ($employee->designation?->name ?? ''));
        $currentDesignationLabel = $designationName !== ''
            ? ($currentPayScale !== '' ? $designationName.' ('.$currentPayScale.')' : $designationName)
            : '';

        $latestPostingScope = $employee->postings->first()?->officeScope;
        $latestPostingPlace = filled($latestPostingScope)
            ? trim((string) HrmsOfficeScope::label((string) $latestPostingScope))
            : '';
        if ($latestPostingPlace === '—') {
            $latestPostingPlace = '';
        }
        $officePath = HrmsEmployeeReportFilterCatalog::officePathLabel($employee);

        $formData = is_array($this->data ?? null) ? $this->data : [];

        $fromDataOffice = trim((string) ($formData['previousDepartmentName'] ?? ''));
        $fromDataDesignation = trim((string) ($formData['previousDesignationWithBps'] ?? ''));
        $fromDataPayScale = trim((string) ($formData['parentOfficePayScale'] ?? ''));
        $fromDataCtp = trim((string) ($formData['occupationalGroupCtp'] ?? ''));

        $fromEmployeeOffice = trim((string) ($employee->previousDepartmentName ?? ''));
        $fromEmployeeDesignation = trim((string) ($employee->previousDesignationWithBps ?? ''));

        $fromLatestOffice = filled($latest?->parentOffice) ? trim((string) $latest->parentOffice) : '';
        if ($fromLatestOffice !== '' && (
            $fromLatestOffice === $officePath
            || ($latestPostingPlace !== '' && $fromLatestOffice === $latestPostingPlace)
        )) {
            // Previously mis-saved as current NAVTTC placement — ignore for Parent Office.
            $fromLatestOffice = '';
        }

        $fromLatestDesignation = filled($latest?->parentOfficeDesignation)
            ? trim((string) $latest->parentOfficeDesignation)
            : '';
        if ($fromLatestDesignation !== '' && $currentDesignationLabel !== ''
            && $fromLatestDesignation === $currentDesignationLabel
        ) {
            // Previously mis-saved as current NAVTTC designation — ignore.
            $fromLatestDesignation = '';
        }

        $firstFilled = static function (string ...$candidates): string {
            foreach ($candidates as $candidate) {
                if ($candidate !== '') {
                    return $candidate;
                }
            }

            return '';
        };

        // Prefer: live Edit form data → employee employment fields → latest deputation.
        $parentOffice = $firstFilled($fromDataOffice, $fromEmployeeOffice, $fromLatestOffice);
        $parentOfficeDesignation = $firstFilled($fromDataDesignation, $fromEmployeeDesignation, $fromLatestDesignation);
        $parentOfficePayScale = $firstFilled(
            $fromDataPayScale,
            filled($latest?->parentOfficePayScale) ? trim((string) $latest->parentOfficePayScale) : '',
        );
        $occupationalGroupCtp = $firstFilled(
            $fromDataCtp,
            filled($latest?->occupationalGroupCtp) ? trim((string) $latest->occupationalGroupCtp) : '',
        );

        $govtEntryDate = $latest?->dateOfEntryIntoGovtService
            ?? $employee->governmentServiceEntryDate
            ?? $employee->joiningDate;

        $this->deputationForm = [
            'parentOffice' => $parentOffice,
            'borrowingDepartment' => (string) ($latest?->borrowingDepartment ?: ''),
            'parentOfficeDesignation' => $parentOfficeDesignation,
            'parentOfficePayScale' => $parentOfficePayScale,
            'occupationalGroupCtp' => $occupationalGroupCtp,
            'dateOfEntryIntoGovtService' => $this->formatPostingDateForForm($govtEntryDate),
            'dateOfSuperannuation' => $this->formatPostingDateForForm(
                HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth)
                    ?? $latest?->dateOfSuperannuation
                    ?? $employee->dateOfRetirement
            ),
            'initialDeputationPeriodYears' => (string) (
                $latest?->initialDeputationPeriodYears
                ?: $employee->initialDeputationPeriodYears
                ?: '3'
            ),
            'dateOfJoiningInNavttc' => $this->formatPostingDateForForm(
                $latest?->dateOfJoiningInNavttc ?? $employee->joiningDate
            ),
            'dateOfCompletionOfDeputation' => $this->formatPostingDateForForm(
                $latest?->dateOfCompletionOfDeputation ?? $employee->deputationCompletionDate
            ),
            'deputationAgainstDesignationId' => $designationId,
            'payScaleInNavttc' => $payScaleInNavttc,
            'firstTimePostingInNavttc' => (string) (
                $latest?->firstTimePostingInNavttc
                ?: $employee->firstTimePostingInNavttc
                ?: 'yes'
            ),
            'deputationTermNumber' => (string) (
                $latest?->deputationTermNumber
                ?: $employee->deputationTermNumber
                ?: ''
            ),
            'deputationFileNo' => (string) (
                $latest?->deputationFileNo
                ?: $employee->deputationFileNo
                ?: ''
            ),
            'extensionFurtherPeriodYears' => filled($latest?->extensionFurtherPeriodYears)
                ? (string) $latest->extensionFurtherPeriodYears
                : (filled($employee->deputationExtensionYears)
                    ? (string) $employee->deputationExtensionYears
                    : ''),
            'extendedWithEffectFrom' => $this->formatPostingDateForForm(
                $latest?->extendedWithEffectFrom
                    ?? $employee->deputationExtendedFrom
                    ?? null
            ),
            'dateOfExpiryOfDeputation' => $this->formatPostingDateForForm(
                $latest?->dateOfExpiryOfDeputation
                    ?? $employee->deputationExpiryDate
                    ?? null
            ),
        ];

        if (! filled($this->deputationForm['dateOfCompletionOfDeputation'] ?? null)) {
            $this->syncDeputationFormCompletionDate();
        }

        $this->activeEmployeeActionModal = 'deputation';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDeputationFormInitialDeputationPeriodYears(): void
    {
        $this->syncDeputationFormCompletionDate();
    }

    public function updatedDeputationFormDateOfJoiningInNavttc(): void
    {
        $this->deputationForm['dateOfJoiningInNavttc'] = $this->parsePostingDateInput(
            $this->deputationForm['dateOfJoiningInNavttc'] ?? null
        ) ?? '';
        $this->syncDeputationFormCompletionDate();
        $this->deputationForm['dateOfJoiningInNavttc'] = $this->formatPostingDateForForm(
            $this->deputationForm['dateOfJoiningInNavttc'] ?: null
        );
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDeputationFormDateOfCompletionOfDeputation(): void
    {
        $this->deputationForm['dateOfCompletionOfDeputation'] = $this->parsePostingDateInput(
            $this->deputationForm['dateOfCompletionOfDeputation'] ?? null
        ) ?? '';
        $this->deputationForm['dateOfCompletionOfDeputation'] = $this->formatPostingDateForForm(
            $this->deputationForm['dateOfCompletionOfDeputation'] ?: null
        );
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDeputationFormExtendedWithEffectFrom(): void
    {
        $this->deputationForm['extendedWithEffectFrom'] = $this->parsePostingDateInput(
            $this->deputationForm['extendedWithEffectFrom'] ?? null
        ) ?? '';
        $this->syncDeputationFormExpiryDate();
        $this->deputationForm['extendedWithEffectFrom'] = $this->formatPostingDateForForm(
            $this->deputationForm['extendedWithEffectFrom'] ?: null
        );
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDeputationFormExtensionFurtherPeriodYears(): void
    {
        $this->syncDeputationFormExpiryDate();
    }

    public function updatedDeputationFormDateOfExpiryOfDeputation(): void
    {
        $this->deputationForm['dateOfExpiryOfDeputation'] = $this->parsePostingDateInput(
            $this->deputationForm['dateOfExpiryOfDeputation'] ?? null
        ) ?? '';
        $this->deputationForm['dateOfExpiryOfDeputation'] = $this->formatPostingDateForForm(
            $this->deputationForm['dateOfExpiryOfDeputation'] ?: null
        );
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedDeputationFormFirstTimePostingInNavttc(): void
    {
        if (($this->deputationForm['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $this->deputationForm['deputationTermNumber'] = '';
            $this->deputationForm['deputationFileNo'] = '';
        }
    }

    public function updatedDeputationFormDeputationAgainstDesignationId(): void
    {
        $designationId = (int) ($this->deputationForm['deputationAgainstDesignationId'] ?? 0);
        if ($designationId < 1) {
            $this->deputationForm['payScaleInNavttc'] = '';

            return;
        }

        $designation = HrmsDesignation::query()
            ->with('payScale:id,name')
            ->whereKey($designationId)
            ->first(['id', 'payScaleId']);
        $grade = $designation?->payScaleLabel();
        $this->deputationForm['payScaleInNavttc'] = HrmsPayScaleGrades::normalize(
            filled($grade) ? (string) $grade : null
        ) ?? '';
    }

    protected function syncDeputationFormCompletionDate(): void
    {
        $joining = $this->parsePostingDateInput($this->deputationForm['dateOfJoiningInNavttc'] ?? null);
        $years = (int) ($this->deputationForm['initialDeputationPeriodYears'] ?? 0);
        if (! $joining || $years < 1) {
            return;
        }

        $this->deputationForm['dateOfCompletionOfDeputation'] = Carbon::parse($joining)
            ->addYears($years)
            ->format('d-m-Y');
    }

    protected function syncDeputationFormExpiryDate(): void
    {
        $from = $this->parsePostingDateInput($this->deputationForm['extendedWithEffectFrom'] ?? null);
        $years = (int) ($this->deputationForm['extensionFurtherPeriodYears'] ?? 0);
        if (! $from || $years < 1) {
            return;
        }

        $this->deputationForm['dateOfExpiryOfDeputation'] = Carbon::parse($from)
            ->addYears($years)
            ->format('d-m-Y');
    }

    /**
     * @return array<int|string, string>
     */
    public function deputationDesignationOptions(): array
    {
        $deputationTypeId = HrmsEmployeeType::query()->where('code', 'deputation')->value('id');

        $options = HrmsDesignation::selectOptionsForEmployeeType($deputationTypeId ?: null);

        $selectedId = $this->deputationForm['deputationAgainstDesignationId'] ?? null;
        if (filled($selectedId)
            && ! array_key_exists((string) $selectedId, $options)
            && ! array_key_exists((int) $selectedId, $options)
        ) {
            $selected = HrmsDesignation::query()->find((int) $selectedId);
            if ($selected) {
                $options[(string) $selected->id] = (string) $selected->name;
            }
        }

        return $options;
    }

    public function saveDeputationAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record deputation actions.'));

            return;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)) {
            $this->setEmployeeActionAlert('error', __('Deputation actions are only available for Regular employees.'));

            return;
        }

        foreach ([
            'dateOfEntryIntoGovtService',
            'dateOfSuperannuation',
            'dateOfJoiningInNavttc',
            'dateOfCompletionOfDeputation',
            'extendedWithEffectFrom',
            'dateOfExpiryOfDeputation',
        ] as $dateField) {
            $this->deputationForm[$dateField] = $this->parsePostingDateInput($this->deputationForm[$dateField] ?? null);
        }

        $this->deputationForm['dateOfSuperannuation'] = HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth);

        if (($this->deputationForm['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $this->deputationForm['deputationTermNumber'] = null;
            $this->deputationForm['deputationFileNo'] = null;
        }

        $rules = [
            'deputationForm.parentOffice' => ['required', 'string', 'max:255'],
            'deputationForm.borrowingDepartment' => ['required', 'string', 'max:255'],
            'deputationForm.parentOfficeDesignation' => ['required', 'string', 'max:255'],
            'deputationForm.parentOfficePayScale' => ['nullable', 'string', 'max:100'],
            'deputationForm.occupationalGroupCtp' => ['nullable', 'string', 'max:255'],
            'deputationForm.dateOfEntryIntoGovtService' => ['required', 'date'],
            'deputationForm.dateOfSuperannuation' => ['nullable', 'date'],
            'deputationForm.initialDeputationPeriodYears' => ['required', 'integer', 'min:1', 'max:10'],
            'deputationForm.dateOfJoiningInNavttc' => ['required', 'date'],
            'deputationForm.dateOfCompletionOfDeputation' => ['required', 'date', 'after_or_equal:deputationForm.dateOfJoiningInNavttc'],
            'deputationForm.deputationAgainstDesignationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'deputationForm.payScaleInNavttc' => ['nullable', 'string', 'max:100'],
            'deputationForm.firstTimePostingInNavttc' => ['required', 'in:yes,no'],
            'deputationForm.extensionFurtherPeriodYears' => ['nullable', 'integer', 'min:1', 'max:10'],
            'deputationForm.extendedWithEffectFrom' => ['nullable', 'date'],
            'deputationForm.dateOfExpiryOfDeputation' => ['nullable', 'date', 'after_or_equal:deputationForm.extendedWithEffectFrom'],
        ];

        if (($this->deputationForm['firstTimePostingInNavttc'] ?? null) === 'no') {
            $rules['deputationForm.deputationTermNumber'] = ['required', 'string', 'max:20'];
            $rules['deputationForm.deputationFileNo'] = ['required', 'string', 'max:100'];
        }

        $messages = [
            'deputationForm.dateOfCompletionOfDeputation.after_or_equal' => __('The Date of Completion of deputation period must be on or after the Date of deputation.'),
            'deputationForm.dateOfExpiryOfDeputation.after_or_equal' => __('The Date of Expiry of deputation period must be on or after Extended with effect from.'),
        ];

        $attributes = [
            'deputationForm.parentOffice' => __('Parent Office'),
            'deputationForm.borrowingDepartment' => __('Borrowing department'),
            'deputationForm.parentOfficeDesignation' => __('Designation in parent office'),
            'deputationForm.parentOfficePayScale' => __('Pay scale in parent office'),
            'deputationForm.occupationalGroupCtp' => __('Occupational Group & CTP (if any)'),
            'deputationForm.dateOfEntryIntoGovtService' => __('Date of Entry into Government Service'),
            'deputationForm.dateOfSuperannuation' => __('Date of Superannuation / Retirement'),
            'deputationForm.initialDeputationPeriodYears' => __('Initial deputation period (in years)'),
            'deputationForm.dateOfJoiningInNavttc' => __('Date of deputation'),
            'deputationForm.dateOfCompletionOfDeputation' => __('Date of Completion of deputation period'),
            'deputationForm.deputationAgainstDesignationId' => __('Deputation against the post of'),
            'deputationForm.payScaleInNavttc' => __('Pay Scale in NAVTTC'),
            'deputationForm.firstTimePostingInNavttc' => __('Whether it is first time posting in NAVTTC?'),
            'deputationForm.deputationTermNumber' => __('If No (Term: 2nd, 3rd..)'),
            'deputationForm.deputationFileNo' => __('File No.'),
            'deputationForm.extensionFurtherPeriodYears' => __('Extension for further period of'),
            'deputationForm.extendedWithEffectFrom' => __('Extended with effect from'),
            'deputationForm.dateOfExpiryOfDeputation' => __('Date of Expiry of deputation period'),
        ];

        $validated = $this->validate($rules, $messages, $attributes);
        $form = $validated['deputationForm'];

        $designationId = (int) ($form['deputationAgainstDesignationId'] ?? 0);
        $joiningDate = (string) ($form['dateOfJoiningInNavttc'] ?? '');
        $completionDate = (string) ($form['dateOfCompletionOfDeputation'] ?? '');
        $extendedFrom = filled($form['extendedWithEffectFrom'] ?? null)
            ? (string) $form['extendedWithEffectFrom']
            : null;
        $expiryDate = filled($form['dateOfExpiryOfDeputation'] ?? null)
            ? (string) $form['dateOfExpiryOfDeputation']
            : null;

        if ($this->deputationDuplicateExists(
            (int) $employee->getKey(),
            $designationId,
            $joiningDate,
            $completionDate,
            $extendedFrom,
            $expiryDate,
        )) {
            $this->addError(
                'deputationForm.dateOfCompletionOfDeputation',
                __('A deputation with the same designation and period already exists.')
            );

            return;
        }

        HrmsDeputation::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'parentOffice' => $form['parentOffice'],
            'borrowingDepartment' => trim((string) ($form['borrowingDepartment'] ?? $this->deputationForm['borrowingDepartment'] ?? '')) ?: null,
            'parentOfficeDesignation' => $form['parentOfficeDesignation'],
            'parentOfficePayScale' => $form['parentOfficePayScale'] ?: null,
            'occupationalGroupCtp' => $form['occupationalGroupCtp'] ?: null,
            'dateOfEntryIntoGovtService' => $form['dateOfEntryIntoGovtService'],
            'dateOfSuperannuation' => $form['dateOfSuperannuation'] ?: null,
            'initialDeputationPeriodYears' => (int) $form['initialDeputationPeriodYears'],
            'dateOfJoiningInNavttc' => $form['dateOfJoiningInNavttc'],
            'dateOfCompletionOfDeputation' => $form['dateOfCompletionOfDeputation'],
            'deputationAgainstDesignationId' => (int) $form['deputationAgainstDesignationId'],
            'payScaleInNavttc' => $form['payScaleInNavttc'] ?: null,
            'firstTimePostingInNavttc' => $form['firstTimePostingInNavttc'],
            'deputationTermNumber' => $form['deputationTermNumber'] ?? null,
            'deputationFileNo' => $form['deputationFileNo'] ?? null,
            'extensionFurtherPeriodYears' => filled($form['extensionFurtherPeriodYears'] ?? null)
                ? (int) $form['extensionFurtherPeriodYears']
                : null,
            'extendedWithEffectFrom' => $form['extendedWithEffectFrom'] ?: null,
            'dateOfExpiryOfDeputation' => $form['dateOfExpiryOfDeputation'] ?: null,
            'status' => filled($form['extensionFurtherPeriodYears'] ?? null) || filled($form['extendedWithEffectFrom'] ?? null)
                ? 'extended'
                : 'active',
        ]);

        if ($this->employeeModulesInline) {
            $this->initializeDeputationForm();
            $this->activeEmployeeActionModal = null;
            if (property_exists($this, 'readyModules') && is_array($this->readyModules)) {
                $this->readyModules['deputation'] = true;
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::DEPUTATION, [
            ['label' => 'Parent office', 'value' => (string) $form['parentOffice']],
            ['label' => 'Borrowing department', 'value' => (string) $form['borrowingDepartment']],
            ['label' => 'Designation in parent office', 'value' => (string) ($form['parentOfficeDesignation'] ?? '—')],
            ['label' => 'Initial deputation period', 'value' => ((int) ($form['initialDeputationPeriodYears'] ?? 0)).' year(s)'],
            ['label' => 'Date of deputation', 'value' => (string) $form['dateOfJoiningInNavttc']],
            ['label' => 'Completion date', 'value' => (string) $form['dateOfCompletionOfDeputation']],
            ['label' => 'Deputation against the post of', 'value' => (string) (
                HrmsDesignation::query()->whereKey((int) ($form['deputationAgainstDesignationId'] ?? 0))->value('name') ?: '—'
            )],
            ['label' => 'Pay scale in NAVTTC', 'value' => (string) (($form['payScaleInNavttc'] ?? null) ?: '—')],
            ['label' => 'Extension for further period of', 'value' => filled($form['extensionFurtherPeriodYears'] ?? null)
                ? ((int) $form['extensionFurtherPeriodYears']).' year(s)'
                : '—'],
            ['label' => 'Extended with effect from', 'value' => (string) (($form['extendedWithEffectFrom'] ?? null) ?: '—')],
        ]);
        $this->setEmployeeActionAlert('success', __('Deputation recorded for :name.', ['name' => $employee->full_name]));
    }

    protected function deputationDuplicateExists(
        int $employeeId,
        int $designationId,
        string $joiningDate,
        string $completionDate,
        ?string $extendedFrom,
        ?string $expiryDate,
    ): bool {
        if ($designationId <= 0 || $joiningDate === '' || $completionDate === '') {
            return false;
        }

        $normalizeDate = function (mixed $value): ?string {
            if (! filled($value)) {
                return null;
            }

            if ($value instanceof \Carbon\CarbonInterface) {
                return $value->toDateString();
            }

            try {
                return Carbon::parse((string) $value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        };

        $joiningDate = $normalizeDate($joiningDate);
        $completionDate = $normalizeDate($completionDate);
        $extendedFrom = $normalizeDate($extendedFrom);
        $expiryDate = $normalizeDate($expiryDate);

        if ($joiningDate === null || $completionDate === null) {
            return false;
        }

        return HrmsDeputation::query()
            ->where('employeeId', $employeeId)
            ->where('deputationAgainstDesignationId', $designationId)
            ->get()
            ->contains(function (HrmsDeputation $row) use (
                $joiningDate,
                $completionDate,
                $extendedFrom,
                $expiryDate,
                $normalizeDate,
            ): bool {
                $existingJoining = $normalizeDate($row->dateOfJoiningInNavttc);
                $existingCompletion = $normalizeDate($row->dateOfCompletionOfDeputation);
                $existingExtendedFrom = $normalizeDate($row->extendedWithEffectFrom);
                $existingExpiry = $normalizeDate($row->dateOfExpiryOfDeputation);

                return $existingJoining === $joiningDate
                    && $existingCompletion === $completionDate
                    && $existingExtendedFrom === $extendedFrom
                    && $existingExpiry === $expiryDate;
            });
    }

    protected function initializeTrainingForm(): void
    {
        $employee = HrmsEmployee::query()->with('trainings')->find($this->actionEmployeeId);

        $latest = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->trainings?->sortByDesc('id')->first()
            : null;

        $this->trainingForm = [
            'title' => (string) ($latest?->title ?: ''),
            'locationType' => (string) ($latest?->locationType ?: HrmsEmployeeTraining::LOCATION_LOCAL),
            'organizedBy' => (string) ($latest?->organizedBy ?: ''),
            'countryCity' => (string) ($latest?->countryCity ?: ''),
            'dateFrom' => $this->formatPostingDateForForm($latest?->dateFrom),
            'dateTo' => $this->formatPostingDateForForm($latest?->dateTo),
        ];

        $this->existingTrainings = ($this->shouldPrefillActionFormsFromExistingRecords() && $employee)
            ? $employee->trainings
                ->map(fn (HrmsEmployeeTraining $training): array => [
                    'id' => (int) $training->id,
                    'title' => (string) $training->title,
                    'locationType' => $training->locationTypeLabel(),
                    'organizedBy' => (string) ($training->organizedBy ?: '—'),
                    'countryCity' => (string) ($training->countryCity ?: '—'),
                    'dateFrom' => $training->dateFrom?->format('d-m-Y') ?: '—',
                    'dateTo' => $training->dateTo?->format('d-m-Y') ?: '—',
                ])
                ->values()
                ->all()
            : [];

        $this->activeEmployeeActionModal = 'education_training';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveTrainingAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record trainings.'));

            return;
        }

        foreach (['organizedBy', 'countryCity', 'dateFrom', 'dateTo'] as $field) {
            if (($this->trainingForm[$field] ?? null) === '') {
                $this->trainingForm[$field] = null;
            }
        }

        $this->trainingForm['dateFrom'] = $this->parsePostingDateInput($this->trainingForm['dateFrom'] ?? null);
        $this->trainingForm['dateTo'] = $this->parsePostingDateInput($this->trainingForm['dateTo'] ?? null);

        $validated = $this->validate(
            [
                'trainingForm.title' => ['required', 'string', 'max:255'],
                'trainingForm.locationType' => ['nullable', 'string', 'in:'.implode(',', array_keys(HrmsEmployeeTraining::locationTypeOptions()))],
                'trainingForm.organizedBy' => ['nullable', 'string', 'max:255'],
                'trainingForm.countryCity' => ['nullable', 'string', 'max:255'],
                'trainingForm.dateFrom' => ['nullable', 'date'],
                'trainingForm.dateTo' => ['nullable', 'date', 'after_or_equal:trainingForm.dateFrom'],
            ],
            [
                'trainingForm.dateTo.after_or_equal' => __('The To date must be on or after the From date.'),
            ],
        );

        $form = $validated['trainingForm'];

        HrmsEmployeeTraining::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'title' => $form['title'],
            'locationType' => $form['locationType'] ?: null,
            'organizedBy' => $form['organizedBy'] ?: null,
            'countryCity' => $form['countryCity'] ?: null,
            'dateFrom' => $form['dateFrom'] ?: null,
            'dateTo' => $form['dateTo'] ?: null,
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Training recorded for :name.', ['name' => $employee->full_name]));
    }

    public function deleteTrainingAction(int $trainingId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete trainings.'));

            return;
        }

        HrmsEmployeeTraining::query()
            ->whereKey($trainingId)
            ->where('employeeId', (int) $employee->getKey())
            ->delete();

        $this->initializeTrainingForm();
        $this->setEmployeeActionAlert('success', __('Training removed.'));
    }

    public function saveTransferAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record transfers.'));

            return;
        }

        $this->transferForm['orderDate'] = $this->parsePostingDateInput($this->transferForm['orderDate'] ?? null);
        $this->transferForm['effectiveDate'] = $this->parsePostingDateInput($this->transferForm['effectiveDate'] ?? null);

        $validated = $this->validate([
            'transferForm.fromOfficeScope' => ['nullable', 'string', 'max:50'],
            'transferForm.toOfficeScope' => ['nullable', 'string', 'max:50'],
            'transferForm.fromOrgHeadId' => ['nullable', 'integer'],
            'transferForm.fromOrgRegionalOfficeId' => ['nullable', 'integer'],
            'transferForm.fromOrgSubOfficeId' => ['nullable', 'integer'],
            'transferForm.fromOrgWingId' => ['nullable', 'integer'],
            'transferForm.fromOrgSectionId' => ['nullable', 'integer'],
            'transferForm.fromOrgSubSection1Id' => ['nullable', 'integer'],
            'transferForm.fromOrgSubSection2Id' => ['nullable', 'integer'],
            'transferForm.toOrgHeadId' => ['nullable', 'integer'],
            'transferForm.toOrgRegionalOfficeId' => ['nullable', 'integer'],
            'transferForm.toOrgSubOfficeId' => ['nullable', 'integer'],
            'transferForm.toOrgWingId' => ['nullable', 'integer'],
            'transferForm.toOrgSectionId' => ['nullable', 'integer'],
            'transferForm.toOrgSubSection1Id' => ['nullable', 'integer'],
            'transferForm.toOrgSubSection2Id' => ['nullable', 'integer'],
            'transferForm.fromDesignationId' => ['nullable', 'integer'],
            'transferForm.toDesignationId' => ['nullable', 'integer'],
            'transferForm.orderNumber' => ['nullable', 'string', 'max:100'],
            'transferForm.orderDate' => ['nullable', 'date'],
            'transferForm.effectiveDate' => ['required', 'date'],
            'transferForm.reason' => ['nullable', 'string'],
            'transferForm.status' => ['required', 'string', 'max:50'],
            'transferForm.remarks' => ['nullable', 'string'],
        ]);

        $form = $validated['transferForm'];

        if (! HrmsEmployeeTransferPlacement::hasDestinationPlacement($form)) {
            $this->addError('transferForm.toOrgWingId', __('Enter at least one destination placement field.'));

            return;
        }

        if (HrmsEmployeeTransferPlacement::placementsMatch($form)) {
            $this->addError('transferForm.toOrgWingId', __('Destination placement must differ from the origin placement.'));

            return;
        }

        $transfer = HrmsEmployeeTransfer::query()->create(array_merge(
            ['employeeId' => (int) $employee->getKey()],
            HrmsEmployeeTransferPlacement::persistedAttributes($form),
        ));

        $transfer->load(HrmsEmployeeTransfer::relationNames());

        $this->notifyEmployeeAction(
            $employee,
            HrmsEmailActivityType::TRANSFER,
            $this->transferEmailDetailRows($transfer),
        );

        // Reset form for the next transfer and remount wire:ignore dropdowns (epoch bump).
        if ($this->employeeModulesInline) {
            $this->initializeTransferForm();
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->setEmployeeActionAlert('success', __('Transfer action recorded for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    protected function transferEmailDetailRows(HrmsEmployeeTransfer $transfer): array
    {
        $rows = [
            [
                'label' => 'From office type',
                'value' => HrmsOfficeScope::label((string) ($transfer->fromOfficeScope ?? '')),
            ],
            ...HrmsEmployeeTransferPlacement::placementEmailRows($transfer, 'from', 'From'),
            [
                'label' => 'To office type',
                'value' => HrmsOfficeScope::label((string) ($transfer->toOfficeScope ?? '')),
            ],
            ...HrmsEmployeeTransferPlacement::placementEmailRows($transfer, 'to', 'To'),
            [
                'label' => 'Order number',
                'value' => (string) (($transfer->orderNumber ?? null) ?: '—'),
            ],
            [
                'label' => 'Order date',
                'value' => $this->formatPostingDateForForm($transfer->orderDate) ?: '—',
            ],
            [
                'label' => 'Effective date',
                'value' => $this->formatPostingDateForForm($transfer->effectiveDate) ?: '—',
            ],
            [
                'label' => 'Status',
                'value' => filled($transfer->status) ? ucfirst((string) $transfer->status) : '—',
            ],
        ];

        $reason = trim((string) ($transfer->reason ?? ''));
        if ($reason !== '') {
            $rows[] = ['label' => 'Reason', 'value' => $reason];
        }

        $remarks = trim((string) ($transfer->remarks ?? ''));
        if ($remarks !== '') {
            $rows[] = ['label' => 'Remarks', 'value' => $remarks];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    public function transferOrgOptions(string $side, string $level): array
    {
        return HrmsEmployeeTransferPlacement::orgOptionsForSide($this->transferForm, $side, $level);
    }

    protected function markTransferCascadeClear(string $field, mixed $newValue): void
    {
        $this->transferPendingCascadeClear[$field] =
            (string) ($this->transferForm[$field] ?? '') !== (string) ($newValue ?? '');
    }

    protected function shouldRunTransferCascadeClear(string $field): bool
    {
        $shouldClear = (bool) ($this->transferPendingCascadeClear[$field] ?? false);
        unset($this->transferPendingCascadeClear[$field]);

        return $shouldClear;
    }

    public function updatingTransferFormFromOfficeScope(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOfficeScope', $value);
    }

    public function updatedTransferFormFromOfficeScope(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOfficeScope')) {
            return;
        }

        $this->transferForm['fromOrgRegionalOfficeId'] = '';
        $this->transferForm['fromOrgSubOfficeId'] = '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    }

    public function updatingTransferFormToOfficeScope(mixed $value): void
    {
        $this->markTransferCascadeClear('toOfficeScope', $value);
    }

    public function updatedTransferFormToOfficeScope(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOfficeScope')) {
            return;
        }

        $this->transferForm['toOrgRegionalOfficeId'] = '';
        $this->transferForm['toOrgSubOfficeId'] = '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    }

    public function updatingTransferFormFromOrgRegionalOfficeId(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOrgRegionalOfficeId', $value);
    }

    public function updatedTransferFormFromOrgRegionalOfficeId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOrgRegionalOfficeId')) {
            return;
        }

        $this->transferForm['fromOrgSubOfficeId'] = '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    }

    public function updatingTransferFormToOrgRegionalOfficeId(mixed $value): void
    {
        $this->markTransferCascadeClear('toOrgRegionalOfficeId', $value);
    }

    public function updatedTransferFormToOrgRegionalOfficeId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOrgRegionalOfficeId')) {
            return;
        }

        $this->transferForm['toOrgSubOfficeId'] = '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    }

    public function updatingTransferFormFromOrgSubOfficeId(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOrgSubOfficeId', $value);
    }

    public function updatedTransferFormFromOrgSubOfficeId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOrgSubOfficeId')) {
            return;
        }

        $subOfficeId = filled($this->transferForm['fromOrgSubOfficeId'] ?? null)
            ? (int) $this->transferForm['fromOrgSubOfficeId']
            : null;
        $this->transferForm['fromOrgRegionalOfficeId'] = $subOfficeId
            ? (string) (HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId) ?? '')
            : '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SUB_OFFICE);
    }

    public function updatingTransferFormToOrgSubOfficeId(mixed $value): void
    {
        $this->markTransferCascadeClear('toOrgSubOfficeId', $value);
    }

    public function updatedTransferFormToOrgSubOfficeId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOrgSubOfficeId')) {
            return;
        }

        $subOfficeId = filled($this->transferForm['toOrgSubOfficeId'] ?? null)
            ? (int) $this->transferForm['toOrgSubOfficeId']
            : null;
        $this->transferForm['toOrgRegionalOfficeId'] = $subOfficeId
            ? (string) (HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId) ?? '')
            : '';
        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_SUB_OFFICE);
    }

    public function updatingTransferFormFromOrgWingId(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOrgWingId', $value);
    }

    public function updatedTransferFormFromOrgWingId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOrgWingId')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_WING);
    }

    public function updatingTransferFormToOrgWingId(mixed $value): void
    {
        $this->markTransferCascadeClear('toOrgWingId', $value);
    }

    public function updatedTransferFormToOrgWingId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOrgWingId')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_WING);
    }

    public function updatingTransferFormFromOrgSectionId(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOrgSectionId', $value);
    }

    public function updatedTransferFormFromOrgSectionId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOrgSectionId')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SECTION);
    }

    public function updatingTransferFormToOrgSectionId(mixed $value): void
    {
        $this->markTransferCascadeClear('toOrgSectionId', $value);
    }

    public function updatedTransferFormToOrgSectionId(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOrgSectionId')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_SECTION);
    }

    public function updatingTransferFormFromOrgSubSection1Id(mixed $value): void
    {
        $this->markTransferCascadeClear('fromOrgSubSection1Id', $value);
    }

    public function updatedTransferFormFromOrgSubSection1Id(): void
    {
        if (! $this->shouldRunTransferCascadeClear('fromOrgSubSection1Id')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SUB_SECTION_1);
    }

    public function updatingTransferFormToOrgSubSection1Id(mixed $value): void
    {
        $this->markTransferCascadeClear('toOrgSubSection1Id', $value);
    }

    public function updatedTransferFormToOrgSubSection1Id(): void
    {
        if (! $this->shouldRunTransferCascadeClear('toOrgSubSection1Id')) {
            return;
        }

        HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_SUB_SECTION_1);
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function officeScopeOptionsForActionModals(): array
    {
        return HrmsOfficeScope::postingDropdownOptions();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function extensionChargeDesignationOptions(): array
    {
        if ($this->actionEmployeeId === null) {
            return [];
        }

        $employee = HrmsEmployee::query()->with('designation')->find($this->actionEmployeeId);
        if (! $employee) {
            return [];
        }

        return HrmsPostingChargeTypes::designationOptionsForCharge(
            $employee,
            $this->extensionForm['chargeType'] ?? null,
        );
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function designationOptionsForActionModals(): array
    {
        return HrmsDesignation::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($d) => ['id' => (string) $d->id, 'name' => $d->name])
            ->all();
    }

    protected function prepareEmployeeActionModal(int $employeeId): bool
    {
        $employee = HrmsEmployee::query()->find($employeeId);

        if (! $employee) {
            $this->setEmployeeActionAlert('error', __('Employee not found.'));

            return false;
        }

        if (! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to perform this action.'));

            return false;
        }

        $this->actionEmployeeId = $employeeId;
        $this->actionEmployeeLabel = trim($employee->full_name.($employee->employeeCode ? ' · '.$employee->employeeCode : ''));

        return true;
    }

    protected function actionEmployeeIsRegular(): bool
    {
        if ($this->actionEmployeeId === null) {
            return false;
        }

        $typeId = HrmsEmployee::query()->whereKey($this->actionEmployeeId)->value('employeeTypeId');

        return HrmsEmployeeForm::isRegularEmploymentType($typeId);
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $detailRows
     */
    /**
     * @param  array<int, array{label: string, value: string}>  $detailRows
     */
    protected function notifyEmployeeAction(
        HrmsEmployee $employee,
        string $activityKey,
        array $detailRows = [],
        ?string $customSummary = null,
    ): void {
        try {
            app(HrmsEmployeeNotificationService::class)->notifyActivity(
                $employee,
                $activityKey,
                $detailRows,
                $customSummary,
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function setEmployeeActionAlert(string $type, string $message): void
    {
        $message = html_entity_decode(trim($message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $message = str_replace(['&quot;', '&apos;', '&#039;', '&#39;'], ['"', "'", "'", "'"], $message);
        $message = preg_replace('/^["\']([^"\']+)["\'](\s)/u', '$1$2', $message) ?? $message;

        // Edit Employee (inline modules): toast only — page banner was removed.
        if (($this->employeeModulesInline ?? false) && method_exists($this, 'notifyEditToast')) {
            $status = match ($type) {
                'success' => 'success',
                'warning' => 'warning',
                default => 'danger',
            };
            $this->notifyEditToast($status, $message);
        } else {
            if (property_exists($this, 'alertType')) {
                $this->alertType = $type;
            }
            if (property_exists($this, 'alertMessage')) {
                $this->alertMessage = $message;
            }
        }

        if ($type === 'success' && method_exists($this, 'refreshEmployeeModulesAfterAction')) {
            $this->refreshEmployeeModulesAfterAction();
        }

        if ($this->employeeModulesInline) {
            $this->activeEmployeeActionModal = null;
        }
    }
}
