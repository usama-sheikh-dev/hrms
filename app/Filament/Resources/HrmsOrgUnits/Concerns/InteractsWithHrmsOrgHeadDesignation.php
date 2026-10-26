<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsOrgDepartment;
use App\Models\HrmsOrgHead;
use App\Support\HrmsHeadSeatCapacity;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait InteractsWithHrmsOrgHeadDesignation
{
    public function headDesignationSelectOptions(): array
    {
        if (! $this->isHeadOrganogramLevel()) {
            return [];
        }

        return HrmsHeadSeatCapacity::designationSelectOptions(
            $this->currentHeadTierId(),
            $this->currentHeadDesignationId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    public function headDepartmentSelectOptions(): array
    {
        if (! $this->isHeadOrganogramLevel()) {
            return [];
        }

        return HrmsOrgDepartment::selectOptions();
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        // Designation no longer drives Head display name — Department does.
    }

    public function updatedDataDepartmentId(mixed $value): void
    {
        if ($this->isHeadOrganogramLevel()) {
            $this->applyHeadDepartmentNameFromForm();

            return;
        }

        if (method_exists($this, 'isWingOrganogramLevel')
            && method_exists($this, 'applyWingDepartmentNameFromForm')
            && $this->isWingOrganogramLevel()) {
            $this->applyWingDepartmentNameFromForm();

            return;
        }

        if (method_exists($this, 'isDirectorOrganogramLevel')
            && method_exists($this, 'applyDirectorDepartmentNameFromForm')
            && $this->isDirectorOrganogramLevel()) {
            $this->applyDirectorDepartmentNameFromForm();

            return;
        }

        if (method_exists($this, 'isDeputyDirectorOrganogramLevel')
            && method_exists($this, 'applyDeputyDirectorDepartmentNameFromForm')
            && $this->isDeputyDirectorOrganogramLevel()) {
            $this->applyDeputyDirectorDepartmentNameFromForm();

            return;
        }

        if (method_exists($this, 'isAssistantDirectorOrganogramLevel')
            && method_exists($this, 'applyAssistantDirectorDepartmentNameFromForm')
            && $this->isAssistantDirectorOrganogramLevel()) {
            $this->applyAssistantDirectorDepartmentNameFromForm();
        }
    }

    protected function isHeadOrganogramLevel(): bool
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        return $level === HrmsOrganogram::LEVEL_HEAD;
    }

    protected function currentHeadTierId(): ?int
    {
        if (! method_exists($this, 'getRecord')) {
            return null;
        }

        $record = $this->getRecord();
        if (! $record || ! $record->exists) {
            return null;
        }

        $tierId = HrmsOrganogram::tierIdForRecord($record);

        return $tierId ? (int) $tierId : null;
    }

    protected function currentHeadDesignationId(): ?int
    {
        $fromForm = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if ($fromForm) {
            return $fromForm;
        }

        $tierId = $this->currentHeadTierId();
        if (! $tierId) {
            return null;
        }

        $designationId = HrmsOrgHead::query()->whereKey($tierId)->value('designationId');

        return $designationId ? (int) $designationId : null;
    }

    protected function hydrateHeadDesignationFormData(): void
    {
        if (! $this->isHeadOrganogramLevel()) {
            return;
        }

        $tierId = $this->currentHeadTierId();
        if (! $tierId) {
            $this->data['designationId'] = $this->data['designationId'] ?? null;
            $this->data['departmentId'] = $this->data['departmentId'] ?? null;

            return;
        }

        $head = HrmsOrgHead::query()->whereKey($tierId)->first(['designationId', 'departmentId']);
        $this->data['designationId'] = filled($head?->designationId) ? (string) $head->designationId : null;
        $this->data['departmentId'] = filled($head?->departmentId) ? (string) $head->departmentId : null;
    }

    protected function applyHeadDepartmentNameFromForm(): void
    {
        $departmentId = filled($this->data['departmentId'] ?? null)
            ? (int) $this->data['departmentId']
            : 0;

        if ($departmentId <= 0) {
            return;
        }

        $name = HrmsOrgDepartment::query()->whereKey($departmentId)->value('name');
        if (filled($name)) {
            $this->data['name'] = (string) $name;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function headDesignationValidationRules(): array
    {
        if (! $this->isHeadOrganogramLevel()) {
            return [];
        }

        return [
            'data.designationId' => [
                'required',
                'integer',
                Rule::exists('hrms_designations', 'id'),
            ],
            'data.departmentId' => [
                'required',
                'integer',
                Rule::exists('hrms_org_departements', 'id'),
            ],
        ];
    }

    /**
     * @throws ValidationException
     */
    protected function assertHeadDesignationWithinSanctionedStrength(): void
    {
        if (! $this->isHeadOrganogramLevel()) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : 0;

        // Inactive Heads do not occupy Sanctioned Strength seats.
        if (($this->data['status'] ?? '') === 'inactive') {
            if (! HrmsHeadSeatCapacity::isEligibleHeadDesignation($designationId)) {
                throw ValidationException::withMessages([
                    'data.designationId' => __('Select a Regular designation whose org type is Head.'),
                ]);
            }

            return;
        }

        HrmsHeadSeatCapacity::assertCanAssignDesignation(
            $designationId,
            $this->currentHeadTierId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    protected function syncHeadDesignationIdToTier(): void
    {
        if (! $this->isHeadOrganogramLevel() || ! method_exists($this, 'getRecord')) {
            return;
        }

        $record = $this->getRecord();
        if (! $record || ! $record->exists) {
            return;
        }

        $tierId = HrmsOrganogram::tierIdForRecord($record);
        if (! $tierId) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;
        $departmentId = filled($this->data['departmentId'] ?? null)
            ? (int) $this->data['departmentId']
            : null;

        HrmsOrgHead::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
            'departmentId' => $departmentId,
        ]);
    }
}
