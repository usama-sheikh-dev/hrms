<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDeputationOut;
use App\Models\HrmsEmployeeExtension;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDeathCase;
use App\Models\HrmsEmployeeDocument;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeEducation;
use App\Models\HrmsEmployeeEducationSpecialization;
use App\Models\HrmsEmployeeEducationTechnicalQualification;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeTraining;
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
use App\Support\HrmsEmployeeExtensionWriter;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeTypeDetailWriter;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeTypeTerms;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsBudgetService;
use App\Support\HrmsMedicalReimbursementOptions;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsReportingOrgPlacement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\HrmsPostingChargeTypes;
use App\Support\HrmsPostingOps;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsEmployeeRecordStorage;
use App\Support\HrmsOrganogram;
use App\Support\HrmsEmployeeSanctionedStrengthCapacity;
use App\Support\HrmsSanctionedStrengthOfficeCapacity;
use App\Support\HrmsSeatCapacityService;
use App\Support\HrmsSelectOptions;
use App\Support\NavttcHqHierarchy;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeActionModals
{
    use ManagesHrmsEmployeeCharges;
    use ManagesHrmsEmployeePromotions;
    use ManagesHrmsEmployeeTimeScales;

    public ?int $actionEmployeeId = null;

    public string $actionEmployeeLabel = '';

    public ?string $activeEmployeeActionModal = null;

    public ?string $employeeActionNotice = null;

    /** When true (Edit page / More module page), module forms render inline and action modals stay closed. */
    public bool $employeeModulesInline = false;

    /**
     * More ? module pages: empty create forms only (do not load or replace existing rows).
     * Edit Employee keeps this false so accordions still edit the full set.
     */
    public bool $employeeModuleCreateOnly = false;

    protected function shouldPrefillActionFormsFromExistingRecords(): bool
    {
        return (bool) $this->employeeModulesInline && ! (bool) $this->employeeModuleCreateOnly;
    }

    /**
     * When false, sync creates/updates rows from the form but must not delete siblings
     * that were intentionally omitted (create-only More pages).
     */
    protected function shouldReplaceExistingModuleRecordsOnSave(): bool
    {
        return (bool) $this->employeeModulesInline && ! (bool) $this->employeeModuleCreateOnly;
    }

    /**
     * Keep the Livewire page record�s relation in sync so create-only View accordions render.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, \Illuminate\Database\Eloquent\Model>|\Illuminate\Support\Collection<int, mixed>|mixed  $value
     */
    protected function syncActionRelationOnRecord(string $relation, mixed $value): void
    {
        if (! method_exists($this, 'getRecord') || $this->actionEmployeeId === null) {
            return;
        }

        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        if ((int) $record->getKey() !== (int) $this->actionEmployeeId) {
            return;
        }

        $record->setRelation($relation, $value);
    }

    /** @var array<string, mixed> */
    public array $postingForm = [];

    /** @var array<string, mixed> */
    public array $disciplinaryForm = [];

    /** Bumped on init/save so wire:ignore disciplinary dropdowns remount cleanly. */
    public int $disciplinaryFormEpoch = 0;

    public ?int $editingDisciplinaryId = null;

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
     * Saved employee documents shown in More ? Documents (and Edit Documents).
     *
     * @var list<array{id: int, documentType: string, fileName: string, filePath: string, uploadedAt: string}>
     */
    public array $existingDocuments = [];

    /** @var array<string, mixed> */
    public array $educationForm = [];

    /**
     * Specialization repeater rows for the education form.
     *
     * @var array<string, array{name: string}>
     */
    public array $educationSpecializationRows = [];

    /**
     * Technical Qualification / Courses repeater rows for the education form.
     *
     * @var array<string, array{name: string}>
     */
    public array $educationTechnicalQualificationRows = [];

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
            // Clear the Alpine pending loader shell on the list page.
            $this->dispatch('hrms-more-actions-open-failed');

            return;
        }

        $this->resetEmployeeActionForms();
        $this->employeeActionNotice = null;
        $this->activeEmployeeActionModal = 'picker';
    }

    /**
     * List row action: open the Hospital Registration Form dedicated page
     * (same UI as the former More ? Hospital Registration card).
     */
    public function openHospitalRegistrationPage(int $employeeId): void
    {
        $employee = HrmsEmployee::query()->with('employeeType')->find($employeeId);
        if (! $employee) {
            $this->setEmployeeActionAlert('error', __('Employee not found.'));

            return;
        }

        if (! HrmsEmployeeModuleCatalog::isAvailable(HrmsEmployeeModuleCatalog::HOSPITAL_REGISTRATION, $employee)) {
            $this->setEmployeeActionAlert(
                'error',
                __('Hospital Registration Form is only available for Regular and Deputation employees.'),
            );

            return;
        }

        if (! HrmsEmployeeResource::canView($employee) && ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to perform this action.'));

            return;
        }

        $this->redirect(HrmsEmployeeResource::getUrl('module', [
            'record' => $employeeId,
            'module' => HrmsEmployeeModuleCatalog::HOSPITAL_REGISTRATION,
        ]), navigate: true);
    }

    public function selectEmployeeMoreAction(string $action): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $this->employeeActionNotice = null;

        $actionEmployee = $this->actionEmployeeId
            ? HrmsEmployee::query()->with('employeeType')->find($this->actionEmployeeId)
            : null;

        // List More picker: open the dedicated module page (forms no longer load in the modal).
        if (! ($this->employeeModulesInline ?? false)) {
            if (! HrmsEmployeeModuleCatalog::isValidKey($action)) {
                return;
            }

            if (! HrmsEmployeeModuleCatalog::isAvailable($action, $actionEmployee)) {
                $this->setEmployeeActionAlert(
                    'error',
                    __('This action is not available for this employee.'),
                );

                return;
            }

            $this->redirect(HrmsEmployeeResource::getUrl('module', [
                'record' => $this->actionEmployeeId,
                'module' => $action,
            ]), navigate: true);

            return;
        }

        match ($action) {
            'posting' => $this->initializePostingForm(),
            'disciplinary' => HrmsEmployeeModuleCatalog::isAvailable('disciplinary', $actionEmployee)
                ? $this->initializeDisciplinaryForm()
                : $this->setEmployeeActionAlert('error', __('Disciplinary Proceedings are only available for Regular and Deputation employees.')),
            'deputation' => HrmsEmployeeModuleCatalog::isAvailable('deputation', $actionEmployee)
                ? $this->initializeDeputationForm()
                : $this->setEmployeeActionAlert('error', __('Deputation Out is not available for this employee or your portal role.')),
            'education_training' => $this->initializeTrainingForm(),
            'education' => $this->initializeEducationForm(),
            'house_requisition' => HrmsEmployeeModuleCatalog::isAvailable('house_requisition', $actionEmployee)
                ? $this->initializeHouseRequisitionForm()
                : $this->setEmployeeActionAlert('error', __('House Requisition is not available for this employee or your portal role.')),
            'medical_reimbursement' => HrmsEmployeeModuleCatalog::isAvailable('medical_reimbursement', $actionEmployee)
                ? $this->initializeMedicalReimbursementForm()
                : $this->setEmployeeActionAlert('error', __('Medical Reimbursement is not available for this employee or your portal role.')),
            'extension' => $this->initializeExtensionForm(),
            'documents' => $this->initializeDocumentsForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'death_case' => HrmsEmployeeModuleCatalog::isAvailable('death_case', $actionEmployee)
                ? $this->initializeDeathCaseForm()
                : $this->setEmployeeActionAlert('error', __('Death Case is only available for Regular and Deputation employees.')),
            'charges' => $this->initializeChargeForm(),
            'promotion' => HrmsEmployeeModuleCatalog::isAvailable('promotion', $actionEmployee)
                ? $this->initializePromotionForm()
                : $this->setEmployeeActionAlert('error', __('Promotion is only available for active Regular and Deputation employees.')),
            'time_scale' => HrmsEmployeeModuleCatalog::isAvailable('time_scale', $actionEmployee)
                ? $this->initializeTimeScaleForm()
                : $this->setEmployeeActionAlert('error', __('Time Scale is only available for active Regular and Deputation employees.')),
            'hospital_registration' => HrmsEmployeeModuleCatalog::isAvailable(
                HrmsEmployeeModuleCatalog::HOSPITAL_REGISTRATION,
                $actionEmployee,
            )
                ? $this->initializeHospitalRegistrationForm()
                : $this->setEmployeeActionAlert('error', __('Hospital Registration Form is only available for Regular and Deputation employees.')),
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
        // Clear modal flag first so remorph/entangle drop the overlay quickly.
        $this->activeEmployeeActionModal = null;
        $this->employeeActionNotice = null;

        if ($this->employeeModulesInline) {
            return;
        }

        $this->actionEmployeeId = null;
        $this->actionEmployeeLabel = '';
        $this->resetEmployeeActionForms();
    }

    protected function resetEmployeeActionForms(): void
    {
        $this->postingForm = [];
        $this->disciplinaryForm = [];
        $this->editingDisciplinaryId = null;
        if (property_exists($this, 'disciplinaryRows')) {
            $this->disciplinaryRows = [];
        }
        $this->deputationForm = [];
        $this->trainingForm = [];
        $this->existingTrainings = [];
        if (property_exists($this, 'trainingRows')) {
            $this->trainingRows = [];
        }
        $this->houseRequisitionForm = [];
        $this->existingHouseRequisitions = [];
        $this->medicalReimbursementForm = [];
        $this->existingMedicalReimbursements = [];
        if (property_exists($this, 'medicalReimbursementRows')) {
            $this->medicalReimbursementRows = [];
        }
        $this->medicalBudgetStatus = [];
        $this->houseBudgetStatus = [];
        $this->extensionForm = [];
        $this->employmentTypeChangeForm = [];
        $this->documentsForm = [];
        $this->existingDocuments = [];
        $this->educationForm = [];
        $this->educationSpecializationRows = [];
        $this->educationTechnicalQualificationRows = [];
        $this->existingEducations = [];
        $this->qualificationOptions = [];
        $this->editingEducationId = null;
        $this->deathCaseForm = [];
        $this->existingDeathCases = [];
        $this->chargeForm = [];
        $this->existingCharges = [];
        $this->chargeFormBlocked = false;
        $this->chargeFormBlockedMessage = '';
        $this->promotionForm = [];
        $this->promotionImpact = [];
        $this->promotionFormBlocked = false;
        $this->promotionFormBlockedMessage = '';
        $this->promotionConfirmOpen = false;
        $this->timeScaleForm = [];
        $this->timeScaleImpact = [];
        $this->timeScaleFormBlocked = false;
        $this->timeScaleFormBlockedMessage = '';
        $this->timeScaleConfirmOpen = false;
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
        $employee = HrmsEmployee::query()
            ->with(['designation', 'familyMembers', 'employeeType'])
            ->find($this->actionEmployeeId);

        if (! $employee) {
            $this->setEmployeeActionAlert('error', __('Employee not found.'));

            return;
        }

        if (! HrmsEmployeeModuleCatalog::isAvailable(HrmsEmployeeModuleCatalog::HOSPITAL_REGISTRATION, $employee)) {
            $this->setEmployeeActionAlert(
                'error',
                __('Hospital Registration Form is only available for Regular and Deputation employees.'),
            );

            return;
        }

        $this->hospitalRegistrationForm = app(HrmsHospitalRegistrationFormService::class)->viewData($employee);
        $this->activeEmployeeActionModal = 'hospital_registration';
    }

    protected function initializePostingForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'employeeType',
                'currentPosting',
                'designation',
                'postings' => fn ($q) => $q->with([
                    'orgHead',
                    'orgRegionalOffice',
                    'orgSubOffice',
                    'orgWing',
                    'orgSection',
                    'orgSubSection1',
                    'orgSubSection2',
                    'designation',
                    'opsDesignation.payScale',
                ]),
            ])
            ->find($this->actionEmployeeId);

        if ($employee) {
            $this->syncActionRelationOnRecord('postings', $employee->postings);
            $this->syncActionRelationOnRecord('currentPosting', $employee->currentPosting);
        }

        $current = $employee?->currentPosting;
        $terms = $employee
            ? HrmsEmployeeTypeTerms::resolveForEmployee($employee)
            : ['duration' => null, 'dateOfRetirement' => null];

        // Posting designation is locked to Employment Detail — always prefer fresh employee row
        // (in-memory $this->data can be stale when Posting opens without Employment remorph).
        $designationId = filled($employee?->designationId) ? (int) $employee->designationId : null;

        $designation = null;
        if ($designationId) {
            $designation = ($employee?->designation && (int) $employee->designation->getKey() === $designationId)
                ? $employee->designation
                : HrmsDesignation::query()->with('payScale:id,name')->find($designationId);
        }

        $prefill = $this->shouldPrefillActionFormsFromExistingRecords();

        // More modules (create-only): empty transfer form with Select� placeholders.
        // Keep employment locks (type + designation) for display/save; do not seed current posting.
        if (! $prefill) {
            $this->postingForm = [
                'employeeTypeId' => (string) ($employee?->employeeTypeId ?: ''),
                'employeeTypeName' => $this->formatPostingEmploymentTypeLabel($employee, $designationId),
                'projectId' => '',
                'officeScope' => '',
                'orgHeadId' => (string) (HrmsOrganogram::headUnitId() ?: ''),
                'orgRegionalOfficeId' => '',
                'orgSubOfficeId' => '',
                'orgWingId' => '',
                'directorId' => '',
                'deputyDirectorId' => '',
                'assistantDirectorId' => '',
                'designationId' => (string) ($designationId ?: ''),
                'designationName' => $this->formatPostingDesignationLabel($designation, $employee),
                'dateFrom' => '',
                'dateTo' => '',
                'duration' => '',
                'opsEnabled' => false,
                'opsDesignationId' => '',
                'opsPayScaleName' => '',
                'durationRemaining' => $terms['duration'] ?? '',
                'endDate' => $this->formatPostingDateForForm($terms['dateOfRetirement'] ?? null),
                'remarks' => '',
                'reportingOrgTypeId' => '',
                'reportingSeatId' => '',
            ];

            $this->syncPostingOpsFields();
            $this->recalculatePostingDuration();
            $this->activeEmployeeActionModal = 'posting';
            $this->dispatch('hrms-flatpickr-refresh');

            return;
        }

        $officeScope = $current?->officeScope
            ?: $this->inferOfficeScopeFromEmployee($employee)
            ?: '';

        $projectId = $employee?->projectId;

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

        $placementDesignation = $this->postingPlacementDesignationModel();
        $placementDesignationId = $this->postingPlacementDesignationId();
        $roleForReporting = $this->resolvePostingRoleLevelCode($placementDesignation);
        if (
            HrmsReportingOrgPlacement::usesReportingPlacement($roleForReporting, $placementDesignationId)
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

    /**
     * Undo skipRender() so a later full remorph can run (success alert + empty create form).
     *
     * Inline posting cascade calls skipRender on every postingForm.* sync. Those updates are
     * often bundled into the same request as savePostingAction, which would otherwise leave
     * the DOM stale: record saved, no success banner, Alpine "Missing" errors on half-cleared fields.
     */
    protected function ensureComponentWillRender(): void
    {
        if (! function_exists('store')) {
            return;
        }

        try {
            store($this)->set('skipRender', false);
        } catch (\Throwable) {
            // Livewire store unavailable outside a request component lifecycle.
        }
    }

    /**
     * Dedicated More → /modules/{module} page (ManageHrmsEmployeeModule), not Edit Employee.
     */
    protected function isDedicatedEmployeeModulePage(): bool
    {
        if (! ($this->employeeModulesInline ?? false)) {
            return false;
        }

        if (! property_exists($this, 'module')) {
            return false;
        }

        $module = is_string($this->module ?? null) ? trim($this->module) : '';

        return $module !== '' && filled($this->actionEmployeeId ?? null);
    }

    /**
     * Full browser reload of the current module page with a flashed success banner.
     * Avoids Livewire skipRender / Alpine touch-validation leaving a stale form after save.
     */
    protected function redirectDedicatedModulePageWithSuccess(string $message): void
    {
        session()->flash('alertType', 'success');
        session()->flash('alertMessage', $message);

        $this->redirect(HrmsEmployeeResource::getUrl('module', [
            'record' => (int) $this->actionEmployeeId,
            'module' => trim((string) $this->module),
        ]), navigate: false);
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
            // Turning OPS off restores NAVTTC designation as placement driver.
            $this->refreshPostingPlacementAfterOpsChange();

            return;
        }

        // OPS on but no OPS designation yet — hierarchy still follows NAVTTC; only sync labels.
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

    public function updatedPostingFormOpsDesignationId(): void
    {
        if ($this->skipInlinePostingParentRemorph()) {
            return;
        }

        // OPS Designation drives Place of Posting hierarchy when Own Pay Scale is on.
        $this->refreshPostingPlacementAfterOpsChange();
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

    /**
     * Field is postingForm.directorId (section seat) — must match Livewire updated* naming.
     */
    public function updatedPostingFormDirectorId(): void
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

    /**
     * Field is postingForm.deputyDirectorId — must match Livewire updated* naming.
     */
    public function updatedPostingFormDeputyDirectorId(): void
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

    /**
     * Field is postingForm.assistantDirectorId — must match Livewire updated* naming.
     */
    public function updatedPostingFormAssistantDirectorId(): void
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
        // Empty Place of Posting must stay empty — never default to Head Office or reporting
        // slots stay visible while the dropdown shows "Select Place of Posting".
        $scope = filled($this->postingForm['officeScope'] ?? null)
            ? (string) $this->postingForm['officeScope']
            : '';
        $isAdminPool = $scope !== '' && HrmsOfficeScope::isAdminPool($scope);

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
                // Visible org levels are required (matches postingOrgLevelRequired / server rules).
                'required' => $visible,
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
                'required' => $showReportingOrgType,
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
                'required' => $showReportingSeat,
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
            'postingForm.dateFrom' => ['required', 'date'],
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

        // Place of Posting hierarchy follows OPS Designation when Own Pay Scale is on;
        // employee.designationId / posting designationId remain the NAVTTC designation.
        $placementDesignation = $opsDesignationId
            ? HrmsDesignation::query()->with(['payScale:id,name', 'orgType'])->find($opsDesignationId)
            : $designation;
        $inferredRole = $this->resolvePostingRoleLevelCode($placementDesignation);
        $usesReporting = HrmsReportingOrgPlacement::usesReportingPlacement(
            $inferredRole,
            $opsDesignationId ?? $form['designationId'] ?? null,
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
                $placementDesignation ?? $employee->designation ?? $designation
            );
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
                    __('All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy ? :level.', [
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
                    HrmsSanctionedStrengthOfficeCapacity::resolvePlacementFromEmployeeData([
                        'officeScope' => $officeScope,
                        'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                        'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                    ]),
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
            $employee->save();

            $employee->refresh();
            $typeDetailForm = [
                'employeeTypeId' => $employee->employeeTypeId,
                'joiningDate' => $employee->joiningDate?->toDateString(),
            ];
            if (array_key_exists('projectId', $form)) {
                $typeDetailForm['projectId'] = $form['projectId'];
            }
            app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm($employee, $typeDetailForm);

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

        $this->resetValidation();
        $this->resetErrorBag();
        $this->closeEmployeeActionModal();
        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::POSTING, $emailRows);
        $this->setEmployeeActionAlert(
            'success',
            __('Posting details saved for :name.', ['name' => $employee->full_name])
        );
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
            'contractPsdp.project',
            'shortTermDetail.project',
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

        if ($employee->resolvedProject()) {
            $rows[] = ['label' => 'Project', 'value' => (string) $employee->resolvedProject()->name];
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
            $rows[] = ['label' => 'Own Pay Scale', 'value' => 'Yes'];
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
            // Count every occupant (including this employee) so an occupied seat is not
            // offered as "(1 available)" on Create. Keep the form's current selection
            // labeled "(current)" so a prefilled / same-seat save still displays.
            $retainField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            $retainUnitId = ($retainField && filled($this->postingForm[$retainField] ?? null))
                ? (int) $this->postingForm[$retainField]
                : null;
            $options = HrmsSeatCapacityService::filterVacantOptions(
                $level,
                $options,
                excludeEmployeeId: null,
                retainUnitId: $retainUnitId,
            );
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
            (string) ($this->postingPlacementDesignationId() ?? ''),
            (string) (($this->postingForm['opsEnabled'] ?? false) ? '1' : '0'),
            (string) ($this->postingWingParentId() ?? ''),
            $parentField ? (string) ($this->postingForm[$parentField] ?? '') : '',
        ]);
    }

    /** @var array{id: int|null, code: string|null}|null */
    protected ?array $postingRoleLevelCodeMemo = null;

    /** @var array{id: int|null, model: ?HrmsDesignation}|null */
    protected ?array $postingDesignationMemo = null;

    /** @var array{id: int|null, model: ?HrmsDesignation}|null */
    protected ?array $postingPlacementDesignationMemo = null;

    protected function forgetPostingDesignationMemo(): void
    {
        $this->postingDesignationMemo = null;
        $this->postingRoleLevelCodeMemo = null;
        $this->postingPlacementDesignationMemo = null;
    }

    /**
     * Designation that drives Place of Posting hierarchy:
     * OPS Designation when Own Pay Scale is on and selected; otherwise Designation in NAVTTC.
     */
    public function postingPlacementDesignationId(): ?int
    {
        if (
            ($this->postingForm['opsEnabled'] ?? false)
            && filled($this->postingForm['opsDesignationId'] ?? null)
        ) {
            return (int) $this->postingForm['opsDesignationId'];
        }

        return filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;
    }

    protected function postingPlacementDesignationModel(): ?HrmsDesignation
    {
        $designationId = $this->postingPlacementDesignationId();

        if (
            $this->postingPlacementDesignationMemo !== null
            && ($this->postingPlacementDesignationMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingPlacementDesignationMemo['model'];
        }

        $model = $designationId
            ? HrmsDesignation::query()->with(['payScale:id,name', 'orgType'])->find($designationId)
            : null;

        $this->postingPlacementDesignationMemo = ['id' => $designationId, 'model' => $model];

        return $model;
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
        $designationId = $this->postingPlacementDesignationId();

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

        $code = $this->resolvePostingRoleLevelCode($this->postingPlacementDesignationModel());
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
            $this->postingPlacementDesignationId(),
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

        // Posting Project field: Contract (PSDP/SPPS) and Short Term.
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

    /**
     * Own Pay Scale / OPS Designation change: Place of Posting hierarchy follows
     * the OPS designation (when selected), so reset org cascade and remount options.
     */
    protected function refreshPostingPlacementAfterOpsChange(): void
    {
        $this->forgetPostingDesignationMemo();
        $this->syncPostingOpsFields();
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }

        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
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
            // officeScope is virtual (HasHrmsOfficeId ? officeId); never SELECT the retired column.
            $wing = \App\Models\HrmsOrgWing::query()
                ->whereKey((int) $employee->orgWingId)
                ->first(['id', 'officeId', 'subOfficeId', 'regionalOfficeId']);

            $wingScope = $wing?->officeScope;
            if (filled($wingScope)) {
                return (string) $wingScope;
            }

            if (filled($wing?->subOfficeId)) {
                return HrmsOfficeScope::SUB_OFFICE;
            }

            if (filled($wing?->regionalOfficeId)) {
                return HrmsOfficeScope::REGIONAL_OFFICE;
            }

            return HrmsOfficeScope::HEAD_OFFICE;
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
            ->with([
                'disciplinaryActions' => fn ($q) => $q
                    ->with(['penaltyType', 'penalty'])
                    ->orderByDesc('actionDate')
                    ->orderByDesc('id'),
            ])
            ->find($this->actionEmployeeId);

        $this->disciplinaryFormEpoch++;
        $this->editingDisciplinaryId = null;
        $this->disciplinaryForm = [];

        // Keep page record in sync so create-only More can render the View accordion.
        if ($employee) {
            $this->syncActionRelationOnRecord('disciplinaryActions', $employee->disciplinaryActions);
        }

        if ($employee && method_exists($this, 'hydrateDisciplinaryFromEmployee')) {
            if ($this->shouldPrefillActionFormsFromExistingRecords()) {
                // Edit accordion: editable rows for every existing proceeding.
                $this->hydrateDisciplinaryFromEmployee($employee);
            } else {
                // More create-only: form rows stay empty (append-only).
                // Existing DB records are shown read-only via employee-disciplinary-records.
                $this->disciplinaryRows = [];
            }
        } elseif (property_exists($this, 'disciplinaryRows')) {
            $this->disciplinaryRows = [];
        }

        $this->activeEmployeeActionModal = 'disciplinary';
        $this->dispatch('hrms-flatpickr-refresh');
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

        if (method_exists($this, 'validateDisciplinaryRows')) {
            $this->validateDisciplinaryRows();
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            $this->setEmployeeActionAlert('error', __('Select Type of Penalty, Penalty, and Date of Penalty for each proceeding, then click Save.'));
            $this->dispatch('hrms-scroll-to-top');

            return;
        }

        if (method_exists($this, 'syncDisciplinaryForEmployee')) {
            $this->syncDisciplinaryForEmployee($employee);
        }

        $this->resetValidation();
        $this->resetErrorBag();

        $savedCount = count(array_filter(
            $this->disciplinaryRows ?? [],
            static fn ($row): bool => filled($row['penaltyType'] ?? null) || filled($row['penalty'] ?? null) || filled($row['dateOfPenalty'] ?? null)
        ));

        // Edit: reload editable rows. Create-only More: clear create rows; view accordion reloads via refresh.
        if ($this->shouldPrefillActionFormsFromExistingRecords() && method_exists($this, 'hydrateDisciplinaryFromEmployee')) {
            $employee->unsetRelation('disciplinaryActions');
            $this->hydrateDisciplinaryFromEmployee(
                $employee->load([
                    'disciplinaryActions' => fn ($q) => $q
                        ->with(['penaltyType', 'penalty'])
                        ->orderByDesc('actionDate')
                        ->orderByDesc('id'),
                ])
            );
        } elseif (property_exists($this, 'disciplinaryRows')) {
            $this->disciplinaryRows = [];
        }

        $this->closeEmployeeActionModal();
        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::DISCIPLINARY, [
            ['label' => 'Proceedings saved', 'value' => (string) $savedCount],
        ]);
        $this->setEmployeeActionAlert('success', __('Disciplinary proceedings saved for :name.', ['name' => $employee->full_name]));
        $this->dispatch('hrms-flatpickr-refresh');
        $this->dispatch('hrms-scroll-to-top');

        if ($this->employeeModulesInline && method_exists($this, 'refreshEmployeeModulesAfterAction')) {
            $this->refreshEmployeeModulesAfterAction();
        }
    }

    protected function initializeHouseRequisitionForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'designation',
                'employeeType',
                'houseRequisitions' => fn ($q) => $q->orderByDesc('id'),
            ])
            ->find($this->actionEmployeeId);

        $snapshot = $this->employeeActionSnapshot($employee);
        // Edit: prefill from latest. Create-only More: empty claim form (View card is separate).
        $latestHouse = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->houseRequisitions?->sortByDesc('id')->first()
            : null;

        $typeOfAccommodation = (string) ($latestHouse?->typeOfAccommodation ?: '');

        // Remaining period is header-only (from employee terms); claim fields follow.
        $this->houseRequisitionForm = [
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

        if ($employee) {
            $this->syncActionRelationOnRecord('houseRequisitions', $employee->houseRequisitions);
        }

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
        if (! $employee || ! HrmsAdPortalAccess::canMutateHouseRequisitionForEmployee($employee)) {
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
            // Header shows remaining period (read-only); persist from snapshot / form if present.
            'remainingPeriodOfDeputationService' => filled($form['remainingPeriodOfDeputationService'] ?? null)
                ? $form['remainingPeriodOfDeputationService']
                : ($snapshot['remainingPeriod'] ?: null),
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

        $this->refreshHouseBudgetStatus();

        if ($this->employeeModulesInline) {
            $this->initializeHouseRequisitionForm();
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::HOUSE_REQUISITION, $emailRows);
        $this->setEmployeeActionAlert('success', __('House requisition recorded for :name.', ['name' => $employee->full_name]));
        $this->dispatch('hrms-flatpickr-refresh');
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
            $rows[] = [
                'label' => 'Accommodation allotted by',
                'value' => HrmsHouseRequisitionOptions::allottedByLabel($form['accommodationAllottedBy'] ?? null),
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
            $rows[] = [
                'label' => 'Hiring type',
                'value' => HrmsHouseRequisitionOptions::hiringTypeLabel($form['hiringType'] ?? null),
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
        if (! $employee || ! HrmsAdPortalAccess::canMutateHouseRequisitionForEmployee($employee)) {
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

        // Claim fields only — identity / Balance live in the page header.
        $this->medicalReimbursementForm = [];

        $this->existingMedicalReimbursements = [];

        if ($employee && method_exists($this, 'hydrateMedicalReimbursementsFromEmployee')) {
            if ($this->shouldPrefillActionFormsFromExistingRecords()) {
                // Edit: only existing claims (no blank seed — empty matches View).
                $this->hydrateMedicalReimbursementsFromEmployee($employee);
            } else {
                // More create-only: leave empty so the dashed empty state shows.
                $this->medicalReimbursementRows = [];
            }
        }

        $this->refreshMedicalBudgetStatus();

        $this->activeEmployeeActionModal = 'medical_reimbursement';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedMedicalBudgetStatusBudgetAllocatedForTheFy(): void
    {
        $this->recalculateMedicalBudgetStatusBalance(persist: false);
    }

    public function updatedMedicalBudgetStatusAmount(): void
    {
        $this->recalculateMedicalBudgetStatusBalance(persist: false);
    }

    public function updatedMedicalBudgetStatusReappropriation(): void
    {
        $this->recalculateMedicalBudgetStatusBalance(persist: false);
    }

    protected function refreshMedicalBudgetStatus(): void
    {
        $this->medicalBudgetStatus = $this->budgetStatusFromSnapshot(HrmsBudgetService::medicalSnapshot());
    }

    protected function refreshHouseBudgetStatus(): void
    {
        $this->houseBudgetStatus = $this->budgetStatusFromSnapshot(HrmsBudgetService::houseSnapshot());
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
            'startDate' => $snapshot['startDate'] ?? ($snapshot['effectiveFrom'] ?? ''),
            'endDate' => $snapshot['endDate'] ?? ($snapshot['effectiveTo'] ?? ''),
            'effectiveFrom' => $snapshot['startDate'] ?? ($snapshot['effectiveFrom'] ?? ''),
            'effectiveTo' => $snapshot['endDate'] ?? ($snapshot['effectiveTo'] ?? ''),
            'claimCount' => (int) ($snapshot['claimCount'] ?? 0),
            'amount' => $snapshot['amount'] ?? ($snapshot['budgetAllocatedForTheFy'] ?? '0.00'),
            'budgetAllocatedForTheFy' => $snapshot['amount'] ?? ($snapshot['budgetAllocatedForTheFy'] ?? '0.00'),
            'reappropriation' => $snapshot['reappropriation'] ?? '0.00',
            'expenditure' => $snapshot['expenditure'] ?? '0.00',
            'balance' => $snapshot['balance'] ?? '0.00',
        ];
    }

    protected function recalculateMedicalBudgetStatusBalance(bool $persist = false): void
    {
        $allocated = HrmsBudgetCalculator::toFloat(
            $this->medicalBudgetStatus['amount'] ?? ($this->medicalBudgetStatus['budgetAllocatedForTheFy'] ?? 0)
        );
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
            HrmsBudgetService::upsertSettings(
                HrmsBudgetService::CATEGORY_MEDICAL,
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
        if (! $employee || ! HrmsAdPortalAccess::canMutateMedicalReimbursementForEmployee($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record medical reimbursements.'));

            return;
        }

        if (method_exists($this, 'validateMedicalReimbursementRows')) {
            $this->validateMedicalReimbursementRows();
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        if (method_exists($this, 'syncMedicalReimbursementsForEmployee')) {
            $this->syncMedicalReimbursementsForEmployee($employee);
        }

        $snapshot = $this->employeeActionSnapshot($employee);
        $savedCount = count($this->medicalReimbursementRows ?? []);

        // Edit: reload full set. Create-only More: leave form empty (refresh after alert).
        if ($this->shouldPrefillActionFormsFromExistingRecords() && method_exists($this, 'hydrateMedicalReimbursementsFromEmployee')) {
            $employee->unsetRelation('medicalReimbursements');
            $this->hydrateMedicalReimbursementsFromEmployee($employee->load('medicalReimbursements'));
        }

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
            ['label' => 'Claims saved', 'value' => (string) $savedCount],
        ]);
        $this->setEmployeeActionAlert('success', __('Medical reimbursements saved for :name.', ['name' => $employee->full_name]));
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function deleteMedicalReimbursementAction(int $reimbursementId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsAdPortalAccess::canMutateMedicalReimbursementForEmployee($employee)) {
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
            ->with(['employeeType', 'extensions'])
            ->find($this->actionEmployeeId);

        $typeId = $employee?->employeeTypeId;
        $eligible = $employee && HrmsEmployeeForm::isExtensionEligibleEmploymentType($typeId);
        $mode = 'unsupported';

        if ($eligible) {
            if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
                $mode = 'deputation';
            } elseif (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
                $mode = 'contract';
            } elseif (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
                $mode = 'short_term';
            }
        }

        // Top info: employee appointment dates only (never overwritten by Extension).
        $initialStart = $employee?->joiningDate;
        $initialEnd = $employee
            ? HrmsEmployeeExtensionWriter::baseEndDate($employee)
            : null;

        $initialDuration = '';
        if ($initialStart && $initialEnd) {
            try {
                $initialDuration = $this->formatInclusiveDuration(
                    Carbon::parse($initialStart)->startOfDay(),
                    Carbon::parse($initialEnd)->startOfDay(),
                );
            } catch (\Throwable) {
                $initialDuration = '';
            }
        }

        $latest = $employee
            ? $employee->extensions
                ->sortByDesc('id')
                ->first(fn (HrmsEmployeeExtension $row): bool => $row->isExtensionRecord())
            : null;

        $latestInfo = null;
        if ($latest) {
            $latestInfo = [
                'startDate' => $this->formatPostingDateForForm($latest->extensionFrom),
                'endDate' => $this->formatPostingDateForForm($latest->extensionTo),
                'months' => $latest->monthsLabel() ?? (
                    filled($latest->extensionMonths) ? (string) $latest->extensionMonths : ''
                ),
            ];
        }

        $anchorEnd = $latest?->extensionTo
            ?? $initialEnd;
        $startPrefill = '';
        if (filled($anchorEnd)) {
            try {
                $startPrefill = Carbon::parse((string) $anchorEnd)->addDay()->format('d-m-Y');
            } catch (\Throwable) {
                $startPrefill = $this->formatPostingDateForForm($anchorEnd);
            }
        }

        $this->extensionForm = [
            'mode' => $mode,
            'employeeTypeName' => $employee?->employeeType?->name ?: '',
            'info' => [
                'startDate' => $this->formatPostingDateForForm($initialStart),
                'endDate' => $this->formatPostingDateForForm($initialEnd),
                'duration' => $initialDuration,
            ],
            'latest' => $latestInfo,
            'startDate' => $startPrefill,
            'months' => '',
            'endDate' => '',
        ];

        $this->syncExtensionFormEndDate();

        $this->activeEmployeeActionModal = 'extension';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedExtensionFormStartDate(): void
    {
        $this->extensionForm['startDate'] = $this->parsePostingDateInput(
            $this->extensionForm['startDate'] ?? null
        ) ?? '';
        $this->extensionForm['startDate'] = $this->formatPostingDateForForm(
            $this->extensionForm['startDate'] ?: null
        );
        $this->syncExtensionFormEndDate();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedExtensionFormMonths(): void
    {
        $raw = $this->extensionForm['months'] ?? null;
        if ($raw === null || $raw === '') {
            $this->extensionForm['months'] = '';
        } else {
            $this->extensionForm['months'] = (string) max(0, (int) $raw);
        }
        $this->syncExtensionFormEndDate();
    }

    protected function syncExtensionFormEndDate(): void
    {
        $from = $this->parsePostingDateInput($this->extensionForm['startDate'] ?? null);
        $months = filled($this->extensionForm['months'] ?? null)
            ? (int) $this->extensionForm['months']
            : 0;

        $end = HrmsEmployeeExtensionWriter::endDateFromStartAndMonths($from, $months);
        $this->extensionForm['endDate'] = $this->formatPostingDateForForm($end);
    }

    public function saveExtensionAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->with(['employeeType'])->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record extensions.'));

            return;
        }

        if (! HrmsEmployeeForm::isExtensionEligibleEmploymentType($employee->employeeTypeId)) {
            $this->setEmployeeActionAlert('error', __('Extension is not applicable for this employment type.'));

            return;
        }

        $mode = (string) ($this->extensionForm['mode'] ?? 'unsupported');
        if ($mode === 'unsupported') {
            $this->setEmployeeActionAlert('error', __('Extension is not applicable for this employment type.'));

            return;
        }

        $this->extensionForm['startDate'] = $this->parsePostingDateInput(
            $this->extensionForm['startDate'] ?? null
        );
        $this->syncExtensionFormEndDate();
        $this->extensionForm['endDate'] = $this->parsePostingDateInput(
            $this->extensionForm['endDate'] ?? null
        );

        $validated = $this->validate(
            [
                'extensionForm.startDate' => ['required', 'date'],
                'extensionForm.months' => ['required', 'integer', 'min:1', 'max:120'],
                'extensionForm.endDate' => ['required', 'date', 'after_or_equal:extensionForm.startDate'],
            ],
            [
                'extensionForm.endDate.after_or_equal' => __('The End Date must be on or after the Start Date.'),
            ],
            [
                'extensionForm.startDate' => __('Start Date'),
                'extensionForm.months' => __('Months'),
                'extensionForm.endDate' => __('End Date'),
            ],
        );

        $form = array_merge($this->extensionForm, $validated['extensionForm']);
        $startDate = (string) ($form['startDate'] ?? '');
        $endDate = (string) ($form['endDate'] ?? '');
        $months = (int) ($form['months'] ?? 0);

        if ($this->extensionDuplicateExists((int) $employee->getKey(), $startDate, $endDate)) {
            $this->addError(
                'extensionForm.endDate',
                __('An extension with the same start and end dates already exists.')
            );

            return;
        }

        // Employee appointment columns are intentionally not updated.
        HrmsEmployeeExtension::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'employeeTypeId' => $employee->employeeTypeId,
            'extensionFrom' => $startDate ?: null,
            'extensionTo' => $endDate ?: null,
            'extensionMonths' => $months > 0 ? $months : null,
            'status' => 'active',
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
        string $extensionFrom,
        string $extensionTo,
    ): bool {
        if ($extensionFrom === '' || $extensionTo === '') {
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

        $extensionFrom = $normalizeDate($extensionFrom);
        $extensionTo = $normalizeDate($extensionTo);
        if ($extensionFrom === null || $extensionTo === null) {
            return false;
        }

        return HrmsEmployeeExtension::query()
            ->where('employeeId', $employeeId)
            ->whereDate('extensionFrom', $extensionFrom)
            ->whereDate('extensionTo', $extensionTo)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<int, array{label: string, value: string}>
     */
    protected function extensionEmailDetailRows(string $mode, array $form): array
    {
        $months = filled($form['months'] ?? null) ? (int) $form['months'] : 0;

        return [
            ['label' => 'Extension type', 'value' => match ($mode) {
                'deputation' => 'Deputation extension',
                'contract' => 'Contract extension',
                'short_term' => 'Short Term extension',
                default => ucfirst(str_replace('_', ' ', $mode)),
            }],
            ['label' => 'Start Date', 'value' => (string) (($form['startDate'] ?? null) ?: '—')],
            ['label' => 'Months', 'value' => $months > 0 ? (string) $months : '—'],
            ['label' => 'End Date', 'value' => (string) (($form['endDate'] ?? null) ?: '—')],
        ];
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
            'initialDeputationPeriodMonths' => $employee->initialDeputationPeriodMonths
                ? (string) $employee->initialDeputationPeriodMonths
                : '36',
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
        $this->employmentTypeChangeForm['initialDeputationPeriodMonths'] = '';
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
            $this->employmentTypeChangeForm['initialDeputationPeriodMonths'] = '36';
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

    public function updatedEmploymentTypeChangeForminitialDeputationPeriodMonths(): void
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
            if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
                $rules['employmentTypeChangeForm.projectId'] = ['required', 'integer', 'exists:hrms_projects,id'];
            }
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.resourcePersonTermDays'] = ['required', 'integer', 'min:1', 'max:365'];
            if (HrmsEmployeeForm::usesProjectDesignations($typeId)) {
                $rules['employmentTypeChangeForm.projectId'] = ['required', 'integer', 'exists:hrms_projects,id'];
            }
        }

        if (HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.governmentServiceEntryDate'] = ['nullable', 'date'];
            $rules['employmentTypeChangeForm.quotaId'] = ['nullable', 'integer', 'exists:hrms_quotas,id'];
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.payScaleGrade'] = ['required', 'string', 'max:50'];
            $rules['employmentTypeChangeForm.initialDeputationPeriodMonths'] = ['required', 'integer', 'min:1', 'max:60'];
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
            'joiningDate' => $this->employmentTypeChangeForm['joiningDate'] ?? null,
            'governmentServiceEntryDate' => $this->employmentTypeChangeForm['governmentServiceEntryDate'] ?? null,
            'quotaId' => filled($this->employmentTypeChangeForm['quotaId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['quotaId']
                : null,
            'dateOfRetirement' => $this->parsePostingDateInput($this->employmentTypeChangeForm['dateOfRetirement'] ?? null),
            'previousDepartmentName' => trim((string) ($this->employmentTypeChangeForm['previousDepartmentName'] ?? '')) ?: null,
            'previousDesignationWithBps' => trim((string) ($this->employmentTypeChangeForm['previousDesignationWithBps'] ?? '')) ?: null,
            'initialDeputationPeriodMonths' => filled($this->employmentTypeChangeForm['initialDeputationPeriodMonths'] ?? null)
                ? (int) $this->employmentTypeChangeForm['initialDeputationPeriodMonths']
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

        app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm(
            $employee->refresh(),
            array_merge($payload, [
                'payScaleGrade' => filled($this->employmentTypeChangeForm['payScaleGrade'] ?? null)
                    ? trim((string) $this->employmentTypeChangeForm['payScaleGrade'])
                    : null,
            ]),
        );

        HrmsEmployeeExtensionWriter::recordInitialTerm($employee, [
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
            'initialDeputationPeriodMonths' => $this->employmentTypeChangeForm['initialDeputationPeriodMonths'] ?? null,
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
            // Still load documents onto the page record for the create-only View accordion.
            $employee = HrmsEmployee::query()
                ->with(['documents' => fn ($query) => $query->orderByDesc('createdAt')->orderByDesc('id')])
                ->find($this->actionEmployeeId);
            if ($employee) {
                $this->syncActionRelationOnRecord('documents', $employee->documents);
            }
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

        if ($employee) {
            $this->syncActionRelationOnRecord('documents', $employee->documents);
        }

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

        $this->existingDocumentReplacementFiles = [];
        foreach ($this->existingDocuments as $document) {
            $id = (int) ($document['id'] ?? 0);
            if ($id > 0) {
                $this->existingDocumentReplacementFiles[$id] = null;
            }
        }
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

        $updated = $this->persistExistingDocumentEdits($employee);
        $stored = 0;
        $pending = method_exists($this, 'buildPendingDocumentsFromUploads')
            ? $this->buildPendingDocumentsFromUploads()
            : [];

        if ($pending !== []) {
            $stored = HrmsEmployeeDocumentStorage::storePendingForEmployee($employee, $pending);
            if ($stored < 1) {
                $this->setEmployeeActionAlert('error', __('Document upload failed. Please choose the file again and save.'));

                return;
            }
        }

        $hasExisting = collect($this->existingDocuments ?? [])->isNotEmpty();
        if ($updated < 1 && $stored < 1 && ! $hasExisting) {
            $this->setEmployeeActionAlert('error', __('Add or update at least one document, then save again.'));

            return;
        }

        if (method_exists($this, 'clearPendingDocumentUploads')) {
            $this->clearPendingDocumentUploads();
        }

        $this->reloadExistingDocuments();
        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert(
            'success',
            $stored > 0 && $updated > 0
                ? __('Documents saved successfully.')
                : ($stored > 0
                    ? __('Documents uploaded successfully.')
                    : __('Documents updated successfully.'))
        );
    }

    /**
     * Persist type edits and optional file replacements for already-saved documents.
     */
    protected function persistExistingDocumentEdits(HrmsEmployee $employee): int
    {
        $changed = 0;
        $employeeId = (int) $employee->getKey();

        foreach ($this->existingDocuments ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $document = HrmsEmployeeDocument::query()
                ->whereKey($id)
                ->where('employeeId', $employeeId)
                ->first();

            if ($document === null) {
                continue;
            }

            $type = trim((string) ($row['documentType'] ?? ''));
            if ($type === '') {
                continue;
            }

            if ($type !== trim((string) ($document->documentType ?? ''))) {
                $document->update(['documentType' => $type]);
                $changed++;
            }

            $replacement = $this->existingDocumentReplacementFiles[$id]
                ?? $this->existingDocumentReplacementFiles[(string) $id]
                ?? null;

            if ($replacement !== null && HrmsEmployeeDocumentStorage::replaceDocumentFile($document, $replacement)) {
                $changed++;
            }
        }

        return $changed;
    }

    protected function initializeEducationForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'educations.qualification',
                'educations.specializations',
                'educations.technicalQualifications',
            ])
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
        ];

        $this->hydrateEducationDetailRowsFromRecord(
            $latest,
            $prefill ? $employee : null
        );

        $selectedQualificationId = filled($this->educationForm['qualificationId'] ?? null)
            ? (int) $this->educationForm['qualificationId']
            : null;

        // Always from hrms_qualifications (not hrms_employee_educations).
        $this->qualificationOptions = HrmsQualification::optionsForSelect($selectedQualificationId);

        $this->existingEducations = ($prefill && $employee)
            ? $employee->educations
                ->sortByDesc('id')
                ->values()
                ->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'qualification' => (string) ($row->qualification?->name ?: '—'),
                    'degreeName' => (string) ($row->degreeName ?: '—'),
                    'specialization' => (string) ($row->specializationLabel() ?: '—'),
                    'technicalQualification' => (string) ($row->technicalQualificationLabel() ?: '—'),
                ])
                ->all()
            : [];

        $this->activeEmployeeActionModal = 'education';
    }

    /**
     * Prefill specialization / technical qualification repeaters from an education
     * record (or legacy employee snapshot columns when no child rows exist yet).
     */
    protected function hydrateEducationDetailRowsFromRecord(
        ?HrmsEmployeeEducation $education,
        ?HrmsEmployee $legacyEmployee = null
    ): void {
        $this->educationSpecializationRows = [];
        $this->educationTechnicalQualificationRows = [];

        $specializationNames = [];
        if ($education !== null && $education->relationLoaded('specializations') && $education->specializations->isNotEmpty()) {
            $specializationNames = $education->specializations
                ->map(fn ($row): string => trim((string) ($row->name ?? '')))
                ->filter(fn (string $name): bool => $name !== '')
                ->values()
                ->all();
        } elseif (filled($education?->specialization)) {
            $specializationNames = [trim((string) $education->specialization)];
        } elseif (filled($legacyEmployee?->specialization)) {
            $specializationNames = [trim((string) $legacyEmployee->specialization)];
        }

        foreach ($specializationNames as $name) {
            $this->educationSpecializationRows[$this->newEducationDetailRowKey('es')] = ['name' => $name];
        }
        if ($this->educationSpecializationRows === []) {
            $this->addEducationSpecializationRow();
        }

        $technicalNames = [];
        if ($education !== null && $education->relationLoaded('technicalQualifications') && $education->technicalQualifications->isNotEmpty()) {
            $technicalNames = $education->technicalQualifications
                ->map(fn ($row): string => trim((string) ($row->name ?? '')))
                ->filter(fn (string $name): bool => $name !== '')
                ->values()
                ->all();
        } elseif (filled($education?->technicalQualification)) {
            $technicalNames = [trim((string) $education->technicalQualification)];
        } elseif (filled($legacyEmployee?->technicalQualification)) {
            $technicalNames = [trim((string) $legacyEmployee->technicalQualification)];
        }

        foreach ($technicalNames as $name) {
            $this->educationTechnicalQualificationRows[$this->newEducationDetailRowKey('et')] = ['name' => $name];
        }
        if ($this->educationTechnicalQualificationRows === []) {
            $this->addEducationTechnicalQualificationRow();
        }
    }

    protected function newEducationDetailRowKey(string $prefix): string
    {
        return $prefix.'_'.Str::lower(Str::random(8));
    }

    public function addEducationSpecializationRow(): void
    {
        $this->educationSpecializationRows[$this->newEducationDetailRowKey('es')] = ['name' => ''];
    }

    public function removeEducationSpecializationRow(string $key): void
    {
        unset($this->educationSpecializationRows[$key]);
        if ($this->educationSpecializationRows === []) {
            $this->addEducationSpecializationRow();
        }
    }

    public function addEducationTechnicalQualificationRow(): void
    {
        $this->educationTechnicalQualificationRows[$this->newEducationDetailRowKey('et')] = ['name' => ''];
    }

    public function removeEducationTechnicalQualificationRow(string $key): void
    {
        unset($this->educationTechnicalQualificationRows[$key]);
        if ($this->educationTechnicalQualificationRows === []) {
            $this->addEducationTechnicalQualificationRow();
        }
    }

    /**
     * @return list<string>
     */
    protected function filledEducationDetailNames(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return array_values($names);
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

        foreach (['qualificationId', 'degreeName'] as $field) {
            if (($this->educationForm[$field] ?? null) === '') {
                $this->educationForm[$field] = null;
            }
        }

        $validated = $this->validate([
            'educationForm.qualificationId' => ['required', 'integer', 'exists:hrms_qualifications,id'],
            'educationForm.degreeName' => ['required', 'string', 'max:255'],
            'educationSpecializationRows' => ['array'],
            'educationSpecializationRows.*.name' => ['nullable', 'string', 'max:255'],
            'educationTechnicalQualificationRows' => ['array'],
            'educationTechnicalQualificationRows.*.name' => ['nullable', 'string', 'max:500'],
        ]);

        $form = $validated['educationForm'];
        $specializationNames = $this->filledEducationDetailNames(
            $validated['educationSpecializationRows'] ?? $this->educationSpecializationRows
        );
        $technicalNames = $this->filledEducationDetailNames(
            $validated['educationTechnicalQualificationRows'] ?? $this->educationTechnicalQualificationRows
        );

        $record = null;
        if ($this->editingEducationId) {
            $record = HrmsEmployeeEducation::query()
                ->whereKey($this->editingEducationId)
                ->where('employeeId', (int) $employee->getKey())
                ->first();
        }
        $wasUpdate = $record !== null;

        // Snapshot columns stay as joined labels for reports/filters that still read them.
        $specializationSnapshot = $specializationNames !== [] ? implode(', ', $specializationNames) : null;
        $technicalSnapshot = $technicalNames !== [] ? implode(', ', $technicalNames) : null;

        $attributes = [
            'qualificationId' => filled($form['qualificationId'] ?? null) ? (int) $form['qualificationId'] : null,
            'degreeName' => $form['degreeName'] ?: null,
            'specialization' => $specializationSnapshot,
            'technicalQualification' => $technicalSnapshot,
        ];

        DB::transaction(function () use ($employee, &$record, $attributes, $specializationNames, $technicalNames): void {
            if ($record) {
                $record->update($attributes);
            } else {
                $record = HrmsEmployeeEducation::query()->create(array_merge(
                    ['employeeId' => (int) $employee->getKey()],
                    $attributes,
                ));
            }

            $this->syncEducationSpecializationRows($record, $specializationNames);
            $this->syncEducationTechnicalQualificationRows($record, $technicalNames);

            // Keep employee snapshot columns in sync for reports/filters that still read them.
            $employee->qualificationId = filled($attributes['qualificationId'] ?? null)
                ? (int) $attributes['qualificationId']
                : $employee->qualificationId;
            $employee->degreeName = $attributes['degreeName'] ?: $employee->degreeName;
            $employee->specialization = $attributes['specialization'] ?: $employee->specialization;
            $employee->technicalQualification = $attributes['technicalQualification'] ?: $employee->technicalQualification;
            $employee->save();
        });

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

    /**
     * @param  list<string>  $names
     */
    protected function syncEducationSpecializationRows(HrmsEmployeeEducation $education, array $names): void
    {
        $education->specializations()->delete();

        foreach (array_values($names) as $index => $name) {
            HrmsEmployeeEducationSpecialization::query()->create([
                'educationId' => (int) $education->getKey(),
                'name' => $name,
                'sortOrder' => $index,
            ]);
        }
    }

    /**
     * @param  list<string>  $names
     */
    protected function syncEducationTechnicalQualificationRows(HrmsEmployeeEducation $education, array $names): void
    {
        $education->technicalQualifications()->delete();

        foreach (array_values($names) as $index => $name) {
            HrmsEmployeeEducationTechnicalQualification::query()->create([
                'educationId' => (int) $education->getKey(),
                'name' => $name,
                'sortOrder' => $index,
            ]);
        }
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
        if ($employee) {
            $this->syncActionRelationOnRecord('serviceRecords', $employee->serviceRecords);
        }
        if ($this->shouldPrefillActionFormsFromExistingRecords() && $employee && method_exists($this, 'hydrateServiceRecordsFromEmployee')) {
            $this->hydrateServiceRecordsFromEmployee($employee);
        } else {
            // More create-only: leave empty so the dashed �No � yet� state shows (Documents pattern).
            // User adds the first row via �Add More�.
            $this->serviceRecordRows = [];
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
        $employee = HrmsEmployee::query()
            ->with(['deathCases' => fn ($q) => $q->with('deathCause')->orderByDesc('dateOfDeath')->orderByDesc('id')])
            ->find($this->actionEmployeeId);

        if ($employee) {
            $this->syncActionRelationOnRecord('deathCases', $employee->deathCases);
        }

        $existing = $this->shouldPrefillActionFormsFromExistingRecords()
            ? $employee?->deathCases->sortByDesc('id')->first()
            : null;

        $this->deathCaseFormEpoch++;
        $this->editingDeathCaseId = $existing ? (int) $existing->id : null;
        $this->deathCaseExistingDocumentPath = $existing?->documentPath;

        $this->deathCaseForm = [
            'dateOfDeath' => $existing?->dateOfDeath?->format('d-m-Y') ?: '',
            'placeOfDeath' => (string) ($existing?->placeOfDeath ?: ''),
            // Create-only / new: leave blank so �Select Death Cause� shows.
            'deathCauseId' => filled($existing?->deathCauseId) ? (string) $existing->deathCauseId : '',
            'deathCertificateNo' => (string) ($existing?->deathCertificateNo ?: ''),
            'intimationDate' => $existing?->intimationDate?->format('d-m-Y') ?: '',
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
            'deathCaseForm.deathCauseId' => ['required', 'integer', 'in:'.implode(',', HrmsDeathCaseOptions::activeCauseIds())],
            'deathCaseForm.deathCertificateNo' => ['nullable', 'string', 'max:100'],
            'deathCaseForm.intimationDate' => ['nullable', 'date'],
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
                'deathCauseId' => (int) $form['deathCauseId'],
                'deathCertificateNo' => $form['deathCertificateNo'] ?: null,
                'intimationDate' => $form['intimationDate'] ?: null,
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

    protected function initializeDeputationForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'designation',
                'deputationOuts',
            ])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)) {
            $this->setEmployeeActionAlert('error', __('Deputation Out actions are only available for Regular employees.'));

            return;
        }

        $this->deputationFormEpoch++;

        $formData = is_array($this->data ?? null) ? $this->data : [];

        $employeePayScale = HrmsPayScaleGrades::normalize(
            (string) ($employee->resolvedPayScaleGrade() ?? '')
        ) ?? '';
        $employeeDesignation = trim((string) ($employee->designation?->name ?? ''));
        $parentOffice = trim((string) ($formData['previousDepartmentName'] ?? $employee->previousDepartmentName ?? ''));
        $retirementDate = HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth)
            ?? $employee->dateOfRetirement;
        $fileNumber = trim((string) ($formData['deputationFileNo'] ?? $employee->deputationFileNo ?? ''));

        // Snapshot context only — claim rows live in $deputationRows (Training pattern).
        $this->deputationForm = [
            'info' => [
                'parentOffice' => $parentOffice,
                'designation' => $employeeDesignation,
                'payScale' => $employeePayScale,
                'dateOfRetirement' => $this->formatPostingDateForForm($retirementDate),
                'fileNumber' => $fileNumber,
            ],
        ];

        $this->syncActionRelationOnRecord('deputationOuts', $employee->deputationOuts);

        if (method_exists($this, 'hydrateDeputationOutsFromEmployee')) {
            if ($this->shouldPrefillActionFormsFromExistingRecords()) {
                // Edit: only existing records (no blank seed — empty matches View).
                $this->hydrateDeputationOutsFromEmployee($employee);
            } else {
                // More create-only: leave empty so the dashed empty state shows.
                $this->deputationRows = [];
            }
        }

        $this->activeEmployeeActionModal = 'deputation';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function saveDeputationAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record Deputation Out actions.'));

            return;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)) {
            $this->setEmployeeActionAlert('error', __('Deputation Out actions are only available for Regular employees.'));

            return;
        }

        if (method_exists($this, 'validateDeputationRows')) {
            $this->validateDeputationRows();
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $endedCurrentPosting = false;
        $createdStarts = [];
        $savedCount = count($this->deputationRows ?? []);

        DB::transaction(function () use ($employee, &$endedCurrentPosting, &$createdStarts): void {
            $sync = method_exists($this, 'syncDeputationOutsForEmployee')
                ? $this->syncDeputationOutsForEmployee($employee)
                : ['keptIds' => [], 'createdStarts' => []];

            $createdStarts = $sync['createdStarts'] ?? [];

            // End current posting once, using the earliest new deputation start date.
            $starts = array_values(array_filter($createdStarts));
            sort($starts);
            if ($starts !== []) {
                $endedCurrentPosting = $this->endCurrentPostingOnDeputationStart($employee, $starts[0]);
            }
        });

        // Edit: reload full set. Create-only More: leave form empty (refresh after alert).
        if ($this->shouldPrefillActionFormsFromExistingRecords() && method_exists($this, 'hydrateDeputationOutsFromEmployee')) {
            $employee->unsetRelation('deputationOuts');
            $this->hydrateDeputationOutsFromEmployee($employee->load('deputationOuts'));
        }

        if ($this->employeeModulesInline) {
            $this->initializeDeputationForm();
            $this->activeEmployeeActionModal = null;
            if (property_exists($this, 'readyModules') && is_array($this->readyModules)) {
                $this->readyModules['deputation'] = true;
            }
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->notifyEmployeeAction($employee, HrmsEmailActivityType::DEPUTATION, [
            ['label' => 'Records saved', 'value' => (string) $savedCount],
        ]);

        $successMessage = $endedCurrentPosting
            ? __('Deputation Out saved for :name. Current posting ended on the Deputation Out start date.', ['name' => $employee->full_name])
            : __('Deputation Out saved for :name.', ['name' => $employee->full_name]);
        $this->setEmployeeActionAlert('success', $successMessage);
        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * End the employee's current posting on the deputation start date (isCurrent=false, dateTo=start).
     * Returns true when a current posting was updated.
     */
    protected function endCurrentPostingOnDeputationStart(HrmsEmployee $employee, string $deputationStartDate): bool
    {
        $start = null;
        try {
            $start = Carbon::parse($deputationStartDate)->toDateString();
        } catch (\Throwable) {
            $start = null;
        }

        if ($start === null) {
            return false;
        }

        $current = HrmsEmployeePosting::query()
            ->where('employeeId', (int) $employee->getKey())
            ->where('isCurrent', true)
            ->orderByDesc('id')
            ->first();

        if (! $current) {
            return false;
        }

        $existingTo = null;
        if (filled($current->dateTo)) {
            try {
                $existingTo = Carbon::parse($current->dateTo)->toDateString();
            } catch (\Throwable) {
                $existingTo = null;
            }
        }

        // Open posting, or one that extends past deputation start ? end on start date.
        if ($existingTo === null || Carbon::parse($existingTo)->gt(Carbon::parse($start))) {
            $current->dateTo = $start;
        }

        $current->isCurrent = false;
        $current->save();

        return true;
    }

    protected function deputationDuplicateExists(
        int $employeeId,
        string $designation,
        string $startDate,
        string $endDate,
    ): bool {
        $designation = trim($designation);
        if ($designation === '' || $startDate === '' || $endDate === '') {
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

        $startDate = $normalizeDate($startDate);
        $endDate = $normalizeDate($endDate);

        if ($startDate === null || $endDate === null) {
            return false;
        }

        return HrmsDeputationOut::query()
            ->where('employeeId', $employeeId)
            ->where('designation', $designation)
            ->get()
            ->contains(function (HrmsDeputationOut $row) use (
                $startDate,
                $endDate,
                $normalizeDate,
            ): bool {
                return $normalizeDate($row->startDate) === $startDate
                    && $normalizeDate($row->endDate) === $endDate;
            });
    }

    protected function initializeTrainingForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['trainings' => fn ($q) => $q->orderByDesc('dateFrom')->orderByDesc('id')])
            ->find($this->actionEmployeeId);

        $this->trainingForm = [];
        $this->existingTrainings = [];

        if ($employee) {
            $this->syncActionRelationOnRecord('trainings', $employee->trainings);
        }

        if ($employee && method_exists($this, 'hydrateTrainingsFromEmployee')) {
            if ($this->shouldPrefillActionFormsFromExistingRecords()) {
                // Edit: only existing trainings (no blank seed — empty matches View).
                $this->hydrateTrainingsFromEmployee($employee);
            } else {
                // More create-only: leave empty so the dashed �No � yet� state shows.
                $this->trainingRows = [];
            }
        }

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

        if (method_exists($this, 'validateTrainingRows')) {
            $this->validateTrainingRows();
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        if (method_exists($this, 'syncTrainingsForEmployee')) {
            $this->syncTrainingsForEmployee($employee);
        }

        // Edit: reload full set. Create-only More: leave form empty (refresh after alert).
        if ($this->shouldPrefillActionFormsFromExistingRecords() && method_exists($this, 'hydrateTrainingsFromEmployee')) {
            $employee->unsetRelation('trainings');
            $this->hydrateTrainingsFromEmployee($employee->load('trainings'));
        }

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Trainings saved for :name.', ['name' => $employee->full_name]));
        $this->dispatch('hrms-flatpickr-refresh');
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
        $this->actionEmployeeLabel = trim($employee->full_name);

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

        // More → dedicated module page: full reload after success (fresh View Records + banner).
        // Does not apply to Edit Employee (no $module) or error/warning alerts (stay on page).
        if ($type === 'success' && $this->isDedicatedEmployeeModulePage()) {
            $this->redirectDedicatedModulePageWithSuccess($message);

            return;
        }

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
            // Cascade skipRender must not block the success remorph (alert + reset create form).
            $this->ensureComponentWillRender();
            $this->refreshEmployeeModulesAfterAction();
            $this->ensureComponentWillRender();
        }

        if ($this->employeeModulesInline) {
            $this->activeEmployeeActionModal = null;
        }
    }
}
