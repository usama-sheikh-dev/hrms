<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgDepartment;
use App\Support\HrmsAssistantDirectorSeatCapacity;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait InteractsWithHrmsOrgAssistantDirectorDesignation
{
    public function assistantDirectorDesignationSelectOptions(): array
    {
        if (! $this->isAssistantDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsAssistantDirectorSeatCapacity::designationSelectOptions(
            $this->currentAssistantDirectorTierId(),
            $this->currentAssistantDirectorDesignationId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    public function assistantDirectorDepartmentSelectOptions(): array
    {
        if (! $this->isAssistantDirectorOrganogramLevel()) {
            return [];
        }

        return HrmsOrgDepartment::selectOptions();
    }

    protected function isAssistantDirectorOrganogramLevel(): bool
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        return $level === HrmsOrganogram::LEVEL_SUB_SECTION_2;
    }

    protected function currentAssistantDirectorTierId(): ?int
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

    protected function currentAssistantDirectorDesignationId(): ?int
    {
        $fromForm = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if ($fromForm) {
            return $fromForm;
        }

        $tierId = $this->currentAssistantDirectorTierId();
        if (! $tierId) {
            return null;
        }

        $designationId = HrmsOrgAssistantDirector::query()->whereKey($tierId)->value('designationId');

        return $designationId ? (int) $designationId : null;
    }

    protected function hydrateAssistantDirectorDesignationFormData(): void
    {
        if (! $this->isAssistantDirectorOrganogramLevel()) {
            return;
        }

        $tierId = $this->currentAssistantDirectorTierId();
        if (! $tierId) {
            $this->data['designationId'] = $this->data['designationId'] ?? null;
            $this->data['departmentId'] = $this->data['departmentId'] ?? null;

            return;
        }

        $row = HrmsOrgAssistantDirector::query()->whereKey($tierId)->first(['designationId', 'departmentId']);
        $this->data['designationId'] = filled($row?->designationId) ? (string) $row->designationId : null;
        $this->data['departmentId'] = filled($row?->departmentId) ? (string) $row->departmentId : null;
        $this->applyAssistantDirectorDepartmentNameFromForm();
    }

    protected function applyAssistantDirectorDepartmentNameFromForm(): void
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
    protected function assistantDirectorDesignationValidationRules(): array
    {
        if (! $this->isAssistantDirectorOrganogramLevel()) {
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
    protected function assertAssistantDirectorDesignationWithinSanctionedStrength(): void
    {
        if (! $this->isAssistantDirectorOrganogramLevel()) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : 0;

        if (($this->data['status'] ?? '') === 'inactive') {
            if (! HrmsAssistantDirectorSeatCapacity::isEligibleAssistantDirectorDesignation($designationId)) {
                throw ValidationException::withMessages([
                    'data.designationId' => __('Select a Regular designation whose org type is Assistant Director.'),
                ]);
            }

            return;
        }

        HrmsAssistantDirectorSeatCapacity::assertCanAssignDesignation(
            $designationId,
            $this->currentAssistantDirectorTierId(),
            $this->organogramSeatPlacementForCapacity(),
        );
    }

    protected function syncAssistantDirectorDesignationIdToTier(): void
    {
        if (! $this->isAssistantDirectorOrganogramLevel() || ! method_exists($this, 'getRecord')) {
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

        HrmsOrgAssistantDirector::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
            'departmentId' => $departmentId,
        ]);
    }
}
