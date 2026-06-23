<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDeputationPeriod;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeInterTransfer;
use App\Models\HrmsOrgRegionalOffice;
use App\Support\HrmsEmployeeRecordStorage;
use Illuminate\Support\Facades\DB;
trait ManagesHrmsEmployeeActionModals
{
    public ?int $actionEmployeeId = null;

    public string $actionEmployeeLabel = '';

    public ?string $activeEmployeeActionModal = null;

    /** @var array<string, mixed> */
    public array $disciplinaryForm = [];

    /** @var array<string, mixed> */
    public array $interTransferForm = [];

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
            'inter_transfer' => $this->initializeInterTransferForm(),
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
        $this->interTransferForm = [];
        $this->deputationForm = [];
        $this->disciplinaryDocumentFile = null;
    }

    protected function resetEmployeeActionForms(): void
    {
        $this->disciplinaryForm = [];
        $this->interTransferForm = [];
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

    protected function initializeInterTransferForm(): void
    {
        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);

        $this->interTransferForm = [
            'fromRegionalOfficeId' => $employee?->orgRegionalOfficeId ? (string) $employee->orgRegionalOfficeId : '',
            'toRegionalOfficeId' => '',
            'fromDesignationId' => $employee?->designationId ? (string) $employee->designationId : '',
            'toDesignationId' => '',
            'orderNumber' => '',
            'orderDate' => now()->format('Y-m-d'),
            'effectiveDate' => '',
            'reason' => '',
            'status' => 'pending',
            'remarks' => '',
        ];
        $this->activeEmployeeActionModal = 'inter_transfer';
    }

    protected function initializeDeputationForm(): void
    {
        $employee = HrmsEmployee::query()->with('designation')->find($this->actionEmployeeId);

        $this->deputationForm = [
            'direction' => 'outgoing',
            'parentOrgId' => '',
            'borrowingOrgId' => '',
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

    public function saveInterTransferAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record inter-transfers.'));

            return;
        }

        $validated = $this->validate([
            'interTransferForm.fromRegionalOfficeId' => ['nullable', 'integer'],
            'interTransferForm.toRegionalOfficeId' => ['required', 'integer'],
            'interTransferForm.fromDesignationId' => ['nullable', 'integer'],
            'interTransferForm.toDesignationId' => ['nullable', 'integer'],
            'interTransferForm.orderNumber' => ['nullable', 'string', 'max:100'],
            'interTransferForm.orderDate' => ['nullable', 'date'],
            'interTransferForm.effectiveDate' => ['required', 'date'],
            'interTransferForm.reason' => ['nullable', 'string'],
            'interTransferForm.status' => ['required', 'string', 'max:50'],
            'interTransferForm.remarks' => ['nullable', 'string'],
        ]);

        $fromOffice = filled($validated['interTransferForm']['fromRegionalOfficeId'] ?? null)
            ? (int) $validated['interTransferForm']['fromRegionalOfficeId']
            : null;
        $toOffice = (int) $validated['interTransferForm']['toRegionalOfficeId'];

        if ($fromOffice !== null && $fromOffice === $toOffice) {
            $this->addError('interTransferForm.toRegionalOfficeId', __('Destination office must differ from the origin office.'));

            return;
        }

        HrmsEmployeeInterTransfer::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'fromRegionalOfficeId' => filled($validated['interTransferForm']['fromRegionalOfficeId'] ?? null)
                ? (int) $validated['interTransferForm']['fromRegionalOfficeId']
                : null,
            'toRegionalOfficeId' => (int) $validated['interTransferForm']['toRegionalOfficeId'],
            'fromDesignationId' => filled($validated['interTransferForm']['fromDesignationId'] ?? null)
                ? (int) $validated['interTransferForm']['fromDesignationId']
                : null,
            'toDesignationId' => filled($validated['interTransferForm']['toDesignationId'] ?? null)
                ? (int) $validated['interTransferForm']['toDesignationId']
                : null,
            'orderNumber' => $validated['interTransferForm']['orderNumber'] ?: null,
            'orderDate' => $validated['interTransferForm']['orderDate'] ?: null,
            'effectiveDate' => $validated['interTransferForm']['effectiveDate'],
            'reason' => $validated['interTransferForm']['reason'] ?: null,
            'status' => $validated['interTransferForm']['status'],
            'remarks' => $validated['interTransferForm']['remarks'] ?: null,
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Inter-transfer action recorded for :name.', ['name' => $employee->full_name]));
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
            'deputationForm.parentOrgId' => ['nullable', 'integer'],
            'deputationForm.borrowingOrgId' => ['nullable', 'integer'],
            'deputationForm.positionAtDeparture' => ['nullable', 'string', 'max:255'],
            'deputationForm.initialPeriodFrom' => ['required', 'date'],
            'deputationForm.initialPeriodTo' => ['required', 'date', 'after_or_equal:deputationForm.initialPeriodFrom'],
            'deputationForm.extendedPeriodFrom' => ['nullable', 'date'],
            'deputationForm.extendedPeriodTo' => ['nullable', 'date', 'after_or_equal:deputationForm.extendedPeriodFrom'],
            'deputationForm.status' => ['required', 'string', 'max:50'],
        ]);

        HrmsDeputationPeriod::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'direction' => $validated['deputationForm']['direction'] ?: null,
            'parentOrgId' => filled($validated['deputationForm']['parentOrgId'] ?? null)
                ? (int) $validated['deputationForm']['parentOrgId']
                : null,
            'borrowingOrgId' => filled($validated['deputationForm']['borrowingOrgId'] ?? null)
                ? (int) $validated['deputationForm']['borrowingOrgId']
                : null,
            'positionAtDeparture' => $validated['deputationForm']['positionAtDeparture'] ?: null,
            'initialPeriodFrom' => $validated['deputationForm']['initialPeriodFrom'],
            'initialPeriodTo' => $validated['deputationForm']['initialPeriodTo'],
            'extendedPeriodFrom' => $validated['deputationForm']['extendedPeriodFrom'] ?: null,
            'extendedPeriodTo' => $validated['deputationForm']['extendedPeriodTo'] ?: null,
            'status' => $validated['deputationForm']['status'],
        ]);

        $this->closeEmployeeActionModal();
        $this->setEmployeeActionAlert('success', __('Deputation action recorded for :name.', ['name' => $employee->full_name]));
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function regionalOfficeOptionsForActionModals(): array
    {
        return HrmsOrgRegionalOffice::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($office) => ['id' => (string) $office->id, 'name' => $office->name])
            ->all();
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

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function externalDeptOptionsForActionModals(): array
    {
        if (! DB::getSchemaBuilder()->hasTable('hrms_external_depts')) {
            return [];
        }

        return DB::table('hrms_external_depts')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])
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
