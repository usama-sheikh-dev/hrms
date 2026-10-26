<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsOrgDepartment;
use App\Models\HrmsOrgDeputyDirector;
use App\Support\HrmsDeputyDirectorSeatCapacity;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait InteractsWithHrmsOrgDeputyDirectorDesignation
{
    public function deputyDirectorDesignationSelectOptions(): array
    {
        if (! $this->isDeputyDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsDeputyDirectorSeatCapacity::designationSelectOptions(
            $this->currentDeputyDirectorTierId(),
            $this->currentDeputyDirectorDesignationId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    public function deputyDirectorDepartmentSelectOptions(): array
    {
        if (! $this->isDeputyDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsOrgDepartment::selectOptions();
    }

    protected function isDeputyDirectorOrganogramLevel(): bool
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        return $level === HrmsOrganogram::LEVEL_SUB_SECTION_1;
    }

    protected function currentDeputyDirectorTierId(): ?int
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

    protected function currentDeputyDirectorDesignationId(): ?int
    {
        $fromForm = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if ($fromForm) {
            return $fromForm;
        }

        $tierId = $this->currentDeputyDirectorTierId();
        if (! $tierId) {
            return null;
        }

        $designationId = HrmsOrgDeputyDirector::query()->whereKey($tierId)->value('designationId');

        return $designationId ? (int) $designationId : null;
    }

    protected function hydrateDeputyDirectorDesignationFormData(): void
    {
        if (! $this->isDeputyDirectorOrganogramLevel()) {
            return;
        }

        $tierId = $this->currentDeputyDirectorTierId();
        if (! $tierId) {
            $this->data['designationId'] = $this->data['designationId'] ?? null;
            $this->data['departmentId'] = $this->data['departmentId'] ?? null;

            return;
        }

        $row = HrmsOrgDeputyDirector::query()->whereKey($tierId)->first(['designationId', 'departmentId']);
        $this->data['designationId'] = filled($row?->designationId) ? (string) $row->designationId : null;
        $this->data['departmentId'] = filled($row?->departmentId) ? (string) $row->departmentId : null;
        $this->applyDeputyDirectorDepartmentNameFromForm();
    }

    protected function applyDeputyDirectorDepartmentNameFromForm(): void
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
    protected function deputyDirectorDesignationValidationRules(): array
    {
        if (! $this->isDeputyDirectorOrganogramLevel()) {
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
    protected function assertDeputyDirectorDesignationWithinSanctionedStrength(): void
    {
        if (! $this->isDeputyDirectorOrganogramLevel()) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : 0;

        if (($this->data['status'] ?? '') === 'inactive') {
            if (! HrmsDeputyDirectorSeatCapacity::isEligibleDeputyDirectorDesignation($designationId)) {
                throw ValidationException::withMessages([
                    'data.designationId' => __('Select a Regular designation whose org type is Deputy Director.'),
                ]);
            }

            return;
        }

        HrmsDeputyDirectorSeatCapacity::assertCanAssignDesignation(
            $designationId,
            $this->currentDeputyDirectorTierId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    protected function syncDeputyDirectorDesignationIdToTier(): void
    {
        if (! $this->isDeputyDirectorOrganogramLevel() || ! method_exists($this, 'getRecord')) {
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

        HrmsOrgDeputyDirector::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
            'departmentId' => $departmentId,
        ]);
    }
}
