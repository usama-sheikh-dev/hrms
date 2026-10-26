<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Concerns;

use App\Support\HrmsOrganogram;
use App\Support\HrmsSanctionedStrengthOfficeCapacity;

trait ResolvesHrmsOrganogramSeatPlacement
{
    /**
     * Office placement for SS allocation capacity (create/edit form).
     *
     * @return array{officeScope: string, regionalOfficeId: ?int, subOfficeId: ?int}|null
     */
    protected function organogramSeatPlacementForCapacity(): ?array
    {
        $level = $this->orgLevel
            ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            return HrmsSanctionedStrengthOfficeCapacity::headOfficePlacement();
        }

        if (! in_array($level, [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            return null;
        }

        $uiScope = trim((string) ($this->data['officeScope'] ?? ''));
        if ($uiScope === '') {
            return null;
        }

        // Wings store RO/SO parent in parentId; Directors / DD / AD use branchParentId.
        $branchTierId = null;
        if ($level === HrmsOrganogram::LEVEL_WING) {
            $branchTierId = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
        } else {
            $branchTierId = filled($this->data['branchParentId'] ?? null)
                ? (int) $this->data['branchParentId']
                : null;
        }

        return HrmsSanctionedStrengthOfficeCapacity::resolvePlacement($uiScope, $branchTierId);
    }
}
