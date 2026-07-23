<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployeeAppointmentPeriod;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDeathCase;
use App\Models\HrmsEmployeeDocument;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeTraining;
use App\Models\HrmsEmployeeTransfer;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPositionProject;
use App\Models\HrmsQualification;
use App\Models\HrmsQuota;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Support\Hrms;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsDeathCaseOptions;
use App\Support\HrmsDisciplinaryPenalties;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeEmploymentTypeChange;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeTypeTerms;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsMedicalReimbursementOptions;
use App\Support\HrmsOfficeScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\HrmsPostingChargeTypes;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsEmployeeTransferPlacement;
use App\Support\HrmsEmployeeRecordStorage;
use App\Support\HrmsOrganogram;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

trait ManagesHrmsEmployeeActionModals
{
    public ?int $actionEmployeeId = null;

    public string $actionEmployeeLabel = '';

    public ?string $activeEmployeeActionModal = null;

    public ?string $employeeActionNotice = null;

    /** @var array<string, mixed> */
    public array $postingForm = [];

    /** @var array<string, mixed> */
    public array $disciplinaryForm = [];

    /** @var array<string, mixed> */
    public array $transferForm = [];

    /** @var array<string, mixed> */
    public array $deputationForm = [];

    /** @var array<string, mixed> */
    public array $trainingForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingTrainings = [];

    /** @var list<array<string, mixed>> */
    public array $existingDisciplinaryActions = [];

    /** @var array<string, mixed> */
    public array $houseRequisitionForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingHouseRequisitions = [];

    /** @var array<string, mixed> */
    public array $medicalReimbursementForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingMedicalReimbursements = [];

    /** @var array<string, mixed> */
    public array $extensionForm = [];

    /** @var array<string, mixed> */
    public array $employmentTypeChangeForm = [];

    /** @var array<string, mixed> */
    public array $documentsForm = [];

    /** @var array<int, string> */
    public array $qualificationOptions = [];

    /** @var array<string, mixed> */
    public array $deathCaseForm = [];

    /** @var list<array<string, mixed>> */
    public array $existingDeathCases = [];

    public mixed $disciplinaryDocumentFile = null;

    public mixed $deathCaseDocumentFile = null;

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
            'deputation' => $this->initializeDeputationForm(),
            'education_training' => $this->initializeTrainingForm(),
            'house_requisition' => $this->initializeHouseRequisitionForm(),
            'medical_reimbursement' => $this->initializeMedicalReimbursementForm(),
            'extension' => $this->initializeExtensionForm(),
            'documents' => $this->initializeDocumentsForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'death_case' => $this->initializeDeathCaseForm(),
            'employment_type_change' => $this->initializeEmploymentTypeChangeForm(),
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
        $this->actionEmployeeId = null;
        $this->actionEmployeeLabel = '';
        $this->activeEmployeeActionModal = null;
        $this->employeeActionNotice = null;
        $this->postingForm = [];
        $this->disciplinaryForm = [];
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->trainingForm = [];
        $this->existingTrainings = [];
        $this->existingDisciplinaryActions = [];
        $this->houseRequisitionForm = [];
        $this->existingHouseRequisitions = [];
        $this->medicalReimbursementForm = [];
        $this->existingMedicalReimbursements = [];
        $this->extensionForm = [];
        $this->employmentTypeChangeForm = [];
        $this->documentsForm = [];
        $this->qualificationOptions = [];
        $this->serviceRecordRows = [];
        $this->pendingDocumentTypes = [];
        $this->pendingDocumentFiles = [];
        $this->deathCaseForm = [];
        $this->existingDeathCases = [];
        $this->disciplinaryDocumentFile = null;
        $this->deathCaseDocumentFile = null;
    }

    protected function resetEmployeeActionForms(): void
    {
        $this->postingForm = [];
        $this->disciplinaryForm = [];
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->trainingForm = [];
        $this->existingTrainings = [];
        $this->existingDisciplinaryActions = [];
        $this->houseRequisitionForm = [];
        $this->existingHouseRequisitions = [];
        $this->medicalReimbursementForm = [];
        $this->existingMedicalReimbursements = [];
        $this->extensionForm = [];
        $this->employmentTypeChangeForm = [];
        $this->documentsForm = [];
        $this->qualificationOptions = [];
        $this->deathCaseForm = [];
        $this->existingDeathCases = [];
        if (property_exists($this, 'serviceRecordRows')) {
            $this->serviceRecordRows = [];
        }
        if (method_exists($this, 'clearPendingDocumentUploads')) {
            $this->clearPendingDocumentUploads();
        }
        $this->disciplinaryDocumentFile = null;
        $this->deathCaseDocumentFile = null;
    }

    protected function initializePostingForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['employeeType', 'currentPosting', 'designation', 'payScale'])
            ->find($this->actionEmployeeId);

        $current = $employee?->currentPosting;
        $terms = $employee
            ? HrmsEmployeeTypeTerms::resolveForEmployee($employee)
            : ['duration' => null, 'dateOfRetirement' => null];

        $officeScope = $current?->officeScope
            ?: $this->inferOfficeScopeFromEmployee($employee)
            ?: HrmsOfficeScope::HEAD_OFFICE;

        $designationId = $current?->designationId ?: $employee?->designationId;
        $projectId = $employee?->positionProjectId
            ?: ($designationId
                ? HrmsDesignation::query()->whereKey((int) $designationId)->value('projectId')
                : null);

        $this->postingForm = [
            'employeeTypeId' => (string) ($employee?->employeeTypeId ?: ''),
            'employeeTypeName' => $this->formatPostingEmploymentTypeLabel($employee, $designationId ? (int) $designationId : null),
            'positionProjectId' => (string) ($projectId ?: ''),
            'officeScope' => $officeScope,
            'orgHeadId' => (string) ($current?->orgHeadId ?: $employee?->orgHeadId ?: HrmsOrganogram::headUnitId() ?: ''),
            'orgRegionalOfficeId' => (string) ($current?->orgRegionalOfficeId ?: $employee?->orgRegionalOfficeId ?: ''),
            'orgSubOfficeId' => (string) ($current?->orgSubOfficeId ?: $employee?->orgSubOfficeId ?: ''),
            'orgWingId' => (string) ($current?->orgWingId ?: $employee?->orgWingId ?: ''),
            'orgSectionId' => (string) ($current?->orgSectionId ?: $employee?->orgSectionId ?: ''),
            'orgSubSection1Id' => (string) ($current?->orgSubSection1Id ?: $employee?->orgSubSection1Id ?: ''),
            'orgSubSection2Id' => (string) ($current?->orgSubSection2Id ?: $employee?->orgSubSection2Id ?: ''),
            'designationId' => (string) ($designationId ?: ''),
            'dateFrom' => $this->formatPostingDateForForm($current?->dateFrom ?? $employee?->joiningDate),
            'dateTo' => $this->formatPostingDateForForm($current?->dateTo),
            'duration' => $current?->duration ?: '',
            'timeScaleEnabled' => (bool) ($current?->timeScaleEnabled ?? false),
            'timeScaleBps' => filled($current?->timeScaleBps) ? (string) $current->timeScaleBps : '',
            'timeScaleDate' => $this->formatPostingDateForForm($current?->timeScaleDate),
            'chargeType' => $current?->chargeType ?: '',
            'chargeDesignationId' => (string) ($current?->chargeDesignationId ?: ''),
            'chargePeriod' => $current?->chargePeriod ?: '',
            'chargePeriodFrom' => $this->formatPostingDateForForm($current?->chargePeriodFrom),
            'chargePeriodTo' => $this->formatPostingDateForForm($current?->chargePeriodTo),
            'chargeDuration' => $current?->chargeDuration ?: '',
            'durationRemaining' => $terms['duration'] ?? '',
            'endDate' => $this->formatPostingDateForForm($terms['dateOfRetirement'] ?? null),
            'remarks' => $current?->remarks ?: '',
        ];

        $this->syncPostingOrgCascadeToSelectedRole();
        $this->recalculatePostingDuration();
        $this->activeEmployeeActionModal = 'posting';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedPostingFormPositionProjectId(): void
    {
        $this->postingForm['designationId'] = '';
        $this->resetPostingTimeScaleFields();
    }

    public function updatedPostingFormDesignationId(): void
    {
        if (! $this->postingSelectedDesignationAllowsTimeScale()) {
            $this->resetPostingTimeScaleFields();
        }

        $this->syncPostingOrgCascadeToSelectedRole();
        $this->refreshPostingEmploymentTypeLabel();
    }

    public function updatedPostingFormTimeScaleEnabled(): void
    {
        if (! ($this->postingForm['timeScaleEnabled'] ?? false)) {
            $this->postingForm['timeScaleBps'] = '';
            $this->postingForm['timeScaleDate'] = '';
        }
    }

    public function updatedPostingFormOfficeScope(): void
    {
        $this->postingForm['orgRegionalOfficeId'] = '';
        $this->postingForm['orgSubOfficeId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->recalculatePostingDuration();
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
        $this->postingForm['orgSubOfficeId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedPostingFormOrgSubOfficeId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedPostingFormOrgWingId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
    }

    public function updatedPostingFormOrgSectionId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    }

    public function updatedPostingFormOrgSubSection1Id(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    }

    public function updatedPostingFormOrgSubSection2Id(): void
    {
        // Keep designation; organogram depth is driven by selected role/designation.
    }

    public function updatedPostingFormDateFrom(): void
    {
        $this->recalculatePostingDuration();
    }

    public function updatedPostingFormDateTo(): void
    {
        $this->recalculatePostingDuration();
    }

    public function updatedPostingFormChargePeriodFrom(): void
    {
        $this->recalculateChargeDuration();
    }

    public function updatedPostingFormChargePeriodTo(): void
    {
        $this->recalculateChargeDuration();
    }

    public function updatedPostingFormChargeType(): void
    {
        $this->syncPostingChargePosition();
    }

    public function updatedPostingFormChargePeriod(): void
    {
        $period = $this->postingForm['chargePeriod'] ?? null;
        $from = $this->parsePostingDateInput($this->postingForm['chargePeriodFrom'] ?? null);
        $end = HrmsPostingChargeTypes::periodEndDate(is_string($period) ? $period : null, $from);
        if ($end) {
            $this->postingForm['chargePeriodTo'] = $end->format('d-m-Y');
        }
        $this->recalculateChargeDuration();
    }

    protected function syncPostingChargePosition(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $chargeType = $this->postingForm['chargeType'] ?? null;
        if (! filled($chargeType)) {
            return;
        }

        $employee = HrmsEmployee::query()->with('designation')->find($this->actionEmployeeId);
        if (! $employee) {
            return;
        }

        $designation = HrmsPostingChargeTypes::resolvePositionDesignation($employee, (string) $chargeType);
        if ($designation) {
            $this->postingForm['chargeDesignationId'] = (string) $designation->getKey();
        }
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
            'positionProjectId',
            'officeScope',
            'orgHeadId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'orgSectionId',
            'orgSubSection1Id',
            'orgSubSection2Id',
            'designationId',
            'dateTo',
            'duration',
            'timeScaleBps',
            'timeScaleDate',
            'chargeType',
            'chargeDesignationId',
            'chargePeriod',
            'chargePeriodFrom',
            'chargePeriodTo',
            'chargeDuration',
            'remarks',
        ] as $field) {
            if (($this->postingForm[$field] ?? null) === '') {
                $this->postingForm[$field] = null;
            }
        }

        if (! filled($this->postingForm['officeScope'] ?? null)) {
            $this->postingForm['officeScope'] = HrmsOfficeScope::HEAD_OFFICE;
        }

        $isAdminPool = HrmsOfficeScope::isAdminPool($this->postingForm['officeScope'] ?? null);

        $this->postingForm['dateFrom'] = $this->parsePostingDateInput($this->postingForm['dateFrom'] ?? null);
        $this->postingForm['dateTo'] = $this->parsePostingDateInput($this->postingForm['dateTo'] ?? null);

        $this->postingForm['timeScaleDate'] = $this->parsePostingDateInput($this->postingForm['timeScaleDate'] ?? null);
        $this->postingForm['chargePeriodFrom'] = $this->parsePostingDateInput($this->postingForm['chargePeriodFrom'] ?? null);
        $this->postingForm['chargePeriodTo'] = $this->parsePostingDateInput($this->postingForm['chargePeriodTo'] ?? null);

        $validated = $this->validate([
            'postingForm.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'postingForm.positionProjectId' => ['nullable', 'integer', 'exists:hrms_position_projects,id'],
            'postingForm.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'postingForm.officeScope' => ['nullable', 'string', 'in:'.implode(',', HrmsOfficeScope::values())],
            'postingForm.orgRegionalOfficeId' => ['nullable', 'integer', 'exists:hrms_org_regional_offices,id'],
            'postingForm.orgSubOfficeId' => ['nullable', 'integer', 'exists:hrms_org_sub_offices,id'],
            'postingForm.orgWingId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_WING) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_wings,id',
            ],
            'postingForm.orgSectionId' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_sections,id',
            ],
            'postingForm.orgSubSection1Id' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_section_1,id',
            ],
            'postingForm.orgSubSection2Id' => [
                $this->postingOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_section_2,id',
            ],
            'postingForm.dateFrom' => ['required', 'date', 'before_or_equal:today'],
            'postingForm.dateTo' => ['nullable', 'date', 'after_or_equal:postingForm.dateFrom'],
            'postingForm.duration' => ['nullable', 'string', 'max:100'],
            'postingForm.timeScaleEnabled' => ['nullable', 'boolean'],
            'postingForm.timeScaleBps' => ['nullable', 'integer', 'min:1', 'max:22'],
            'postingForm.timeScaleDate' => ['nullable', 'date'],
            'postingForm.chargeType' => ['nullable', 'string', 'in:'.implode(',', HrmsPostingChargeTypes::values())],
            'postingForm.chargeDesignationId' => ['nullable', 'integer', 'exists:hrms_designations,id'],
            'postingForm.chargePeriod' => ['nullable', 'string', 'max:50'],
            'postingForm.chargePeriodFrom' => ['nullable', 'date'],
            'postingForm.chargePeriodTo' => ['nullable', 'date', 'after_or_equal:postingForm.chargePeriodFrom'],
            'postingForm.chargeDuration' => ['nullable', 'string', 'max:100'],
            'postingForm.remarks' => [$isAdminPool ? 'required' : 'nullable', 'string', 'max:5000'],
        ], [], [
            'postingForm.remarks' => __('Description'),
            'postingForm.dateFrom' => __('Joining Date / Period From'),
            'postingForm.dateTo' => __('Period To'),
        ]);

        $form = $validated['postingForm'];
        $designation = HrmsDesignation::query()->find((int) $form['designationId']);
        $chargeDesignation = filled($form['chargeDesignationId'] ?? null)
            ? HrmsDesignation::query()->find((int) $form['chargeDesignationId'])
            : null;
        $roleLevelCode = $this->resolvePostingRoleLevelCode($designation)
            ?: ($employee->roleLevelCode ?: null);

        $timeScaleEnabled = (bool) ($this->postingForm['timeScaleEnabled'] ?? false)
            && ($designation?->allowsTimeScale ?? false);

        $officeScope = (string) ($form['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        $orgHeadId = HrmsOrganogram::headUnitId();

        $placement = HrmsEmployeeOrgPlacement::normalizeForSave([
            'roleLevelCode' => $roleLevelCode,
            'officeScope' => $officeScope,
            'orgHeadId' => $orgHeadId,
            'orgRegionalOfficeId' => filled($form['orgRegionalOfficeId'] ?? null) ? (int) $form['orgRegionalOfficeId'] : null,
            'orgSubOfficeId' => filled($form['orgSubOfficeId'] ?? null) ? (int) $form['orgSubOfficeId'] : null,
            'orgWingId' => filled($form['orgWingId'] ?? null) ? (int) $form['orgWingId'] : null,
            'orgSectionId' => filled($form['orgSectionId'] ?? null) ? (int) $form['orgSectionId'] : null,
            'orgSubSection1Id' => filled($form['orgSubSection1Id'] ?? null) ? (int) $form['orgSubSection1Id'] : null,
            'orgSubSection2Id' => filled($form['orgSubSection2Id'] ?? null) ? (int) $form['orgSubSection2Id'] : null,
        ]);

        if ($isAdminPool) {
            $placement['orgRegionalOfficeId'] = null;
            $placement['orgSubOfficeId'] = null;
            $placement['orgWingId'] = null;
            $placement['orgSectionId'] = null;
            $placement['orgSubSection1Id'] = null;
            $placement['orgSubSection2Id'] = null;
        }

        $this->recalculatePostingDuration();
        $this->recalculateChargeDuration();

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
            $chargeDesignation,
            $timeScaleEnabled,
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

            HrmsEmployeePosting::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'positionId' => null,
                'officeScope' => $officeScope,
                'designationId' => $designation ? (int) $designation->getKey() : null,
                'orgHeadId' => $placement['orgHeadId'] ?? $orgHeadId,
                'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                'orgWingId' => $placement['orgWingId'] ?? null,
                'orgSectionId' => $placement['orgSectionId'] ?? null,
                'orgSubSection1Id' => $placement['orgSubSection1Id'] ?? null,
                'orgSubSection2Id' => $placement['orgSubSection2Id'] ?? null,
                'sanctionedDesignation' => $designation?->name,
                'workingAsDesignation' => $chargeDesignation?->name ?: $designation?->name,
                'dateFrom' => $form['dateFrom'] ?? null,
                'dateTo' => $form['dateTo'] ?: null,
                'duration' => $this->postingForm['duration'] ?: ($form['duration'] ?? null),
                'timeScaleEnabled' => $timeScaleEnabled,
                'timeScaleBps' => $timeScaleEnabled && filled($form['timeScaleBps'] ?? null) ? (int) $form['timeScaleBps'] : null,
                'timeScaleDate' => $timeScaleEnabled && filled($form['timeScaleDate'] ?? null) ? $form['timeScaleDate'] : null,
                'chargeType' => $form['chargeType'] ?: null,
                'chargeDesignationId' => filled($form['chargeDesignationId'] ?? null) ? (int) $form['chargeDesignationId'] : null,
                'chargePeriod' => $form['chargePeriod'] ?: null,
                'chargePeriodFrom' => $form['chargePeriodFrom'] ?: null,
                'chargePeriodTo' => $form['chargePeriodTo'] ?: null,
                'chargeDuration' => $this->postingForm['chargeDuration'] ?: ($form['chargeDuration'] ?? null),
                'remarks' => $form['remarks'] ?: null,
                'isCurrent' => true,
            ]);

            $employee->positionId = null;
            $employee->positionProjectId = filled($form['positionProjectId'] ?? null)
                ? (int) $form['positionProjectId']
                : ($designation?->projectId);
            if ($designation) {
                $employee->designationId = (int) $designation->getKey();
            }
            if (filled($roleLevelCode)) {
                $employee->roleLevelCode = $roleLevelCode;
            }
            $employee->orgHeadId = $placement['orgHeadId'] ?? $orgHeadId;
            $employee->orgRegionalOfficeId = $placement['orgRegionalOfficeId'] ?? null;
            $employee->orgSubOfficeId = $placement['orgSubOfficeId'] ?? null;
            $employee->orgWingId = $placement['orgWingId'] ?? null;
            $employee->orgSectionId = $placement['orgSectionId'] ?? null;
            $employee->orgSubSection1Id = $placement['orgSubSection1Id'] ?? null;
            $employee->orgSubSection2Id = $placement['orgSubSection2Id'] ?? null;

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
        });

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Posting details saved for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @return array<int, string>
     */
    public function postingOrgOptions(string $level): array
    {
        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->postingWingParentId();
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->postingForm[$parentField] ?? null))
                ? (int) $this->postingForm[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        return HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->postingRoleLevelCode()),
            $officeScope,
        );
    }

    public function postingRoleLevelCode(): ?string
    {
        $designationId = $this->postingForm['designationId'] ?? null;
        if (! filled($designationId)) {
            return null;
        }

        $designation = HrmsDesignation::query()->find((int) $designationId);

        return $this->resolvePostingRoleLevelCode($designation);
    }

    public function postingOrgLevelVisible(string $level): bool
    {
        if ($this->postingIsAdminPool()) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->postingRoleLevelCode(), $level);
    }

    public function postingOrgLevelRequired(string $level): bool
    {
        return $this->postingOrgLevelVisible($level);
    }

    protected function resolvePostingRoleLevelCode(?HrmsDesignation $designation): ?string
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
        $projectId = $usesProject ? ($this->postingForm['positionProjectId'] ?? null) : null;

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
        return $this->postingDurationUsesMonths() ? __('Duration (months)') : __('Duration (days)');
    }

    public function postingUsesProjectPositions(): bool
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;
        if (! filled($typeId)) {
            return false;
        }

        return HrmsEmployeeType::query()
            ->whereKey((int) $typeId)
            ->whereIn('code', ['contract', 'short_term_expert'])
            ->exists();
    }

    /**
     * @return array<int|string, string>
     */
    public function postingProjectOptions(): array
    {
        return HrmsPositionProject::query()
            ->active()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function postingSelectedDesignationAllowsTimeScale(): bool
    {
        $designationId = $this->postingForm['designationId'] ?? null;
        if (! filled($designationId)) {
            return false;
        }

        return (bool) HrmsDesignation::query()
            ->whereKey((int) $designationId)
            ->value('allowsTimeScale');
    }

    protected function resetPostingTimeScaleFields(): void
    {
        $this->postingForm['timeScaleEnabled'] = false;
        $this->postingForm['timeScaleBps'] = '';
        $this->postingForm['timeScaleDate'] = '';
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
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['employeeType', 'designation', 'payScale'])
            ->find($this->actionEmployeeId);

        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        $this->postingForm['employeeTypeName'] = $this->formatPostingEmploymentTypeLabel($employee, $designationId);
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

    protected function resolvePostingBpsLabel(?HrmsEmployee $employee, ?int $designationId = null): ?string
    {
        $candidates = [];

        if ($designationId) {
            $designation = HrmsDesignation::query()->find($designationId);
            if (filled($designation?->payScaleLabel)) {
                $candidates[] = (string) $designation->payScaleLabel;
            }
        }

        if (filled($employee?->designation?->payScaleLabel)) {
            $candidates[] = (string) $employee->designation->payScaleLabel;
        }

        if ($employee?->payScale) {
            if (filled($employee->payScale->label)) {
                $candidates[] = (string) $employee->payScale->label;
            } elseif (filled($employee->payScale->numericGrade)) {
                $candidates[] = 'BPS-'.$employee->payScale->numericGrade;
            }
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
            return HrmsOfficeScope::HEAD_OFFICE;
        }

        if (filled($employee->orgSubOfficeId)) {
            return HrmsOfficeScope::SUB_OFFICE;
        }

        if (filled($employee->orgRegionalOfficeId)) {
            return HrmsOfficeScope::REGIONAL_OFFICE;
        }

        return HrmsOfficeScope::HEAD_OFFICE;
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

    protected function recalculateChargeDuration(): void
    {
        $from = $this->parsePostingDateInput($this->postingForm['chargePeriodFrom'] ?? null);
        $to = $this->parsePostingDateInput($this->postingForm['chargePeriodTo'] ?? null);

        if (! filled($from) || ! filled($to)) {
            return;
        }

        try {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->startOfDay();
            if ($end->lt($start)) {
                return;
            }

            $this->postingForm['chargeDuration'] = $this->formatInclusiveDuration($start, $end);
        } catch (\Throwable) {
            // Keep existing charge duration on parse errors.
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
        $days = $start->diffInDays($end) + 1;

        if ($days < 30) {
            return $days.' day'.($days === 1 ? '' : 's');
        }

        $months = (int) $start->diffInMonths($end);
        $remDays = (int) $start->copy()->addMonths($months)->diffInDays($end);

        if ($months > 0 && $remDays === 0) {
            return $months.' month'.($months === 1 ? '' : 's');
        }

        if ($months >= 12) {
            $years = intdiv($months, 12);
            $extraMonths = $months % 12;
            $parts = [$years.' year'.($years === 1 ? '' : 's')];
            if ($extraMonths > 0) {
                $parts[] = $extraMonths.' month'.($extraMonths === 1 ? '' : 's');
            }

            return implode(' ', $parts);
        }

        return $months.' month'.($months === 1 ? '' : 's')
            .($remDays > 0 ? ' '.$remDays.' day'.($remDays === 1 ? '' : 's') : '');
    }

    protected function initializeDisciplinaryForm(): void
    {
        $employee = HrmsEmployee::query()->with('disciplinaryActions')->find($this->actionEmployeeId);

        $this->disciplinaryForm = [
            'penaltyType' => HrmsDisciplinaryPenalties::TYPE_MINOR,
            'penalty' => '',
            'dateOfPenalty' => now()->format('Y-m-d'),
            'authority' => '',
            'remarks' => '',
        ];
        $this->disciplinaryDocumentFile = null;

        $this->existingDisciplinaryActions = $employee
            ? $employee->disciplinaryActions
                ->map(fn (HrmsEmployeeDisciplinaryAction $row): array => [
                    'id' => (int) $row->id,
                    'penaltyType' => HrmsDisciplinaryPenalties::typeLabel(
                        in_array($row->severity, [HrmsDisciplinaryPenalties::TYPE_MAJOR, HrmsDisciplinaryPenalties::TYPE_MINOR], true)
                            ? $row->severity
                            : null
                    ),
                    'penalty' => HrmsDisciplinaryPenalties::penaltyLabel($row->actionType),
                    'dateOfPenalty' => $row->actionDate?->format('d-m-Y') ?: '—',
                    'authority' => (string) ($row->authority ?: '—'),
                    'remarks' => (string) ($row->remarks ?: '—'),
                ])
                ->values()
                ->all()
            : [];

        $this->activeEmployeeActionModal = 'disciplinary';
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
        if ($this->actionEmployeeId === null) {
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

        $validated = $this->validate([
            'disciplinaryForm.penaltyType' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsDisciplinaryPenalties::typeOptions()))],
            'disciplinaryForm.penalty' => ['required', 'string', 'max:100'],
            'disciplinaryForm.dateOfPenalty' => ['required', 'date'],
            'disciplinaryForm.authority' => ['nullable', 'string', 'max:255'],
            'disciplinaryForm.remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $form = $validated['disciplinaryForm'];

        if (! HrmsDisciplinaryPenalties::isValidPenaltyForType($form['penaltyType'], $form['penalty'])) {
            $this->addError('disciplinaryForm.penalty', __('Select a valid penalty for the selected type.'));

            return;
        }

        HrmsEmployeeDisciplinaryAction::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'actionType' => $form['penalty'],
            'severity' => $form['penaltyType'],
            'actionDate' => $form['dateOfPenalty'],
            'authority' => $form['authority'] ?: null,
            'status' => 'active',
            'incidentDate' => null,
            'orderReference' => null,
            'description' => null,
            'remarks' => $form['remarks'] ?: null,
            'documentPath' => null,
        ]);

        $this->initializeDisciplinaryForm();
        $this->setEmployeeActionAlert('success', __('Disciplinary proceeding recorded for :name.', ['name' => $employee->full_name]));
    }

    public function deleteDisciplinaryAction(int $actionId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to delete disciplinary actions.'));

            return;
        }

        HrmsEmployeeDisciplinaryAction::query()
            ->whereKey($actionId)
            ->where('employeeId', (int) $employee->getKey())
            ->delete();

        $this->initializeDisciplinaryForm();
        $this->setEmployeeActionAlert('success', __('Disciplinary proceeding removed.'));
    }

    protected function initializeHouseRequisitionForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with(['designation', 'payScale', 'employeeType', 'houseRequisitions'])
            ->find($this->actionEmployeeId);

        $snapshot = $this->employeeActionSnapshot($employee);

        $this->houseRequisitionForm = [
            'employeeName' => $snapshot['employeeName'],
            'designationSnapshot' => $snapshot['designation'],
            'payScaleSnapshot' => $snapshot['payScale'],
            'employmentTypeSnapshot' => $snapshot['employmentType'],
            'remainingServicePeriod' => $snapshot['remainingPeriod'],
            'accommodationType' => HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT,
            'allottedBy' => '',
            'allottedAddress' => '',
            'standardRentRate' => '',
            'paidFrom' => '',
            'paidTo' => '',
            'standardRentPaidPeriod' => '',
            'hiringType' => '',
            'ownerName' => '',
            'hiredAddress' => '',
            'leasePeriodYears' => '',
            'leaseStartDate' => '',
            'leaseEndDate' => '',
            'hiringRate' => '',
            'hiringPaidFrom' => '',
            'hiringPaidTo' => '',
            'amountPaidForPeriod' => '',
            'budgetAllocated' => '',
            'reappropriation' => '',
            'expenditure' => '',
            'balance' => '',
        ];

        $this->existingHouseRequisitions = $employee
            ? $employee->houseRequisitions
                ->map(fn (HrmsEmployeeHouseRequisition $row): array => [
                    'id' => (int) $row->id,
                    'accommodationType' => HrmsHouseRequisitionOptions::accommodationLabel($row->accommodationType),
                    'paidFrom' => ($row->paidFrom ?? $row->hiringPaidFrom)?->format('d-m-Y') ?: '—',
                    'paidTo' => ($row->paidTo ?? $row->hiringPaidTo)?->format('d-m-Y') ?: '—',
                    'balance' => filled($row->balance) ? number_format((float) $row->balance, 2) : '—',
                ])
                ->values()
                ->all()
            : [];

        $this->recalculateHouseRequisitionBalance();
        $this->activeEmployeeActionModal = 'house_requisition';
    }

    public function updatedHouseRequisitionFormBudgetAllocated(): void
    {
        $this->recalculateHouseRequisitionBalance();
    }

    public function updatedHouseRequisitionFormReappropriation(): void
    {
        $this->recalculateHouseRequisitionBalance();
    }

    public function updatedHouseRequisitionFormExpenditure(): void
    {
        $this->recalculateHouseRequisitionBalance();
    }

    public function saveHouseRequisitionAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['designation', 'payScale', 'employeeType'])
            ->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record house requisitions.'));

            return;
        }

        $this->normalizeHouseRequisitionDates();
        $this->recalculateHouseRequisitionBalance();

        $accommodationType = (string) ($this->houseRequisitionForm['accommodationType'] ?? '');

        $rules = [
            'houseRequisitionForm.accommodationType' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::accommodationTypeOptions()))],
            'houseRequisitionForm.remainingServicePeriod' => ['nullable', 'string', 'max:100'],
            'houseRequisitionForm.budgetAllocated' => ['nullable', 'numeric', 'min:0'],
            'houseRequisitionForm.reappropriation' => ['nullable', 'numeric'],
            'houseRequisitionForm.expenditure' => ['nullable', 'numeric', 'min:0'],
            'houseRequisitionForm.balance' => ['nullable', 'numeric'],
        ];

        if ($accommodationType === HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT) {
            $rules = array_merge($rules, [
                'houseRequisitionForm.allottedBy' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::allottedByOptions()))],
                'houseRequisitionForm.allottedAddress' => ['nullable', 'string', 'max:500'],
                'houseRequisitionForm.standardRentRate' => ['nullable', 'numeric', 'min:0'],
                'houseRequisitionForm.paidFrom' => ['nullable', 'date'],
                'houseRequisitionForm.paidTo' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.paidFrom'],
                'houseRequisitionForm.standardRentPaidPeriod' => ['nullable', 'string', 'max:100'],
            ]);
        } elseif ($accommodationType === HrmsHouseRequisitionOptions::ACCOMMODATION_HIRED) {
            $rules = array_merge($rules, [
                'houseRequisitionForm.hiringType' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsHouseRequisitionOptions::hiringTypeOptions()))],
                'houseRequisitionForm.ownerName' => ['nullable', 'string', 'max:255'],
                'houseRequisitionForm.hiredAddress' => ['nullable', 'string', 'max:500'],
                'houseRequisitionForm.leasePeriodYears' => ['nullable', 'integer', 'min:1', 'max:99'],
                'houseRequisitionForm.leaseStartDate' => ['nullable', 'date'],
                'houseRequisitionForm.leaseEndDate' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.leaseStartDate'],
                'houseRequisitionForm.hiringRate' => ['nullable', 'numeric', 'min:0'],
                'houseRequisitionForm.hiringPaidFrom' => ['nullable', 'date'],
                'houseRequisitionForm.hiringPaidTo' => ['nullable', 'date', 'after_or_equal:houseRequisitionForm.hiringPaidFrom'],
                'houseRequisitionForm.amountPaidForPeriod' => ['nullable', 'numeric', 'min:0'],
            ]);
        }

        $validated = $this->validate($rules);
        $form = $validated['houseRequisitionForm'];
        $snapshot = $this->employeeActionSnapshot($employee);

        $payload = [
            'employeeId' => (int) $employee->getKey(),
            'designationSnapshot' => $snapshot['designation'] ?: null,
            'payScaleSnapshot' => $snapshot['payScale'] ?: null,
            'employmentTypeSnapshot' => $snapshot['employmentType'] ?: null,
            'remainingServicePeriod' => $form['remainingServicePeriod'] ?: ($snapshot['remainingPeriod'] ?: null),
            'accommodationType' => $form['accommodationType'],
            'budgetAllocated' => $this->nullableDecimal($form['budgetAllocated'] ?? null),
            'reappropriation' => $this->nullableDecimal($form['reappropriation'] ?? null),
            'expenditure' => $this->nullableDecimal($form['expenditure'] ?? null),
            'balance' => $this->nullableDecimal($this->houseRequisitionForm['balance'] ?? null),
            'allottedBy' => null,
            'allottedAddress' => null,
            'standardRentRate' => null,
            'paidFrom' => null,
            'paidTo' => null,
            'standardRentPaidPeriod' => null,
            'hiringType' => null,
            'ownerName' => null,
            'hiredAddress' => null,
            'leasePeriodYears' => null,
            'leaseStartDate' => null,
            'leaseEndDate' => null,
            'hiringRate' => null,
            'hiringPaidFrom' => null,
            'hiringPaidTo' => null,
            'amountPaidForPeriod' => null,
        ];

        if ($form['accommodationType'] === HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT) {
            $payload['allottedBy'] = $form['allottedBy'] ?? null;
            $payload['allottedAddress'] = $form['allottedAddress'] ?? null;
            $payload['standardRentRate'] = $this->nullableDecimal($form['standardRentRate'] ?? null);
            $payload['paidFrom'] = $form['paidFrom'] ?? null;
            $payload['paidTo'] = $form['paidTo'] ?? null;
            $payload['standardRentPaidPeriod'] = $form['standardRentPaidPeriod'] ?? null;
        } else {
            $payload['hiringType'] = $form['hiringType'] ?? null;
            $payload['ownerName'] = $form['ownerName'] ?? null;
            $payload['hiredAddress'] = $form['hiredAddress'] ?? null;
            $payload['leasePeriodYears'] = filled($form['leasePeriodYears'] ?? null) ? (int) $form['leasePeriodYears'] : null;
            $payload['leaseStartDate'] = $form['leaseStartDate'] ?? null;
            $payload['leaseEndDate'] = $form['leaseEndDate'] ?? null;
            $payload['hiringRate'] = $this->nullableDecimal($form['hiringRate'] ?? null);
            $payload['hiringPaidFrom'] = $form['hiringPaidFrom'] ?? null;
            $payload['hiringPaidTo'] = $form['hiringPaidTo'] ?? null;
            $payload['amountPaidForPeriod'] = $this->nullableDecimal($form['amountPaidForPeriod'] ?? null);
        }

        HrmsEmployeeHouseRequisition::query()->create($payload);

        $this->initializeHouseRequisitionForm();
        $this->setEmployeeActionAlert('success', __('House requisition recorded for :name.', ['name' => $employee->full_name]));
    }

    public function deleteHouseRequisitionAction(int $requisitionId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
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
            ->with(['designation', 'payScale', 'employeeType', 'medicalReimbursements'])
            ->find($this->actionEmployeeId);

        $snapshot = $this->employeeActionSnapshot($employee);

        $this->medicalReimbursementForm = [
            'employeeName' => $snapshot['employeeName'],
            'designationSnapshot' => $snapshot['designation'],
            'payScaleSnapshot' => $snapshot['payScale'],
            'employmentTypeSnapshot' => $snapshot['employmentType'],
            'reimbursementAmount' => '',
            'dateOfSanction' => now()->format('Y-m-d'),
            'natureOfTreatment' => HrmsMedicalReimbursementOptions::NATURE_NORMAL,
            'budgetAllocated' => '',
            'reappropriation' => '',
            'expenditure' => '',
            'balance' => '',
        ];

        $this->existingMedicalReimbursements = $employee
            ? $employee->medicalReimbursements
                ->map(fn (HrmsEmployeeMedicalReimbursement $row): array => [
                    'id' => (int) $row->id,
                    'amount' => number_format((float) $row->reimbursementAmount, 2),
                    'dateOfSanction' => $row->dateOfSanction?->format('d-m-Y') ?: '—',
                    'nature' => HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment),
                    'balance' => filled($row->balance) ? number_format((float) $row->balance, 2) : '—',
                ])
                ->values()
                ->all()
            : [];

        $this->recalculateMedicalReimbursementBalance();
        $this->activeEmployeeActionModal = 'medical_reimbursement';
    }

    public function updatedMedicalReimbursementFormBudgetAllocated(): void
    {
        $this->recalculateMedicalReimbursementBalance();
    }

    public function updatedMedicalReimbursementFormReappropriation(): void
    {
        $this->recalculateMedicalReimbursementBalance();
    }

    public function updatedMedicalReimbursementFormExpenditure(): void
    {
        $this->recalculateMedicalReimbursementBalance();
    }

    public function saveMedicalReimbursementAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['designation', 'payScale', 'employeeType'])
            ->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record medical reimbursements.'));

            return;
        }

        foreach (['budgetAllocated', 'reappropriation', 'expenditure', 'dateOfSanction'] as $field) {
            if (($this->medicalReimbursementForm[$field] ?? null) === '') {
                $this->medicalReimbursementForm[$field] = null;
            }
        }

        $this->medicalReimbursementForm['dateOfSanction'] = $this->parsePostingDateInput($this->medicalReimbursementForm['dateOfSanction'] ?? null);
        $this->recalculateMedicalReimbursementBalance();

        $validated = $this->validate([
            'medicalReimbursementForm.reimbursementAmount' => ['required', 'numeric', 'min:0'],
            'medicalReimbursementForm.dateOfSanction' => ['nullable', 'date'],
            'medicalReimbursementForm.natureOfTreatment' => ['required', 'string', 'in:'.implode(',', array_keys(HrmsMedicalReimbursementOptions::natureOfTreatmentOptions()))],
            'medicalReimbursementForm.budgetAllocated' => ['nullable', 'numeric', 'min:0'],
            'medicalReimbursementForm.reappropriation' => ['nullable', 'numeric'],
            'medicalReimbursementForm.expenditure' => ['nullable', 'numeric', 'min:0'],
            'medicalReimbursementForm.balance' => ['nullable', 'numeric'],
        ]);

        $form = $validated['medicalReimbursementForm'];
        $snapshot = $this->employeeActionSnapshot($employee);

        HrmsEmployeeMedicalReimbursement::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'designationSnapshot' => $snapshot['designation'] ?: null,
            'payScaleSnapshot' => $snapshot['payScale'] ?: null,
            'employmentTypeSnapshot' => $snapshot['employmentType'] ?: null,
            'reimbursementAmount' => $form['reimbursementAmount'],
            'dateOfSanction' => $form['dateOfSanction'] ?: null,
            'natureOfTreatment' => $form['natureOfTreatment'],
            'budgetAllocated' => $this->nullableDecimal($form['budgetAllocated'] ?? null),
            'reappropriation' => $this->nullableDecimal($form['reappropriation'] ?? null),
            'expenditure' => $this->nullableDecimal($form['expenditure'] ?? null),
            'balance' => $this->nullableDecimal($this->medicalReimbursementForm['balance'] ?? null),
        ]);

        $this->initializeMedicalReimbursementForm();
        $this->setEmployeeActionAlert('success', __('Medical reimbursement recorded for :name.', ['name' => $employee->full_name]));
    }

    public function deleteMedicalReimbursementAction(int $reimbursementId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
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
        $employee = HrmsEmployee::query()->with(['employeeType', 'designation'])->find($this->actionEmployeeId);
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

        $baseFrom = match ($mode) {
            'deputation' => $employee?->deputationCompletionDate ?? $employee?->joiningDate,
            'contract' => $employee?->contractInitialExpiryDate ?? $employee?->joiningDate,
            'fixed_term' => $employee?->resourcePersonExpiryDate ?? $employee?->joiningDate,
            default => $employee?->joiningDate,
        };

        $this->extensionForm = [
            'mode' => $mode,
            'employeeTypeName' => $employee?->employeeType?->name ?: '',
            'deputationExtensionYears' => (string) ($employee?->deputationExtensionYears ?: 2),
            'deputationExtendedFrom' => $this->formatPostingDateForForm($employee?->deputationExtendedFrom ?? $baseFrom),
            'deputationExpiryDate' => $this->formatPostingDateForForm($employee?->deputationExpiryDate),
            'contractExtensionMonths' => (string) ($employee?->contractExtensionMonths ?: 12),
            'contractExtendedFrom' => $this->formatPostingDateForForm($employee?->contractExtendedFrom ?? $baseFrom),
            'contractExpiryDate' => $this->formatPostingDateForForm($employee?->contractExpiryDate),
            'resourcePersonTermDays' => (string) ($employee?->resourcePersonTermDays ?: 89),
            'resourcePersonExtendedFrom' => $this->formatPostingDateForForm($baseFrom),
            'resourcePersonExpiryDate' => $this->formatPostingDateForForm($employee?->resourcePersonExpiryDate),
            'chargeType' => '',
            'chargeDesignationId' => '',
            'chargeDesignationName' => '',
            'chargePeriod' => '',
            'chargePeriodFrom' => now()->format('d-m-Y'),
            'chargePeriodTo' => '',
            'chargeDuration' => '',
        ];

        $this->recalculateExtensionExpiry();
        $this->activeEmployeeActionModal = 'extension';
    }

    public function updatedExtensionFormDeputationExtensionYears(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormDeputationExtendedFrom(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormContractExtensionMonths(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormContractExtendedFrom(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormResourcePersonTermDays(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormResourcePersonExtendedFrom(): void
    {
        $this->recalculateExtensionExpiry();
    }

    public function updatedExtensionFormChargeType(): void
    {
        $this->syncExtensionChargePosition();
    }

    public function updatedExtensionFormChargeDesignationId(): void
    {
        $this->syncExtensionChargeDesignationName();
    }

    public function updatedExtensionFormChargePeriod(): void
    {
        $this->recalculateExtensionChargePeriodTo();
        $this->recalculateExtensionChargeDuration();
    }

    public function updatedExtensionFormChargePeriodFrom(): void
    {
        $this->recalculateExtensionChargePeriodTo();
        $this->recalculateExtensionChargeDuration();
    }

    public function updatedExtensionFormChargePeriodTo(): void
    {
        $this->recalculateExtensionChargeDuration();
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

        $this->recalculateExtensionExpiry();
        $this->syncExtensionChargeDesignationName();
        $this->recalculateExtensionChargeDuration();

        $this->extensionForm['chargePeriodFrom'] = $this->parsePostingDateInput($this->extensionForm['chargePeriodFrom'] ?? null);
        $this->extensionForm['chargePeriodTo'] = $this->parsePostingDateInput($this->extensionForm['chargePeriodTo'] ?? null);

        $chargeRules = [
            'extensionForm.chargeType' => ['nullable', 'string', 'in:'.implode(',', HrmsPostingChargeTypes::values())],
            'extensionForm.chargeDesignationId' => ['nullable', 'integer', 'exists:hrms_designations,id'],
            'extensionForm.chargePeriod' => ['nullable', 'string', 'max:50'],
            'extensionForm.chargePeriodFrom' => ['nullable', 'date'],
            'extensionForm.chargePeriodTo' => ['nullable', 'date', 'after_or_equal:extensionForm.chargePeriodFrom'],
            'extensionForm.chargeDuration' => ['nullable', 'string', 'max:100'],
        ];

        if ($mode === 'charge' || filled($this->extensionForm['chargeType'] ?? null)) {
            $chargeRules['extensionForm.chargeType'] = ['required', 'string', 'in:'.implode(',', HrmsPostingChargeTypes::values())];
            $chargeRules['extensionForm.chargeDesignationId'] = ['required', 'integer', 'exists:hrms_designations,id'];
            $chargeRules['extensionForm.chargePeriod'] = ['required', 'string', 'max:50'];
            $chargeRules['extensionForm.chargePeriodFrom'] = ['required', 'date'];
            $chargeRules['extensionForm.chargePeriodTo'] = ['required', 'date', 'after_or_equal:extensionForm.chargePeriodFrom'];
        }

        if ($mode === 'deputation') {
            $this->extensionForm['deputationExtendedFrom'] = $this->parsePostingDateInput($this->extensionForm['deputationExtendedFrom'] ?? null);
            $this->extensionForm['deputationExpiryDate'] = $this->parsePostingDateInput($this->extensionForm['deputationExpiryDate'] ?? null);

            $validated = $this->validate(array_merge([
                'extensionForm.deputationExtensionYears' => ['required', 'integer', 'min:1', 'max:5'],
                'extensionForm.deputationExtendedFrom' => ['required', 'date'],
                'extensionForm.deputationExpiryDate' => ['required', 'date', 'after_or_equal:extensionForm.deputationExtendedFrom'],
            ], $chargeRules));

            $form = $validated['extensionForm'];
            $employee->deputationExtensionYears = (int) $form['deputationExtensionYears'];
            $employee->deputationExtendedFrom = $form['deputationExtendedFrom'];
            $employee->deputationExpiryDate = $form['deputationExpiryDate'];
            $employee->dateOfRetirement = $form['deputationExpiryDate'];
            $employee->save();

            HrmsEmployeeAppointmentPeriod::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'employeeTypeId' => $employee->employeeTypeId,
                'periodFrom' => $employee->joiningDate?->toDateString(),
                'periodTo' => $employee->deputationCompletionDate?->toDateString(),
                'extensionFrom' => $form['deputationExtendedFrom'],
                'extensionTo' => $form['deputationExpiryDate'],
                'status' => 'active',
                'context' => $this->extensionChargeContext($form, 'extension_action'),
            ]);
        } elseif ($mode === 'contract') {
            $this->extensionForm['contractExtendedFrom'] = $this->parsePostingDateInput($this->extensionForm['contractExtendedFrom'] ?? null);
            $this->extensionForm['contractExpiryDate'] = $this->parsePostingDateInput($this->extensionForm['contractExpiryDate'] ?? null);

            $validated = $this->validate(array_merge([
                'extensionForm.contractExtensionMonths' => ['required', 'integer', 'min:1', 'max:60'],
                'extensionForm.contractExtendedFrom' => ['required', 'date'],
                'extensionForm.contractExpiryDate' => ['required', 'date', 'after_or_equal:extensionForm.contractExtendedFrom'],
            ], $chargeRules));

            $form = $validated['extensionForm'];
            $employee->contractExtensionMonths = (int) $form['contractExtensionMonths'];
            $employee->contractExtendedFrom = $form['contractExtendedFrom'];
            $employee->contractExpiryDate = $form['contractExpiryDate'];
            $employee->dateOfRetirement = $form['contractExpiryDate'];
            $employee->save();

            HrmsEmployeeAppointmentPeriod::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'employeeTypeId' => $employee->employeeTypeId,
                'periodFrom' => $employee->joiningDate?->toDateString(),
                'periodTo' => $employee->contractInitialExpiryDate?->toDateString(),
                'extensionFrom' => $form['contractExtendedFrom'],
                'extensionTo' => $form['contractExpiryDate'],
                'status' => 'active',
                'context' => $this->extensionChargeContext($form, 'extension_action'),
            ]);
        } elseif ($mode === 'fixed_term') {
            $this->extensionForm['resourcePersonExtendedFrom'] = $this->parsePostingDateInput($this->extensionForm['resourcePersonExtendedFrom'] ?? null);
            $this->extensionForm['resourcePersonExpiryDate'] = $this->parsePostingDateInput($this->extensionForm['resourcePersonExpiryDate'] ?? null);

            $validated = $this->validate(array_merge([
                'extensionForm.resourcePersonTermDays' => ['required', 'integer', 'min:1', 'max:365'],
                'extensionForm.resourcePersonExtendedFrom' => ['required', 'date'],
                'extensionForm.resourcePersonExpiryDate' => ['required', 'date', 'after_or_equal:extensionForm.resourcePersonExtendedFrom'],
            ], $chargeRules));

            $form = $validated['extensionForm'];
            $employee->resourcePersonTermDays = (int) $form['resourcePersonTermDays'];
            $employee->resourcePersonExpiryDate = $form['resourcePersonExpiryDate'];
            $employee->dateOfRetirement = $form['resourcePersonExpiryDate'];
            $employee->save();

            HrmsEmployeeAppointmentPeriod::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'employeeTypeId' => $employee->employeeTypeId,
                'periodFrom' => $form['resourcePersonExtendedFrom'],
                'periodTo' => $form['resourcePersonExpiryDate'],
                'extensionFrom' => $form['resourcePersonExtendedFrom'],
                'extensionTo' => $form['resourcePersonExpiryDate'],
                'status' => 'active',
                'context' => $this->extensionChargeContext($form, 'extension_action', [
                    'termDays' => (int) $form['resourcePersonTermDays'],
                ]),
            ]);
        } else {
            $validated = $this->validate($chargeRules);
            $form = $validated['extensionForm'];

            HrmsEmployeeAppointmentPeriod::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'employeeTypeId' => $employee->employeeTypeId,
                'periodFrom' => $form['chargePeriodFrom'] ?? null,
                'periodTo' => $form['chargePeriodTo'] ?? null,
                'extensionFrom' => $form['chargePeriodFrom'] ?? null,
                'extensionTo' => $form['chargePeriodTo'] ?? null,
                'status' => 'active',
                'context' => $this->extensionChargeContext($form, 'extension_charge_action'),
            ]);
        }

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Extension recorded for :name.', ['name' => $employee->full_name]));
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

        $designation = HrmsPostingChargeTypes::resolvePositionDesignation($employee, (string) $chargeType);
        $this->extensionForm['chargeDesignationId'] = $designation ? (string) $designation->getKey() : '';
        $this->syncExtensionChargeDesignationName($employee, $designation);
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

    protected function recalculateExtensionExpiry(): void
    {
        $mode = (string) ($this->extensionForm['mode'] ?? '');

        if ($mode === 'deputation') {
            $from = $this->parsePostingDateInput($this->extensionForm['deputationExtendedFrom'] ?? null);
            $years = (int) ($this->extensionForm['deputationExtensionYears'] ?? 0);
            if ($from && $years > 0) {
                $this->extensionForm['deputationExpiryDate'] = Carbon::parse($from)->addYears($years)->format('d-m-Y');
            }
        } elseif ($mode === 'contract') {
            $from = $this->parsePostingDateInput($this->extensionForm['contractExtendedFrom'] ?? null);
            $months = (int) ($this->extensionForm['contractExtensionMonths'] ?? 0);
            if ($from && $months > 0) {
                $this->extensionForm['contractExpiryDate'] = Carbon::parse($from)->addMonths($months)->format('d-m-Y');
            }
        } elseif ($mode === 'fixed_term') {
            $from = $this->parsePostingDateInput($this->extensionForm['resourcePersonExtendedFrom'] ?? null);
            $days = (int) ($this->extensionForm['resourcePersonTermDays'] ?? 0);
            if ($from && $days > 0) {
                $this->extensionForm['resourcePersonExpiryDate'] = Carbon::parse($from)->addDays($days)->format('d-m-Y');
            }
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
            'contractScheme' => (string) ($employee->contractScheme ?? ''),
            'positionProjectId' => $employee->positionProjectId ? (string) $employee->positionProjectId : '',
            'designationId' => $employee->designationId ? (string) $employee->designationId : '',
            'payScaleId' => $employee->payScaleId ? (string) $employee->payScaleId : '',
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
            'initialContractPeriodMonths' => $employee->initialContractPeriodMonths
                ? (string) $employee->initialContractPeriodMonths
                : '12',
            'contractInitialExpiryDate' => $this->formatPostingDateForForm($employee->contractInitialExpiryDate),
            'resourcePersonTermDays' => $employee->resourcePersonTermDays
                ? (string) $employee->resourcePersonTermDays
                : '89',
            'resourcePersonExpiryDate' => $this->formatPostingDateForForm($employee->resourcePersonExpiryDate),
            'duration' => (string) ($employee->duration ?? ''),
        ];

        $this->syncEmploymentTypeChangeDerivedFields();
        $this->activeEmployeeActionModal = 'employment_type_change';
    }

    public function updatedEmploymentTypeChangeFormEmployeeTypeId(): void
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;

        $this->employmentTypeChangeForm['positionProjectId'] = '';
        $this->employmentTypeChangeForm['contractScheme'] = '';
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleId'] = '';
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
            $this->employmentTypeChangeForm['contractScheme'] = 'psdp';
            $this->employmentTypeChangeForm['initialContractPeriodMonths'] = '12';
        }

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            $designationId = HrmsEmployeeForm::resourcePersonDesignationId();
            $this->employmentTypeChangeForm['designationId'] = $designationId ? (string) $designationId : '';
            $this->employmentTypeChangeForm['resourcePersonTermDays'] = '89';
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $this->employmentTypeChangeForm['resourcePersonTermDays'] = '89';
        }

        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormContractScheme(): void
    {
        $this->employmentTypeChangeForm['positionProjectId'] = '';
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleId'] = '';
        if (! filled($this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? null)) {
            $this->employmentTypeChangeForm['initialContractPeriodMonths'] = '12';
        }
        $this->syncEmploymentTypeChangeDerivedFields();
    }

    public function updatedEmploymentTypeChangeFormPositionProjectId(): void
    {
        $this->employmentTypeChangeForm['designationId'] = '';
        $this->employmentTypeChangeForm['payScaleId'] = '';
    }

    public function updatedEmploymentTypeChangeFormDesignationId(): void
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            return;
        }

        $this->employmentTypeChangeForm['payScaleId'] = HrmsEmployeeEmploymentTypeChange::payScaleIdForDesignation(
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
        return HrmsPositionProject::selectOptionsForEmployeeType(
            $this->employmentTypeChangeForm['employeeTypeId'] ?? null,
        );
    }

    /**
     * @return array<string, string>
     */
    public function employmentTypeChangeDesignationOptions(): array
    {
        $typeId = $this->employmentTypeChangeForm['employeeTypeId'] ?? null;
        $scheme = $this->employmentTypeChangeForm['contractScheme'] ?? null;

        return HrmsDesignation::selectOptionsForEmployeeType(
            $typeId,
            $this->employmentTypeChangeForm['positionProjectId'] ?? null,
            HrmsEmployeeForm::isContractSpps($typeId, $scheme)
                || HrmsEmployeeForm::isResourcePersonEmploymentType($typeId),
        );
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
            $this->employmentTypeChangeForm['positionProjectId'] ?? null,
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
            $rules['employmentTypeChangeForm.contractScheme'] = ['required', 'in:psdp,spps'];
            $rules['employmentTypeChangeForm.initialContractPeriodMonths'] = ['required', 'integer', 'min:1', 'max:60'];
            if (HrmsEmployeeForm::isContractPsdp($typeId, $this->employmentTypeChangeForm['contractScheme'] ?? null)) {
                $rules['employmentTypeChangeForm.positionProjectId'] = ['required', 'integer', 'exists:hrms_position_projects,id'];
            }
            $rules['employmentTypeChangeForm.payScaleId'] = ['required', 'integer', 'exists:hrms_pay_scales,id'];
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.positionProjectId'] = ['required', 'integer', 'exists:hrms_position_projects,id'];
            $rules['employmentTypeChangeForm.resourcePersonTermDays'] = ['required', 'integer', 'min:1', 'max:365'];
            $rules['employmentTypeChangeForm.payScaleId'] = ['required', 'integer', 'exists:hrms_pay_scales,id'];
        }

        if (HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.payScaleId'] = ['required', 'integer', 'exists:hrms_pay_scales,id'];
            $rules['employmentTypeChangeForm.governmentServiceEntryDate'] = ['nullable', 'date'];
            $rules['employmentTypeChangeForm.quotaId'] = ['nullable', 'integer', 'exists:hrms_quotas,id'];
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $rules['employmentTypeChangeForm.payScaleId'] = ['required', 'integer', 'exists:hrms_pay_scales,id'];
            $rules['employmentTypeChangeForm.initialDeputationPeriodYears'] = ['required', 'integer', 'min:1', 'max:10'];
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
            'contractScheme' => $this->employmentTypeChangeForm['contractScheme'] ?: null,
            'positionProjectId' => filled($this->employmentTypeChangeForm['positionProjectId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['positionProjectId']
                : null,
            'designationId' => filled($this->employmentTypeChangeForm['designationId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['designationId']
                : null,
            'payScaleId' => filled($this->employmentTypeChangeForm['payScaleId'] ?? null)
                ? (int) $this->employmentTypeChangeForm['payScaleId']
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
            'contractExpiryDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['contractInitialExpiryDate'] ?? null),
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

        $employee->fill($payload);
        $employee->save();

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Employment type updated successfully.'));
    }

    protected function syncEmploymentTypeChangeDerivedFields(): void
    {
        $ymdForm = [
            'employeeTypeId' => $this->employmentTypeChangeForm['employeeTypeId'] ?? null,
            'joiningDate' => $this->parsePostingDateInput($this->employmentTypeChangeForm['joiningDate'] ?? null),
            'initialContractPeriodMonths' => $this->employmentTypeChangeForm['initialContractPeriodMonths'] ?? null,
            'initialDeputationPeriodYears' => $this->employmentTypeChangeForm['initialDeputationPeriodYears'] ?? null,
            'resourcePersonTermDays' => $this->employmentTypeChangeForm['resourcePersonTermDays'] ?? null,
            'contractScheme' => $this->employmentTypeChangeForm['contractScheme'] ?? null,
            'contractInitialExpiryDate' => null,
            'deputationCompletionDate' => null,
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
        $employee = HrmsEmployee::query()->with('documents')->find($this->actionEmployeeId);

        $this->documentsForm = [
            'empNumber' => (string) ($employee?->empNumber ?: ''),
            'qualificationId' => (string) ($employee?->qualificationId ?: ''),
            'degreeName' => (string) ($employee?->degreeName ?: ''),
            'specialization' => (string) ($employee?->specialization ?: ''),
            'technicalQualification' => (string) ($employee?->technicalQualification ?: ''),
        ];

        $this->qualificationOptions = HrmsQualification::query()
            ->where('active', 1)
            ->orderBy('index_no', 'asc')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();

        if (method_exists($this, 'clearPendingDocumentUploads')) {
            $this->clearPendingDocumentUploads();
        }

        $this->activeEmployeeActionModal = 'documents';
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

        foreach (['empNumber', 'qualificationId', 'degreeName', 'specialization', 'technicalQualification'] as $field) {
            if (($this->documentsForm[$field] ?? null) === '') {
                $this->documentsForm[$field] = null;
            }
        }

        $validated = $this->validate([
            'documentsForm.empNumber' => ['nullable', 'string', 'max:100'],
            'documentsForm.qualificationId' => ['nullable', 'integer', 'exists:hrms_qualifications,id'],
            'documentsForm.degreeName' => ['nullable', 'string', 'max:255'],
            'documentsForm.specialization' => ['nullable', 'string', 'max:255'],
            'documentsForm.technicalQualification' => ['nullable', 'string', 'max:500'],
        ]);

        $form = $validated['documentsForm'];
        $employee->empNumber = $form['empNumber'] ?: null;
        $employee->qualificationId = filled($form['qualificationId'] ?? null) ? (int) $form['qualificationId'] : null;
        $employee->degreeName = $form['degreeName'] ?: null;
        $employee->specialization = $form['specialization'] ?: null;
        $employee->technicalQualification = $form['technicalQualification'] ?: null;
        $employee->save();

        if (method_exists($this, 'buildPendingDocumentsFromUploads')) {
            $pending = $this->buildPendingDocumentsFromUploads();
            if ($pending !== []) {
                HrmsEmployeeDocumentStorage::storePendingForEmployee($employee, $pending);
                $this->clearPendingDocumentUploads();
            }
        }

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Documents updated for :name.', ['name' => $employee->full_name]));
    }

    public function deleteEmployeeDocument(int $documentId): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        if (! Hrms::can(Auth::user(), 'HRMS_EMPLOYEES', 'update')) {
            return;
        }

        $document = HrmsEmployeeDocument::query()
            ->whereKey($documentId)
            ->where('employeeId', $this->actionEmployeeId)
            ->first();

        if (! $document) {
            return;
        }

        if ($document->filePath && Storage::disk('public')->exists($document->filePath)) {
            Storage::disk('public')->delete($document->filePath);
        }

        $document->delete();
    }

    protected function initializeServiceRecordsForm(): void
    {
        $employee = HrmsEmployee::query()->with('postings')->find($this->actionEmployeeId);
        if ($employee && method_exists($this, 'hydrateServiceRecordsFromEmployee')) {
            $this->hydrateServiceRecordsFromEmployee($employee);
        } else {
            $this->serviceRecordRows = [];
        }

        $this->activeEmployeeActionModal = 'service_records';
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

        if (method_exists($this, 'syncServiceRecordsForEmployee')) {
            $this->syncServiceRecordsForEmployee($employee);
        }

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Service records updated for :name.', ['name' => $employee->full_name]));
    }

    protected function initializeDeathCaseForm(): void
    {
        $employee = HrmsEmployee::query()->with('deathCases')->find($this->actionEmployeeId);

        $this->deathCaseForm = [
            'dateOfDeath' => now()->format('Y-m-d'),
            'placeOfDeath' => '',
            'causeOfDeath' => HrmsDeathCaseOptions::CAUSE_NATURAL,
            'deathCertificateNo' => '',
            'intimationDate' => now()->format('Y-m-d'),
            'caseReference' => '',
            'nextOfKinName' => '',
            'nextOfKinRelation' => '',
            'nextOfKinContact' => '',
            'remarks' => '',
            'markDeceased' => true,
        ];
        $this->deathCaseDocumentFile = null;

        $this->existingDeathCases = $employee
            ? $employee->deathCases
                ->map(fn (HrmsEmployeeDeathCase $row): array => [
                    'id' => (int) $row->id,
                    'dateOfDeath' => $row->dateOfDeath?->format('d-m-Y') ?: '—',
                    'placeOfDeath' => (string) ($row->placeOfDeath ?: '—'),
                    'causeOfDeath' => HrmsDeathCaseOptions::causeLabel($row->causeOfDeath),
                    'deathCertificateNo' => (string) ($row->deathCertificateNo ?: '—'),
                    'intimationDate' => $row->intimationDate?->format('d-m-Y') ?: '—',
                    'caseReference' => (string) ($row->caseReference ?: '—'),
                    'nextOfKinName' => (string) ($row->nextOfKinName ?: '—'),
                    'nextOfKinRelation' => HrmsDeathCaseOptions::relationLabel($row->nextOfKinRelation),
                    'nextOfKinContact' => (string) ($row->nextOfKinContact ?: '—'),
                    'documentPath' => $row->documentPath,
                ])
                ->values()
                ->all()
            : [];

        $this->activeEmployeeActionModal = 'death_case';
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
            'caseReference',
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
            'deathCaseForm.caseReference' => ['nullable', 'string', 'max:100'],
            'deathCaseForm.nextOfKinName' => ['nullable', 'string', 'max:255'],
            'deathCaseForm.nextOfKinRelation' => ['nullable', 'string', 'in:'.implode(',', array_keys(HrmsDeathCaseOptions::nextOfKinRelationOptions()))],
            'deathCaseForm.nextOfKinContact' => ['nullable', 'string', 'max:50'],
            'deathCaseForm.remarks' => ['nullable', 'string', 'max:2000'],
            'deathCaseForm.markDeceased' => ['nullable', 'boolean'],
            'deathCaseDocumentFile' => ['nullable'],
        ]);

        $form = $validated['deathCaseForm'];
        $documentPath = HrmsEmployeeRecordStorage::storeDeathCaseDocument(
            (int) $employee->getKey(),
            $this->deathCaseDocumentFile
        );

        HrmsEmployeeDeathCase::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'dateOfDeath' => $form['dateOfDeath'],
            'placeOfDeath' => $form['placeOfDeath'] ?: null,
            'causeOfDeath' => $form['causeOfDeath'],
            'deathCertificateNo' => $form['deathCertificateNo'] ?: null,
            'intimationDate' => $form['intimationDate'] ?: null,
            'caseReference' => $form['caseReference'] ?: null,
            'nextOfKinName' => $form['nextOfKinName'] ?: null,
            'nextOfKinRelation' => $form['nextOfKinRelation'] ?: null,
            'nextOfKinContact' => $form['nextOfKinContact'] ?: null,
            'remarks' => $form['remarks'] ?: null,
            'documentPath' => $documentPath,
        ]);

        if (filter_var($form['markDeceased'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $employee->status = 'deceased';
            $employee->isActive = false;
            $employee->save();
        }

        $this->initializeDeathCaseForm();
        $this->setEmployeeActionAlert('success', __('Death case recorded for :name.', ['name' => $employee->full_name]));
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
            'payScale' => (string) ($employee->payScale?->label ?: $employee->payScale?->code ?: ''),
            'employmentType' => $employmentType,
            'remainingPeriod' => (string) ($terms['duration'] ?? ''),
        ];
    }

    protected function recalculateHouseRequisitionBalance(): void
    {
        $this->houseRequisitionForm['balance'] = number_format(
            HrmsBudgetCalculator::balance(
                $this->houseRequisitionForm['budgetAllocated'] ?? 0,
                $this->houseRequisitionForm['reappropriation'] ?? 0,
                $this->houseRequisitionForm['expenditure'] ?? 0,
            ),
            2,
            '.',
            ''
        );
    }

    protected function recalculateMedicalReimbursementBalance(): void
    {
        $this->medicalReimbursementForm['balance'] = number_format(
            HrmsBudgetCalculator::balance(
                $this->medicalReimbursementForm['budgetAllocated'] ?? 0,
                $this->medicalReimbursementForm['reappropriation'] ?? 0,
                $this->medicalReimbursementForm['expenditure'] ?? 0,
            ),
            2,
            '.',
            ''
        );
    }

    protected function normalizeHouseRequisitionDates(): void
    {
        foreach ([
            'paidFrom', 'paidTo', 'leaseStartDate', 'leaseEndDate', 'hiringPaidFrom', 'hiringPaidTo',
        ] as $field) {
            if (($this->houseRequisitionForm[$field] ?? null) === '') {
                $this->houseRequisitionForm[$field] = null;
            } else {
                $this->houseRequisitionForm[$field] = $this->parsePostingDateInput($this->houseRequisitionForm[$field] ?? null);
            }
        }

        foreach ([
            'allottedBy', 'allottedAddress', 'standardRentRate', 'standardRentPaidPeriod',
            'hiringType', 'ownerName', 'hiredAddress', 'leasePeriodYears', 'hiringRate', 'amountPaidForPeriod',
            'budgetAllocated', 'reappropriation', 'expenditure', 'remainingServicePeriod',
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
        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);

        $this->transferForm = $employee
            ? HrmsEmployeeTransferPlacement::formStateFromEmployee($employee)
            : HrmsEmployeeTransferPlacement::emptyFormState();
        $this->activeEmployeeActionModal = 'transfer';
    }

    protected function initializeDeputationForm(): void
    {
        $employee = HrmsEmployee::query()->with('designation')->find($this->actionEmployeeId);

        $this->deputationForm = [
            'direction' => 'outgoing',
            'positionAtDeparture' => $employee?->designation?->name ?? '',
            'initialPeriodFrom' => '',
            'initialPeriodTo' => '',
            'extendedPeriodFrom' => '',
            'extendedPeriodTo' => '',
            'status' => 'active',
        ];
        $this->activeEmployeeActionModal = 'deputation';
    }

    protected function initializeTrainingForm(): void
    {
        $employee = HrmsEmployee::query()->with('trainings')->find($this->actionEmployeeId);

        $this->trainingForm = [
            'title' => '',
            'locationType' => HrmsEmployeeTraining::LOCATION_LOCAL,
            'organizedBy' => '',
            'countryCity' => '',
            'dateFrom' => '',
            'dateTo' => '',
        ];

        $this->existingTrainings = $employee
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

        $validated = $this->validate([
            'trainingForm.title' => ['required', 'string', 'max:255'],
            'trainingForm.locationType' => ['nullable', 'string', 'in:'.implode(',', array_keys(HrmsEmployeeTraining::locationTypeOptions()))],
            'trainingForm.organizedBy' => ['nullable', 'string', 'max:255'],
            'trainingForm.countryCity' => ['nullable', 'string', 'max:255'],
            'trainingForm.dateFrom' => ['nullable', 'date'],
            'trainingForm.dateTo' => ['nullable', 'date', 'after_or_equal:trainingForm.dateFrom'],
        ]);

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

        $this->initializeTrainingForm();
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

        HrmsEmployeeTransfer::query()->create(array_merge(
            ['employeeId' => (int) $employee->getKey()],
            HrmsEmployeeTransferPlacement::persistedAttributes($form),
        ));

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Transfer action recorded for :name.', ['name' => $employee->full_name]));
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

        $validated = $this->validate([
            'deputationForm.direction' => ['nullable', 'string', 'max:50'],
            'deputationForm.positionAtDeparture' => ['nullable', 'string', 'max:255'],
            'deputationForm.initialPeriodFrom' => ['required', 'date'],
            'deputationForm.initialPeriodTo' => ['required', 'date', 'after_or_equal:deputationForm.initialPeriodFrom'],
            'deputationForm.extendedPeriodFrom' => ['nullable', 'date'],
            'deputationForm.extendedPeriodTo' => ['nullable', 'date', 'after_or_equal:deputationForm.extendedPeriodFrom'],
            'deputationForm.status' => ['required', 'string', 'max:50'],
        ]);

        $deputationTypeId = HrmsEmployeeType::query()->where('code', 'deputation')->value('id');

        HrmsEmployeeAppointmentPeriod::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'employeeTypeId' => $deputationTypeId ? (int) $deputationTypeId : null,
            'periodFrom' => $validated['deputationForm']['initialPeriodFrom'],
            'periodTo' => $validated['deputationForm']['initialPeriodTo'],
            'extensionFrom' => $validated['deputationForm']['extendedPeriodFrom'] ?: null,
            'extensionTo' => $validated['deputationForm']['extendedPeriodTo'] ?: null,
            'status' => $validated['deputationForm']['status'],
            'context' => array_filter([
                'direction' => $validated['deputationForm']['direction'] ?: null,
                'positionAtDeparture' => $validated['deputationForm']['positionAtDeparture'] ?: null,
            ], static fn ($value): bool => $value !== null && $value !== ''),
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Deputation action recorded for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @return array<int, string>
     */
    public function transferOrgOptions(string $side, string $level): array
    {
        return HrmsEmployeeTransferPlacement::orgOptionsForSide($this->transferForm, $side, $level);
    }

  public function updatedTransferFormFromOfficeScope(): void
  {
    $this->transferForm['fromOrgRegionalOfficeId'] = '';
    $this->transferForm['fromOrgSubOfficeId'] = '';
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
  }

  public function updatedTransferFormToOfficeScope(): void
  {
    $this->transferForm['toOrgRegionalOfficeId'] = '';
    $this->transferForm['toOrgSubOfficeId'] = '';
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
  }

  public function updatedTransferFormFromOrgRegionalOfficeId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SUB_OFFICE);
  }

  public function updatedTransferFormToOrgRegionalOfficeId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_SUB_OFFICE);
  }

  public function updatedTransferFormFromOrgSubOfficeId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_WING);
  }

  public function updatedTransferFormToOrgSubOfficeId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_WING);
  }

  public function updatedTransferFormFromOrgWingId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_WING);
  }

  public function updatedTransferFormToOrgWingId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_WING);
  }

  public function updatedTransferFormFromOrgSectionId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SECTION);
  }

  public function updatedTransferFormToOrgSectionId(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'to', HrmsOrganogram::LEVEL_SECTION);
  }

  public function updatedTransferFormFromOrgSubSection1Id(): void
  {
    HrmsEmployeeTransferPlacement::clearDescendants($this->transferForm, 'from', HrmsOrganogram::LEVEL_SUB_SECTION_1);
  }

  public function updatedTransferFormToOrgSubSection1Id(): void
  {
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

    protected function setEmployeeActionAlert(string $type, string $message): void
    {
        if (property_exists($this, 'alertType')) {
            $this->alertType = $type;
        }
        if (property_exists($this, 'alertMessage')) {
            $this->alertMessage = $message;
        }
    }
}
