<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployeeAppointmentPeriod;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeTransfer;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsEmployeeTransferPlacement;
use App\Support\HrmsEmployeeRecordStorage;
use App\Support\HrmsOrganogram;

trait ManagesHrmsEmployeeActionModals
{
    public ?int $actionEmployeeId = null;

    public string $actionEmployeeLabel = '';

    public ?string $activeEmployeeActionModal = null;

    /** @var array<string, mixed> */
    public array $disciplinaryForm = [];

    /** @var array<string, mixed> */
    public array $transferForm = [];

    /** @var array<string, mixed> */
    public array $deputationForm = [];

    public mixed $disciplinaryDocumentFile = null;

    public function openMoreActionsModal(int $employeeId): void
    {
        if (! $this->prepareEmployeeActionModal($employeeId)) {
            return;
        }

        $this->resetEmployeeActionForms();
        $this->activeEmployeeActionModal = 'picker';
    }

    public function selectEmployeeMoreAction(string $action): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        match ($action) {
            'disciplinary' => $this->initializeDisciplinaryForm(),
            'transfer' => $this->initializeTransferForm(),
            'deputation' => $this->initializeDeputationForm(),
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
        $this->activeEmployeeActionModal = 'picker';
    }

    public function closeEmployeeActionModal(): void
    {
        $this->actionEmployeeId = null;
        $this->actionEmployeeLabel = '';
        $this->activeEmployeeActionModal = null;
        $this->disciplinaryForm = [];
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->disciplinaryDocumentFile = null;
    }

    protected function resetEmployeeActionForms(): void
    {
        $this->disciplinaryForm = [];
        $this->transferForm = [];
        $this->deputationForm = [];
        $this->disciplinaryDocumentFile = null;
    }

    protected function initializeDisciplinaryForm(): void
    {
        $this->disciplinaryForm = [
            'actionType' => 'warning',
            'incidentDate' => '',
            'actionDate' => now()->format('Y-m-d'),
            'orderReference' => '',
            'severity' => 'medium',
            'description' => '',
            'status' => 'active',
            'remarks' => '',
        ];
        $this->disciplinaryDocumentFile = null;
        $this->activeEmployeeActionModal = 'disciplinary';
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

        $validated = $this->validate([
            'disciplinaryForm.actionType' => ['required', 'string', 'max:100'],
            'disciplinaryForm.incidentDate' => ['nullable', 'date'],
            'disciplinaryForm.actionDate' => ['required', 'date'],
            'disciplinaryForm.orderReference' => ['nullable', 'string', 'max:150'],
            'disciplinaryForm.severity' => ['nullable', 'string', 'max:50'],
            'disciplinaryForm.description' => ['nullable', 'string'],
            'disciplinaryForm.status' => ['required', 'string', 'max:50'],
            'disciplinaryForm.remarks' => ['nullable', 'string'],
            'disciplinaryDocumentFile' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $documentPath = HrmsEmployeeRecordStorage::storeDisciplinaryDocument(
            (int) $employee->getKey(),
            $this->disciplinaryDocumentFile,
        );

        HrmsEmployeeDisciplinaryAction::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'actionType' => $validated['disciplinaryForm']['actionType'],
            'incidentDate' => $validated['disciplinaryForm']['incidentDate'] ?: null,
            'actionDate' => $validated['disciplinaryForm']['actionDate'],
            'orderReference' => $validated['disciplinaryForm']['orderReference'] ?: null,
            'severity' => $validated['disciplinaryForm']['severity'] ?: null,
            'description' => $validated['disciplinaryForm']['description'] ?: null,
            'status' => $validated['disciplinaryForm']['status'],
            'remarks' => $validated['disciplinaryForm']['remarks'] ?: null,
            'documentPath' => $documentPath,
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Disciplinary action recorded for :name.', ['name' => $employee->full_name]));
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
        return HrmsOfficeScope::dropdownOptions();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function designationOptionsForActionModals(): array
    {
        return HrmsDesignation::query()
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
