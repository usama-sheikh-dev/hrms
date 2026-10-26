<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsOrgDepartment;
use App\Models\HrmsOrgWing;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use App\Support\HrmsWingSeatCapacity;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait InteractsWithHrmsOrgWingDesignation
{
    public function wingDesignationSelectOptions(): array
    {
        if (! $this->isWingOrganogramLevel()) {
            return [];
        }

        return HrmsWingSeatCapacity::designationSelectOptions(
            $this->currentWingTierId(),
            $this->currentWingDesignationId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    public function wingDepartmentSelectOptions(): array
    {
        if (! $this->isWingOrganogramLevel()) {
            return [];
        }

        return HrmsOrgDepartment::selectOptions();
    }

    protected function isWingOrganogramLevel(): bool
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        return $level === HrmsOrganogram::LEVEL_WING;
    }

    protected function currentWingTierId(): ?int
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

    protected function currentWingDesignationId(): ?int
    {
        $fromForm = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if ($fromForm) {
            return $fromForm;
        }

        $tierId = $this->currentWingTierId();
        if (! $tierId) {
            return null;
        }

        $designationId = HrmsOrgWing::query()->whereKey($tierId)->value('designationId');

        return $designationId ? (int) $designationId : null;
    }

    protected function hydrateWingDesignationFormData(): void
    {
        if (! $this->isWingOrganogramLevel()) {
            return;
        }

        $tierId = $this->currentWingTierId();
        if (! $tierId) {
            $this->data['designationId'] = $this->data['designationId'] ?? null;
            $this->data['departmentId'] = $this->data['departmentId'] ?? null;

            return;
        }

        $wing = HrmsOrgWing::query()->whereKey($tierId)->first(['designationId', 'departmentId']);
        $this->data['designationId'] = filled($wing?->designationId) ? (string) $wing->designationId : null;
        $this->data['departmentId'] = filled($wing?->departmentId) ? (string) $wing->departmentId : null;
        $this->applyWingDepartmentNameFromForm();
    }

    protected function applyWingDepartmentNameFromForm(): void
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
    protected function wingDesignationValidationRules(): array
    {
        if (! $this->isWingOrganogramLevel()) {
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
    protected function assertWingDesignationWithinSanctionedStrength(): void
    {
        if (! $this->isWingOrganogramLevel()) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : 0;

        if (($this->data['status'] ?? '') === 'inactive') {
            if (! HrmsWingSeatCapacity::isEligibleWingDesignation($designationId)) {
                throw ValidationException::withMessages([
                    'data.designationId' => __('Select a Regular designation whose org type is Director General (Wing).'),
                ]);
            }

            return;
        }

        HrmsWingSeatCapacity::assertCanAssignDesignation(
            $designationId,
            $this->currentWingTierId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    protected function syncWingDesignationIdToTier(): void
    {
        if (! $this->isWingOrganogramLevel() || ! method_exists($this, 'getRecord')) {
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

        HrmsOrgWing::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
            'departmentId' => $departmentId,
        ]);
    }
}
