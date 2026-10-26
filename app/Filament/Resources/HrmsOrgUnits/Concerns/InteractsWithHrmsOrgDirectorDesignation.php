<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsOrgDepartment;
use App\Models\HrmsOrgDirector;
use App\Support\HrmsDirectorSeatCapacity;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait InteractsWithHrmsOrgDirectorDesignation
{
    public function directorDesignationSelectOptions(): array
    {
        if (! $this->isDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsDirectorSeatCapacity::designationSelectOptions(
            $this->currentDirectorTierId(),
            $this->currentDirectorDesignationId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    public function directorDepartmentSelectOptions(): array
    {
        if (! $this->isDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsOrgDepartment::selectOptions();
    }

    protected function isDirectorOrganogramLevel(): bool
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        return $level === HrmsOrganogram::LEVEL_SECTION;
    }

    protected function currentDirectorTierId(): ?int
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

    protected function currentDirectorDesignationId(): ?int
    {
        $fromForm = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if ($fromForm) {
            return $fromForm;
        }

        $tierId = $this->currentDirectorTierId();
        if (! $tierId) {
            return null;
        }

        $designationId = HrmsOrgDirector::query()->whereKey($tierId)->value('designationId');

        return $designationId ? (int) $designationId : null;
    }

    protected function hydrateDirectorDesignationFormData(): void
    {
        if (! $this->isDirectorOrganogramLevel()) {
            return;
        }

        $tierId = $this->currentDirectorTierId();
        if (! $tierId) {
            $this->data['designationId'] = $this->data['designationId'] ?? null;
            $this->data['departmentId'] = $this->data['departmentId'] ?? null;

            return;
        }

        $director = HrmsOrgDirector::query()->whereKey($tierId)->first(['designationId', 'departmentId']);
        $this->data['designationId'] = filled($director?->designationId) ? (string) $director->designationId : null;
        $this->data['departmentId'] = filled($director?->departmentId) ? (string) $director->departmentId : null;
        $this->applyDirectorDepartmentNameFromForm();
    }

    protected function applyDirectorDepartmentNameFromForm(): void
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
    protected function directorDesignationValidationRules(): array
    {
        if (! $this->isDirectorOrganogramLevel()) {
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
    protected function assertDirectorDesignationWithinSanctionedStrength(): void
    {
        if (! $this->isDirectorOrganogramLevel()) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : 0;

        if (($this->data['status'] ?? '') === 'inactive') {
            if (! HrmsDirectorSeatCapacity::isEligibleDirectorDesignation($designationId)) {
                throw ValidationException::withMessages([
                    'data.designationId' => __('Select a Regular designation whose org type is Director.'),
                ]);
            }

            return;
        }

        HrmsDirectorSeatCapacity::assertCanAssignDesignation(
            $designationId,
            $this->currentDirectorTierId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    protected function syncDirectorDesignationIdToTier(): void
    {
        if (! $this->isDirectorOrganogramLevel() || ! method_exists($this, 'getRecord')) {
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

        HrmsOrgDirector::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
            'departmentId' => $departmentId,
        ]);
    }
}
