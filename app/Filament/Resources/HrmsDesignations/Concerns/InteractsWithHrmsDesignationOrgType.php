<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Concerns;

use App\Models\HrmsOrgType;
use App\Models\HrmsPayScale;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsNavttcRoleLevels;

/**
 * Regular/Deputation designations at BPS-17+ require an org type
 * (Head, Wings, Directors, Deputy Directors, Assistant Directors).
 */
trait InteractsWithHrmsDesignationOrgType
{
    public function isRegularEmploymentTypeLocked(): bool
    {
        $typeId = (int) ($this->returnEmployeeTypeId ?? ($this->data['employeeTypeId'] ?? 0));

        return $typeId > 0 && HrmsEmployeeTypeCatalog::isRegularTypeId($typeId);
    }

    /**
     * True when Org Type must be collected (Regular + selected pay scale BPS ≥ 17).
     */
    public function requiresOrgType(): bool
    {
        if (! $this->isRegularEmploymentTypeLocked()) {
            return false;
        }

        $bps = $this->selectedPayScaleBps();

        return $bps !== null && $bps >= 17;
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
        if ($this->requiresOrgType()) {
            return;
        }

        $this->data['orgTypeId'] = null;
    }

    /**
     * Normalize orgTypeId for persist: keep when required, otherwise null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyOrgTypeToFormData(array $data): array
    {
        if ($this->requiresOrgType()) {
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
