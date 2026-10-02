<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Models\HrmsDesignation;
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
        );
    }

    public function updatedDataDesignationId(mixed $value): void
    {
        if (! $this->isHeadOrganogramLevel()) {
            return;
        }

        $designationId = filled($value) ? (int) $value : 0;
        if ($designationId <= 0) {
            return;
        }

        $name = HrmsDesignation::query()->whereKey($designationId)->value('name');
        if (filled($name)) {
            $this->data['name'] = (string) $name;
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

        $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $record->id);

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

            return;
        }

        $designationId = HrmsOrgHead::query()->whereKey($tierId)->value('designationId');
        $this->data['designationId'] = filled($designationId) ? (string) $designationId : null;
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

        $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $record->id);
        if (! $tierId) {
            return;
        }

        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        HrmsOrgHead::query()->whereKey($tierId)->update([
            'designationId' => $designationId,
        ]);
    }
}
