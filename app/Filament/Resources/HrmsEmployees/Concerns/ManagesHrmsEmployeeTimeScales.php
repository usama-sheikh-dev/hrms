<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Support\HrmsEmployeeTimeScale;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsOfficeScope;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

/**
 * More → Time Scale module: form state, confirmation preview, and transactional save.
 */
trait ManagesHrmsEmployeeTimeScales
{
    /** @var array<string, mixed> */
    public array $timeScaleForm = [];

    public int $timeScaleFormEpoch = 0;

    public bool $timeScaleFormBlocked = false;

    public string $timeScaleFormBlockedMessage = '';

    public bool $timeScaleConfirmOpen = false;

    /** @var array<string, mixed> */
    public array $timeScaleImpact = [];

    protected function initializeTimeScaleForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'employeeType',
                'designation.payScale',
                'timeScalePayScale',
                'currentPosting.placeOfPosting',
                'currentPosting.designation',
                'deathCases',
                'timeScales' => fn ($q) => $q->orderByDesc('effectiveDate')->orderByDesc('id'),
            ])
            ->find($this->actionEmployeeId);

        if (! $employee) {
            return;
        }

        $this->syncActionRelationOnRecord('timeScales', $employee->timeScales);
        $this->timeScaleConfirmOpen = false;
        $this->timeScaleImpact = [];
        $this->timeScaleFormEpoch++;

        if (! HrmsEmployeeResource::canEdit($employee)) {
            $this->timeScaleFormBlocked = true;
            $this->timeScaleFormBlockedMessage = __('You do not have permission to grant Time Scale for this employee.');
            $this->timeScaleForm = ['info' => $this->timeScaleEmployeeInfoSnapshot($employee)];
            $this->activeEmployeeActionModal = 'time_scale';

            return;
        }

        if (! HrmsEmployeeTimeScale::isEligible($employee)) {
            $this->timeScaleFormBlocked = true;
            if (! $employee->isCurrentlyActive()) {
                $this->timeScaleFormBlockedMessage = __('Time Scale is only available for active employees.');
            } elseif ($employee->deathCases->isNotEmpty()) {
                $this->timeScaleFormBlockedMessage = __('Time Scale is not available for deceased employees.');
            } elseif (! filled($employee->designationId)) {
                $this->timeScaleFormBlockedMessage = __('Assign a designation before granting Time Scale.');
            } else {
                $this->timeScaleFormBlockedMessage = __('Time Scale is only available for Regular and Deputation employees.');
            }
            $this->timeScaleForm = ['info' => $this->timeScaleEmployeeInfoSnapshot($employee)];
            $this->activeEmployeeActionModal = 'time_scale';

            return;
        }

        $current = HrmsEmployeeTimeScale::effectivePayScale($employee);
        $designationScale = HrmsEmployeeTimeScale::designationPayScale($employee);
        $hasHigher = HrmsEmployeeTimeScale::hasHigherPayScale($employee);

        $this->timeScaleFormBlocked = false;
        $this->timeScaleFormBlockedMessage = '';

        if (! $hasHigher) {
            $this->timeScaleFormBlocked = true;
            $this->timeScaleFormBlockedMessage = __(
                'No higher pay scale is available for this employment type. Time Scale cannot be granted.'
            );
        }

        $this->timeScaleForm = [
            'info' => $this->timeScaleEmployeeInfoSnapshot($employee),
            'effectiveDate' => '',
            'currentPayScaleGrade' => trim((string) ($current?->name ?? '')),
            'designationPayScaleGrade' => trim((string) ($designationScale?->name ?? '')),
            'payScaleId' => '',
            'remarks' => '',
        ];
        $this->activeEmployeeActionModal = 'time_scale';
    }

    /**
     * Higher BPS options only for the Time Scale dropdown.
     *
     * @return array<int, string>
     */
    public function timeScalePayScaleOptions(): array
    {
        if ($this->actionEmployeeId === null) {
            return [];
        }

        $employee = HrmsEmployee::query()
            ->with(['designation.payScale', 'timeScalePayScale'])
            ->find($this->actionEmployeeId);

        if (! $employee) {
            return [];
        }

        return HrmsEmployeeTimeScale::payScaleSelectOptions($employee);
    }

    /**
     * @return array<string, string>
     */
    protected function timeScaleEmployeeInfoSnapshot(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'employeeType',
            'designation.payScale',
            'timeScalePayScale',
            'currentPosting.placeOfPosting',
            'currentPosting.designation',
        ]);

        $posting = $employee->currentPosting;
        $office = '—';
        if ($posting) {
            $scope = (string) ($posting->officeScope ?? '');
            $officeName = trim((string) ($posting->placeOfPosting?->name ?? ''));
            $scopeLabel = filled($scope) ? HrmsOfficeScope::label($scope) : '';
            $office = $officeName !== ''
                ? ($scopeLabel !== '—' && $scopeLabel !== '' ? $scopeLabel.' · '.$officeName : $officeName)
                : ($scopeLabel !== '' ? $scopeLabel : '—');
        } else {
            $path = trim(HrmsEmployeeViewData::placementPath($employee));
            if ($path !== '') {
                $office = $path;
            }
        }

        $designation = trim((string) ($employee->designation?->name ?? ''));
        $designationBps = trim((string) (HrmsEmployeeTimeScale::designationPayScale($employee)?->name ?? '')) ?: '—';
        $effectiveBps = trim((string) (HrmsEmployeeTimeScale::effectivePayScale($employee)?->name ?? '')) ?: '—';
        $timeScaleBps = trim((string) ($employee->timeScalePayScale?->name ?? ''));

        return [
            'name' => trim((string) $employee->full_name) ?: '—',
            'employeeCode' => trim((string) ($employee->employeeCode ?? $employee->empNumber ?? '')) ?: '—',
            'employmentType' => trim((string) ($employee->employeeType?->name ?? '')) ?: '—',
            'designation' => $designation !== '' ? $designation : '—',
            'designationPayScale' => $designationBps,
            'effectivePayScale' => $effectiveBps,
            'timeScalePayScale' => $timeScaleBps !== '' ? $timeScaleBps : __('None'),
            'joiningDate' => $employee->joiningDate?->format('d-m-Y') ?: '—',
            'currentOffice' => $office,
            'postStartDate' => $posting?->dateFrom?->format('d-m-Y') ?: '—',
            'status' => $employee->isCurrentlyActive() ? __('Active') : __('Inactive'),
        ];
    }

    public function updatedTimeScaleFormEffectiveDate(): void
    {
        $parsed = $this->parsePostingDateInput($this->timeScaleForm['effectiveDate'] ?? null);
        $this->timeScaleForm['effectiveDate'] = $this->formatPostingDateForForm($parsed);
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function reviewTimeScaleAction(): void
    {
        if ($this->actionEmployeeId === null || $this->timeScaleFormBlocked) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['deathCases', 'designation.payScale', 'timeScalePayScale'])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to grant Time Scale for this employee.'));

            return;
        }

        $this->timeScaleForm['effectiveDate'] = $this->parsePostingDateInput(
            $this->timeScaleForm['effectiveDate'] ?? null
        ) ?? '';

        $optionIds = array_map('intval', array_keys($this->timeScalePayScaleOptions()));

        try {
            $this->validate([
                'timeScaleForm.effectiveDate' => ['required', 'date', 'after_or_equal:today'],
                'timeScaleForm.payScaleId' => ['required', 'integer', Rule::in($optionIds)],
                'timeScaleForm.remarks' => ['nullable', 'string', 'max:2000'],
            ], [
                'timeScaleForm.effectiveDate.after_or_equal' => __('Time Scale effective date cannot be in the past.'),
                'timeScaleForm.payScaleId.in' => __('Select a higher pay scale (BPS) than the current effective BPS.'),
            ], [
                'timeScaleForm.effectiveDate' => __('Effective date'),
                'timeScaleForm.payScaleId' => __('Granted Time Scale (BPS)'),
                'timeScaleForm.remarks' => __('Remarks'),
            ]);

            $this->timeScaleImpact = HrmsEmployeeTimeScale::previewImpact(
                $employee,
                (string) $this->timeScaleForm['effectiveDate'],
                (int) $this->timeScaleForm['payScaleId'],
                trim((string) ($this->timeScaleForm['remarks'] ?? '')) ?: null,
            );
            $this->timeScaleConfirmOpen = true;
            $this->timeScaleForm['effectiveDate'] = $this->formatPostingDateForForm(
                $this->timeScaleForm['effectiveDate']
            );
            $this->dispatch('hrms-flatpickr-refresh');
        } catch (ValidationException $e) {
            $this->timeScaleConfirmOpen = false;
            $this->timeScaleImpact = [];
            $this->timeScaleForm['effectiveDate'] = $this->formatPostingDateForForm(
                $this->timeScaleForm['effectiveDate'] ?? null
            );
            $this->dispatch('hrms-flatpickr-refresh');
            throw $e;
        }
    }

    public function cancelTimeScaleConfirm(): void
    {
        $this->timeScaleConfirmOpen = false;
        $this->timeScaleImpact = [];
    }

    public function confirmTimeScaleAction(): void
    {
        if ($this->actionEmployeeId === null || $this->timeScaleFormBlocked || ! $this->timeScaleConfirmOpen) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['deathCases', 'designation.payScale', 'timeScalePayScale'])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to grant Time Scale for this employee.'));
            $this->cancelTimeScaleConfirm();

            return;
        }

        $effectiveDate = $this->parsePostingDateInput($this->timeScaleForm['effectiveDate'] ?? null) ?? '';
        $payScaleId = (int) ($this->timeScaleForm['payScaleId'] ?? 0);

        try {
            HrmsEmployeeTimeScale::grant(
                $employee,
                $effectiveDate,
                $payScaleId,
                trim((string) ($this->timeScaleForm['remarks'] ?? '')) ?: null,
            );
        } catch (ValidationException $e) {
            $this->cancelTimeScaleConfirm();
            $this->timeScaleForm['effectiveDate'] = $this->formatPostingDateForForm($effectiveDate);
            $this->dispatch('hrms-flatpickr-refresh');
            throw $e;
        }

        $this->timeScaleConfirmOpen = false;
        $this->timeScaleImpact = [];

        $name = trim((string) $employee->full_name) ?: __('employee');
        $this->setEmployeeActionAlert(
            'success',
            __('Time Scale granted for :name. Designation and posting were not changed.', ['name' => $name])
        );
    }
}
