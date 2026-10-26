<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Concerns;

use App\Models\HrmsOrgType;
use App\Models\HrmsPayScale;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsNavttcRoleLevels;

/**
 * Regular designations at BPS ≥ 17 may have an org type
 * (Head, Wings, Directors, Deputy Directors, Assistant Directors).
 *
 * BPS-17: Org Type is optional (shown but not required).
 * BPS ≥ 18: Org Type is required.
 * Without Org Type the designation does not occupy an HQ organogram seat.
 */
trait InteractsWithHrmsDesignationOrgType
{
    public function isRegularEmploymentTypeLocked(): bool
    {
        $typeId = (int) ($this->returnEmployeeTypeId ?? ($this->data['employeeTypeId'] ?? 0));

        return $typeId > 0 && HrmsEmployeeTypeCatalog::isRegularTypeId($typeId);
    }

    /**
     * True when the Org Type field should be shown (Regular + selected pay scale BPS ≥ 17).
     */
    public function showsOrgType(): bool
    {
        if (! $this->isRegularEmploymentTypeLocked()) {
            return false;
        }

        $bps = $this->selectedPayScaleBps();

        return $bps !== null && $bps >= 17;
    }

    /**
     * True when Org Type must be collected (Regular + selected pay scale BPS ≥ 18).
     * BPS-17 shows the field but leaves it optional.
     */
    public function requiresOrgType(): bool
    {
        if (! $this->isRegularEmploymentTypeLocked()) {
            return false;
        }

        $bps = $this->selectedPayScaleBps();

        return $bps !== null && $bps >= 18;
    }

    public function selectedPayScaleBps(): ?int
    {
        $payScaleId = (int) ($this->data['payScaleId'] ?? 0);
        if ($payScaleId <= 0) {
            return null;
        }

        $name = HrmsPayScale::query()->whereKey($payScaleId)->value('name');

        return HrmsNavttcRoleLevels::parseBpsFromLevel(is_string($name) ? $name : null);
    }

    /**
     * @return array<int|string, string>
     */
    public function orgTypeSelectOptions(): array
    {
        return HrmsOrgType::selectOptions();
    }

    public function updatedDataPayScaleId(mixed $value = null): void
    {
        if ($this->showsOrgType()) {
            return;
        }

        $this->data['orgTypeId'] = null;
    }

    /**
     * Normalize orgTypeId for persist: keep when the field applies (BPS ≥ 17), otherwise null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyOrgTypeToFormData(array $data): array
    {
        if ($this->showsOrgType()) {
            $orgTypeId = filled($this->data['orgTypeId'] ?? $data['orgTypeId'] ?? null)
                ? (int) ($this->data['orgTypeId'] ?? $data['orgTypeId'])
                : null;
            $data['orgTypeId'] = $orgTypeId;
            $this->data['orgTypeId'] = $orgTypeId ? (string) $orgTypeId : null;

            return $data;
        }

        $data['orgTypeId'] = null;
        $this->data['orgTypeId'] = null;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function orgTypeValidationRules(): array
    {
        return [
            'data.orgTypeId' => [
                $this->requiresOrgType() ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_types,id',
            ],
        ];
    }
}
