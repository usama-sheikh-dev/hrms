<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Concerns;

use App\Models\HrmsOrgUnit;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthAllocation;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ManagesHrmsSanctionedStrengthAllocations
{
    /**
     * Seat distribution rows (UI).
     *
     * @var array<string, array{officeScope: ?string, branchParentId: ?string, seats: string}>
     */
    public array $allocationRows = [];

    protected function emptyAllocationRow(): array
    {
        return [
            'officeScope' => null,
            'branchParentId' => null,
            'seats' => '',
        ];
    }

    public function addAllocationRow(): void
    {
        $uid = 'alloc_'.Str::lower(Str::random(8));
        $this->allocationRows[$uid] = $this->emptyAllocationRow();
    }

    public function removeAllocationRow(string $uid): void
    {
        if (count($this->allocationRows) <= 1) {
            return;
        }

        unset($this->allocationRows[$uid]);
    }

    public function updatedAllocationRows(mixed $value, ?string $key = null): void
    {
        if (! is_string($key) || $key === '') {
            return;
        }

        // key like "{uid}.officeScope"
        if (! str_ends_with($key, '.officeScope')) {
            return;
        }

        $uid = strstr($key, '.', true);
        if ($uid === false || ! isset($this->allocationRows[$uid])) {
            return;
        }

        // Always reset the branch when Office type changes (RO ↔ SO have different option sets).
        $this->allocationRows[$uid]['branchParentId'] = null;
    }

    public function allocatedSeatsTotal(): int
    {
        $total = 0;
        foreach ($this->allocationRows as $row) {
            if ($this->allocationRowIsBlank($row)) {
                continue;
            }
            $total += max(0, (int) ($row['seats'] ?? 0));
        }

        return $total;
    }

    /**
     * @param  array{officeScope?: mixed, branchParentId?: mixed, seats?: mixed}  $row
     */
    protected function allocationRowIsBlank(array $row): bool
    {
        $scope = trim((string) ($row['officeScope'] ?? ''));
        $branch = trim((string) ($row['branchParentId'] ?? ''));
        $seats = trim((string) ($row['seats'] ?? ''));

        return $scope === '' && $branch === '' && $seats === '';
    }

    protected function bootAllocationRowsForCreate(): void
    {
        $this->allocationRows = [];
        $this->addAllocationRow();
    }

    protected function bootAllocationRowsFromRecord(HrmsSanctionedStrength $record): void
    {
        $this->allocationRows = [];

        $record->loadMissing(['allocations']);

        foreach ($record->allocations as $allocation) {
            $uid = 'alloc_'.(string) $allocation->id;
            $storedScope = (string) ($allocation->officeScope ?? '');
            $uiScope = HrmsOfficeScope::wingUiScopeFromStored($storedScope);
            $branchParentId = null;

            if ($storedScope === HrmsOfficeScope::SUB_OFFICE && filled($allocation->orgSubOfficeId)) {
                $orgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier(
                    HrmsOrganogram::LEVEL_SUB_OFFICE,
                    (int) $allocation->orgSubOfficeId,
                );
                $branchParentId = $orgUnitId !== null ? (string) $orgUnitId : null;
            } elseif ($storedScope === HrmsOfficeScope::REGIONAL_OFFICE && filled($allocation->orgRegionalOfficeId)) {
                $orgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier(
                    HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                    (int) $allocation->orgRegionalOfficeId,
                );
                $branchParentId = $orgUnitId !== null ? (string) $orgUnitId : null;
            }

            $this->allocationRows[$uid] = [
                'officeScope' => $uiScope !== '' ? $uiScope : null,
                'branchParentId' => $branchParentId,
                'seats' => (string) max(0, (int) $allocation->seats),
            ];
        }

        if ($this->allocationRows === []) {
            $this->addAllocationRow();
        }
    }

    protected function validateAllocationRows(): void
    {
        $sanctioned = max(0, (int) ($this->data['sanctioned'] ?? 0));

        if ($this->allocationRows === []) {
            throw ValidationException::withMessages([
                'allocationTotal' => __('At least one seat allocation is required.'),
            ]);
        }

        $rules = [];
        $messages = [];
        $activeRows = [];

        foreach ($this->allocationRows as $uid => $row) {
            $activeRows[$uid] = $row;
            $prefix = 'allocationRows.'.$uid;

            $rules[$prefix.'.officeScope'] = [
                'required',
                'string',
                'in:'.implode(',', HrmsOfficeScope::wingCreateScopeValues()),
            ];
            $rules[$prefix.'.seats'] = ['required', 'integer', 'min:1', 'max:'.max(1, $sanctioned)];
            $messages[$prefix.'.officeScope.required'] = __('Please select an office type.');
            $messages[$prefix.'.seats.required'] = __('Seat allocation is required.');
            $messages[$prefix.'.seats.min'] = __('Seat allocation must be at least 1.');
            $messages[$prefix.'.seats.max'] = __('Seat allocation cannot exceed the sanctioned total (:max).', [
                'max' => max(1, $sanctioned),
            ]);

            $scope = (string) ($row['officeScope'] ?? '');
            if (HrmsOfficeScope::isRegionalAndSubUi($scope)) {
                $expectedLevel = HrmsOfficeScope::expectedBranchParentLevel($scope);
                $exists = Rule::exists('hrms_org_units', 'id');
                if ($expectedLevel) {
                    $exists = $exists->where('level', $expectedLevel);
                }
                $rules[$prefix.'.branchParentId'] = ['required', 'integer', $exists];
                $messages[$prefix.'.branchParentId.required'] = __('Please select a :label.', [
                    'label' => HrmsOfficeScope::wingBranchParentLabelForUiScope($scope),
                ]);
            } else {
                $rules[$prefix.'.branchParentId'] = ['nullable'];
            }
        }

        $this->validate($rules, $messages);

        $sum = 0;
        $seenHead = false;
        $seenBranches = [];

        foreach ($activeRows as $uid => $row) {
            $seats = (int) ($row['seats'] ?? 0);
            $sum += $seats;
            $scope = (string) ($row['officeScope'] ?? '');

            if ($scope === HrmsOfficeScope::HEAD_OFFICE) {
                if ($seenHead) {
                    throw ValidationException::withMessages([
                        'allocationRows.'.$uid.'.officeScope' => __('Head Office can only be allocated once.'),
                    ]);
                }
                $seenHead = true;
            }

            if (HrmsOfficeScope::isRegionalAndSubUi($scope)) {
                $branchId = (string) ($row['branchParentId'] ?? '');
                if ($branchId !== '' && isset($seenBranches[$branchId])) {
                    throw ValidationException::withMessages([
                        'allocationRows.'.$uid.'.branchParentId' => __('This :label is already allocated in another row.', [
                            'label' => HrmsOfficeScope::wingBranchParentLabelForUiScope($scope),
                        ]),
                    ]);
                }
                if ($branchId !== '') {
                    $seenBranches[$branchId] = true;
                }
            }
        }

        if ($sum <= 0) {
            throw ValidationException::withMessages([
                'allocationTotal' => __('At least one seat allocation is required.'),
            ]);
        }

        if ($sum > $sanctioned) {
            throw ValidationException::withMessages([
                'allocationTotal' => __('Total seat allocations (:sum) cannot exceed the sanctioned total (:sanctioned).', [
                    'sum' => $sum,
                    'sanctioned' => $sanctioned,
                ]),
            ]);
        }
    }

    protected function persistAllocationRows(HrmsSanctionedStrength $record): void
    {
        $record->allocations()->delete();

        $sort = 0;
        $headId = HrmsOrganogram::headUnitId();

        foreach ($this->allocationRows as $row) {
            if ($this->allocationRowIsBlank($row)) {
                continue;
            }

            $uiScope = (string) ($row['officeScope'] ?? '');
            $branchId = filled($row['branchParentId'] ?? null) ? (int) $row['branchParentId'] : null;
            $seats = max(0, (int) ($row['seats'] ?? 0));
            if ($seats <= 0) {
                continue;
            }

            $payload = $this->resolveAllocationPlacement($uiScope, $branchId, $headId);
            $sort++;

            HrmsSanctionedStrengthAllocation::query()->create([
                'sanctionedStrengthId' => (int) $record->id,
                'officeScope' => $payload['officeScope'],
                'orgHeadId' => $payload['orgHeadId'],
                'orgRegionalOfficeId' => $payload['orgRegionalOfficeId'],
                'orgSubOfficeId' => $payload['orgSubOfficeId'],
                'seats' => $seats,
                'sortOrder' => $sort,
            ]);
        }
    }

    /**
     * @return array{officeScope: string, orgHeadId: ?int, orgRegionalOfficeId: ?int, orgSubOfficeId: ?int}
     */
    protected function resolveAllocationPlacement(string $uiScope, ?int $branchOrgUnitId, ?int $headId): array
    {
        if ($uiScope === HrmsOfficeScope::HEAD_OFFICE || $uiScope === HrmsOfficeScope::ADMIN_POOL) {
            return [
                'officeScope' => HrmsOfficeScope::HEAD_OFFICE,
                'orgHeadId' => $headId,
                'orgRegionalOfficeId' => null,
                'orgSubOfficeId' => null,
            ];
        }

        $storedScope = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchOrgUnitId);
        $orgRegionalOfficeId = null;
        $orgSubOfficeId = null;

        if ($branchOrgUnitId) {
            $level = HrmsOrgUnit::query()->whereKey($branchOrgUnitId)->value('level');
            $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId($branchOrgUnitId);

            if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE && $tierId) {
                $orgSubOfficeId = $tierId;
                $roId = HrmsOrgUnit::query()->whereKey($branchOrgUnitId)->value('parentId');
                if ($roId) {
                    $roTierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $roId);
                    $orgRegionalOfficeId = $roTierId;
                }
                // Prefer regionalOfficeId from sub-office tier row when available.
                $soRo = \App\Models\HrmsOrgSubOffice::query()->whereKey($tierId)->value('regionalOfficeId');
                if ($soRo) {
                    $orgRegionalOfficeId = (int) $soRo;
                }
            } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE && $tierId) {
                $orgRegionalOfficeId = $tierId;
            }
        }

        return [
            'officeScope' => $storedScope,
            'orgHeadId' => $headId,
            'orgRegionalOfficeId' => $orgRegionalOfficeId,
            'orgSubOfficeId' => $orgSubOfficeId,
        ];
    }
}
