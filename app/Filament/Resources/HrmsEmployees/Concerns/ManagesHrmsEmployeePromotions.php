<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeCharge;
use App\Support\HrmsEmployeeEmploymentTypeChange;
use App\Support\HrmsEmployeePromotion;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsOfficeScope;
use Illuminate\Validation\ValidationException;

/**
 * More → Promotion module: form state, confirmation preview, and transactional save.
 */
trait ManagesHrmsEmployeePromotions
{
    /** @var array<string, mixed> */
    public array $promotionForm = [];

    public int $promotionFormEpoch = 0;

    public bool $promotionFormBlocked = false;

    public string $promotionFormBlockedMessage = '';

    public bool $promotionConfirmOpen = false;

    /** @var array<string, mixed> */
    public array $promotionImpact = [];

    protected function initializePromotionForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'employeeType',
                'designation.payScale',
                'currentPosting.placeOfPosting',
                'currentPosting.designation',
                'charges.chargeType',
                'extensions',
                'deathCases',
                'promotions' => fn ($q) => $q->orderByDesc('promotionDate')->orderByDesc('id'),
            ])
            ->find($this->actionEmployeeId);

        if (! $employee) {
            return;
        }

        $this->syncActionRelationOnRecord('promotions', $employee->promotions);
        $this->promotionConfirmOpen = false;
        $this->promotionImpact = [];
        $this->promotionFormEpoch++;

        if (! HrmsEmployeeResource::canEdit($employee)) {
            $this->promotionFormBlocked = true;
            $this->promotionFormBlockedMessage = __('You do not have permission to promote this employee.');
            $this->promotionForm = ['info' => $this->promotionEmployeeInfoSnapshot($employee)];
            $this->activeEmployeeActionModal = 'promotion';

            return;
        }

        if (! HrmsEmployeePromotion::isEligible($employee)) {
            $this->promotionFormBlocked = true;
            if (! $employee->isCurrentlyActive()) {
                $this->promotionFormBlockedMessage = __('Promotion is only available for active employees.');
            } elseif ($employee->deathCases->isNotEmpty()) {
                $this->promotionFormBlockedMessage = __('Promotion is not available for deceased employees.');
            } else {
                $this->promotionFormBlockedMessage = __('Promotion is only available for Regular and Deputation employees.');
            }
            $this->promotionForm = ['info' => $this->promotionEmployeeInfoSnapshot($employee)];
            $this->activeEmployeeActionModal = 'promotion';

            return;
        }

        $this->promotionFormBlocked = false;
        $this->promotionFormBlockedMessage = '';
        $this->promotionForm = [
            'info' => $this->promotionEmployeeInfoSnapshot($employee),
            'promotionDate' => '',
            'designationId' => '',
            'payScaleGrade' => '',
        ];
        $this->activeEmployeeActionModal = 'promotion';
    }

    /**
     * @return array<string, string>
     */
    protected function promotionEmployeeInfoSnapshot(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'employeeType',
            'designation.payScale',
            'currentPosting.placeOfPosting',
            'currentPosting.designation',
            'charges.chargeType',
            'extensions',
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
        $payScale = trim((string) ($employee->resolvedPayScaleGrade() ?? '')) ?: '—';

        $activeCharges = $employee->charges
            ->filter(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive())
            ->values();
        $chargesLabel = $activeCharges->isEmpty()
            ? __('None')
            : $activeCharges
                ->map(static function (HrmsEmployeeCharge $row): string {
                    $label = $row->chargeTypeLabel();
                    $from = $row->startDate?->format('d-m-Y');
                    $to = $row->endDate?->format('d-m-Y');

                    if ($from && $to) {
                        return $label.' ('.$from.' – '.$to.')';
                    }
                    if ($from) {
                        return $label.' ('.$from.')';
                    }

                    return $label;
                })
                ->implode(', ');

        $extension = HrmsEmployeePromotion::activeExtension($employee);
        $extensionLabel = __('None');
        if ($extension) {
            $from = $extension->extensionFrom?->format('d-m-Y') ?: '—';
            $to = $extension->extensionTo?->format('d-m-Y') ?: '—';
            $extensionLabel = $from.' – '.$to;
        }

        $status = $employee->isCurrentlyActive() ? __('Active') : __('Inactive');

        return [
            'name' => trim((string) $employee->full_name) ?: '—',
            'employeeCode' => trim((string) ($employee->employeeCode ?? $employee->empNumber ?? '')) ?: '—',
            'employmentType' => trim((string) ($employee->employeeType?->name ?? '')) ?: '—',
            'designation' => $designation !== '' ? $designation : '—',
            'payScale' => $payScale,
            'joiningDate' => $employee->joiningDate?->format('d-m-Y') ?: '—',
            'currentOffice' => $office,
            'postStartDate' => $posting?->dateFrom?->format('d-m-Y') ?: '—',
            'activeCharges' => $chargesLabel,
            'activeExtension' => $extensionLabel,
            'status' => $status,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function promotionDesignationOptions(): array
    {
        $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
        if (! $employee) {
            return [];
        }

        $options = HrmsDesignation::selectOptionsForEmployeeType(
            $employee->employeeTypeId,
            null,
            false,
        );

        $currentId = (string) ((int) ($employee->designationId ?? 0));
        if ($currentId !== '0' && array_key_exists($currentId, $options)) {
            unset($options[$currentId]);
        }

        return $options;
    }

    public function updatedPromotionFormDesignationId(): void
    {
        $this->resetErrorBag('promotionForm.designationId');

        $designationId = filled($this->promotionForm['designationId'] ?? null)
            ? (int) $this->promotionForm['designationId']
            : 0;

        $this->promotionForm['payScaleGrade'] = HrmsEmployeeEmploymentTypeChange::payScaleGradeForDesignation(
            $designationId > 0 ? $designationId : null
        ) ?? '';

        if ($designationId > 0) {
            if (! filled($this->promotionForm['payScaleGrade'])) {
                $this->addError(
                    'promotionForm.designationId',
                    __('The selected designation has no pay scale configured in Settings. Set the designation pay scale before promoting.')
                );
            } else {
                $employee = HrmsEmployee::query()->find($this->actionEmployeeId);
                $designation = HrmsDesignation::query()
                    ->with(['payScale:id,name'])
                    ->whereKey($designationId)
                    ->first();

                if ($employee && $designation) {
                    try {
                        HrmsEmployeePromotion::assertCadreVacancy(
                            $employee,
                            $designation,
                            'promotionForm.designationId',
                        );
                    } catch (ValidationException $e) {
                        $messages = $e->errors()['promotionForm.designationId'] ?? [];
                        foreach ($messages as $message) {
                            $this->addError('promotionForm.designationId', (string) $message);
                        }
                    }
                }
            }
        }

        $this->promotionFormEpoch++;
    }

    public function updatedPromotionFormPromotionDate(): void
    {
        $parsed = $this->parsePostingDateInput($this->promotionForm['promotionDate'] ?? null);
        $this->promotionForm['promotionDate'] = $this->formatPostingDateForForm($parsed);
        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * Validate and open the confirmation popup (no DB write yet).
     */
    public function reviewPromotionAction(): void
    {
        if ($this->actionEmployeeId === null || $this->promotionFormBlocked) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['deathCases', 'designation.payScale', 'currentPosting', 'charges.chargeType', 'extensions'])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to promote this employee.'));

            return;
        }

        $this->promotionForm['promotionDate'] = $this->parsePostingDateInput(
            $this->promotionForm['promotionDate'] ?? null
        ) ?? '';

        try {
            $this->validate([
                'promotionForm.promotionDate' => ['required', 'date', 'after_or_equal:today'],
                'promotionForm.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            ], [
                'promotionForm.promotionDate.after_or_equal' => __('Promotion date cannot be in the past.'),
            ], [
                'promotionForm.promotionDate' => __('Promotion date'),
                'promotionForm.designationId' => __('New designation'),
            ]);

            $designationId = (int) ($this->promotionForm['designationId'] ?? 0);
            $payScale = HrmsEmployeeEmploymentTypeChange::payScaleGradeForDesignation($designationId);
            $this->promotionForm['payScaleGrade'] = $payScale ?? '';

            if (! filled($payScale)) {
                throw ValidationException::withMessages([
                    'promotionForm.designationId' => __(
                        'The selected designation has no pay scale configured in Settings. Set the designation pay scale before promoting.'
                    ),
                ]);
            }

            $this->promotionImpact = HrmsEmployeePromotion::previewImpact(
                $employee,
                (string) $this->promotionForm['promotionDate'],
                $designationId,
            );
            $this->promotionConfirmOpen = true;
            $this->promotionForm['promotionDate'] = $this->formatPostingDateForForm(
                $this->promotionForm['promotionDate']
            );
            $this->dispatch('hrms-flatpickr-refresh');
        } catch (ValidationException $e) {
            $this->promotionConfirmOpen = false;
            $this->promotionImpact = [];
            $this->promotionForm['promotionDate'] = $this->formatPostingDateForForm(
                $this->promotionForm['promotionDate'] ?? null
            );
            $this->dispatch('hrms-flatpickr-refresh');
            throw $e;
        }
    }

    public function cancelPromotionConfirm(): void
    {
        $this->promotionConfirmOpen = false;
        $this->promotionImpact = [];
    }

    /**
     * Final confirm — perform the promotion transaction.
     */
    public function confirmPromotionAction(): void
    {
        if ($this->actionEmployeeId === null || $this->promotionFormBlocked || ! $this->promotionConfirmOpen) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with([
                'deathCases',
                'designation.payScale',
                'currentPosting.placeOfPosting',
                'currentPosting.designation',
                'currentPosting.opsDesignation',
                'charges.chargeType',
                'extensions',
            ])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to promote this employee.'));
            $this->cancelPromotionConfirm();

            return;
        }

        $promotionDate = $this->parsePostingDateInput($this->promotionForm['promotionDate'] ?? null) ?? '';
        $designationId = (int) ($this->promotionForm['designationId'] ?? 0);

        try {
            HrmsEmployeePromotion::promote($employee, $promotionDate, $designationId);
        } catch (ValidationException $e) {
            $this->cancelPromotionConfirm();
            $this->promotionForm['promotionDate'] = $this->formatPostingDateForForm($promotionDate);
            $this->dispatch('hrms-flatpickr-refresh');
            throw $e;
        }

        $this->promotionConfirmOpen = false;
        $this->promotionImpact = [];

        // Special case: after promotion, send the user to Posting/Transfer (not stay on promotion).
        $name = trim((string) $employee->full_name) ?: __('employee');
        session()->flash('alertType', 'success');
        session()->flash(
            'alertMessage',
            __('Promotion saved for :name. Please create the new posting.', ['name' => $name])
        );

        $this->redirect(HrmsEmployeeResource::getUrl('module', [
            'record' => $employee,
            'module' => 'posting',
        ]), navigate: false);
    }
}
