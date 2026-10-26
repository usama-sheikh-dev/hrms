<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthAllocation;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Office-location caps from hrms_sanctioned_strength_allocations.
 *
 * Applies to any designation / employment type that has SS allocation rows
 * (organogram seats and non-tier employee create / posting).
 */
final class HrmsSanctionedStrengthOfficeCapacity
{
    /**
     * Regular + Deputation — people of either type may occupy the same organogram seats.
     *
     * @return list<int>
     */
    public static function organogramEligibleEmployeeTypeIds(): array
    {
        return array_values(array_filter([
            HrmsEmployeeTypeCatalog::regularTypeId(),
            HrmsEmployeeTypeCatalog::deputationTypeId(),
        ]));
    }

    /**
     * Organogram designation dropdown uses the Regular catalog only
     * (Deputation reuses the same designation / seat pool — no duplicate options).
     */
    public static function organogramCatalogEmployeeTypeId(): ?int
    {
        return HrmsEmployeeTypeCatalog::regularTypeId();
    }

    /**
     * Regular designation id that represents this seat pool (same name + org type).
     * Falls back to the given id when no Regular sibling exists.
     */
    public static function organogramCanonicalDesignationId(int $designationId): int
    {
        if ($designationId <= 0) {
            return 0;
        }

        $pool = self::organogramSeatPoolDesignationIds($designationId);
        $regularTypeId = self::organogramCatalogEmployeeTypeId();
        if ($regularTypeId && $pool !== [] && Schema::hasTable('hrms_designations')) {
            $canonical = HrmsDesignation::query()
                ->whereIn('id', $pool)
                ->where('employeeTypeId', $regularTypeId)
                ->orderBy('id')
                ->value('id');

            if ($canonical) {
                return (int) $canonical;
            }
        }

        return $designationId;
    }

    /**
     * All Regular + Deputation designation ids that share one organogram seat pool
     * (matched by designation name + org type).
     *
     * @return list<int>
     */
    public static function organogramSeatPoolDesignationIds(int $designationId): array
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_designations')) {
            return $designationId > 0 ? [$designationId] : [];
        }

        $row = HrmsDesignation::query()
            ->whereKey($designationId)
            ->first(['id', 'name', 'orgTypeId']);

        if (! $row) {
            return [$designationId];
        }

        $typeIds = self::organogramEligibleEmployeeTypeIds();
        if ($typeIds === []) {
            return [(int) $row->id];
        }

        $query = HrmsDesignation::query()
            ->active()
            ->where('name', (string) $row->name)
            ->whereIn('employeeTypeId', $typeIds);

        if (filled($row->orgTypeId)) {
            $query->where('orgTypeId', (int) $row->orgTypeId);
        } else {
            $query->whereNull('orgTypeId');
        }

        $ids = $query->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        return $ids !== [] ? $ids : [(int) $row->id];
    }

    /**
     * @return array{officeScope: string, regionalOfficeId: ?int, subOfficeId: ?int}|null
     */
    public static function resolvePlacement(?string $uiScope, ?int $branchTierId = null): ?array
    {
        $uiScope = trim((string) ($uiScope ?? ''));
        if ($uiScope === '') {
            return null;
        }

        if (HrmsOfficeScope::isHeadOfficeLike($uiScope)) {
            return self::headOfficePlacement();
        }

        $storedScope = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchTierId);
        $regionalOfficeId = null;
        $subOfficeId = null;

        if ($branchTierId && $branchTierId > 0) {
            if ($storedScope === HrmsOfficeScope::SUB_OFFICE) {
                $subOfficeId = $branchTierId;
                $soRo = HrmsOrgSubOffice::query()->whereKey($branchTierId)->value('regionalOfficeId');
                if ($soRo) {
                    $regionalOfficeId = (int) $soRo;
                }
            } elseif ($storedScope === HrmsOfficeScope::REGIONAL_OFFICE) {
                $regionalOfficeId = $branchTierId;
            }
        }

        return [
            'officeScope' => $storedScope,
            'regionalOfficeId' => $regionalOfficeId,
            'subOfficeId' => $subOfficeId,
        ];
    }

    /**
     * Build placement from employee / posting form fields.
     *
     * @param  array<string, mixed>  $data
     * @return array{officeScope: string, regionalOfficeId: ?int, subOfficeId: ?int}|null
     */
    public static function resolvePlacementFromEmployeeData(array $data): ?array
    {
        $uiScope = trim((string) ($data['officeScope'] ?? ''));
        if ($uiScope === '') {
            return null;
        }

        if (HrmsOfficeScope::isHeadOfficeLike($uiScope)) {
            return self::headOfficePlacement();
        }

        $scope = HrmsOfficeScope::organogramScope($uiScope);
        $regionalOfficeId = filled($data['orgRegionalOfficeId'] ?? null)
            ? (int) $data['orgRegionalOfficeId']
            : null;
        $subOfficeId = filled($data['orgSubOfficeId'] ?? null)
            ? (int) $data['orgSubOfficeId']
            : null;

        if ($scope === HrmsOfficeScope::SUB_OFFICE && $subOfficeId && ! $regionalOfficeId) {
            $soRo = HrmsOrgSubOffice::query()->whereKey($subOfficeId)->value('regionalOfficeId');
            if ($soRo) {
                $regionalOfficeId = (int) $soRo;
            }
        }

        if ($scope === HrmsOfficeScope::REGIONAL_OFFICE) {
            $subOfficeId = null;
        }

        return [
            'officeScope' => $scope,
            'regionalOfficeId' => $regionalOfficeId,
            'subOfficeId' => $subOfficeId,
        ];
    }

    /**
     * @return array{officeScope: string, regionalOfficeId: ?int, subOfficeId: ?int}
     */
    public static function headOfficePlacement(): array
    {
        return [
            'officeScope' => HrmsOfficeScope::HEAD_OFFICE,
            'regionalOfficeId' => null,
            'subOfficeId' => null,
        ];
    }

    public static function placementKey(
        string $officeScope,
        ?int $regionalOfficeId = null,
        ?int $subOfficeId = null,
    ): ?string {
        if ($subOfficeId !== null && $subOfficeId > 0) {
            return 'so:'.$subOfficeId;
        }

        if ($regionalOfficeId !== null && $regionalOfficeId > 0) {
            return 'ro:'.$regionalOfficeId;
        }

        if (HrmsOfficeScope::isHeadOfficeLike($officeScope) || $officeScope === '') {
            return 'hq';
        }

        return null;
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function placementKeyFromArray(?array $placement): ?string
    {
        if ($placement === null) {
            return null;
        }

        return self::placementKey(
            (string) ($placement['officeScope'] ?? ''),
            isset($placement['regionalOfficeId']) ? (int) $placement['regionalOfficeId'] : null,
            isset($placement['subOfficeId']) ? (int) $placement['subOfficeId'] : null,
        );
    }

    /**
     * @return list<int>
     */
    public static function sanctionedStrengthIds(
        int $designationId,
        ?int $employeeTypeId = null,
        ?int $projectId = null,
    ): array {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            return [];
        }

        $query = HrmsSanctionedStrength::query()
            ->active()
            ->where('designationId', $designationId);

        if ($employeeTypeId !== null && $employeeTypeId > 0) {
            $query->where('employeeTypeId', $employeeTypeId);
        }

        if ($projectId !== null && $projectId > 0 && Schema::hasColumn('hrms_sanctioned_strengths', 'projectId')) {
            $query->where(function ($q) use ($projectId): void {
                $q->where('projectId', $projectId)->orWhereNull('projectId');
            });
        }

        return $query->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public static function allocationsExistForDesignation(
        int $designationId,
        ?int $employeeTypeId = null,
        ?int $projectId = null,
    ): bool {
        if (! Schema::hasTable('hrms_sanctioned_strength_allocations')) {
            return false;
        }

        $ssIds = self::sanctionedStrengthIds($designationId, $employeeTypeId, $projectId);
        if ($ssIds === []) {
            return false;
        }

        return HrmsSanctionedStrengthAllocation::query()
            ->whereIn('sanctionedStrengthId', $ssIds)
            ->where('seats', '>', 0)
            ->exists();
    }

    public static function allocatedSeatsForPlacement(
        int $designationId,
        string $placementKey,
        ?int $employeeTypeId = null,
        ?int $projectId = null,
    ): int {
        if ($placementKey === '' || ! Schema::hasTable('hrms_sanctioned_strength_allocations')) {
            return 0;
        }

        $ssIds = self::sanctionedStrengthIds($designationId, $employeeTypeId, $projectId);
        if ($ssIds === []) {
            return 0;
        }

        $total = 0;

        $allocations = HrmsSanctionedStrengthAllocation::query()
            ->whereIn('sanctionedStrengthId', $ssIds)
            ->where('seats', '>', 0)
            ->get(['officeScope', 'orgRegionalOfficeId', 'orgSubOfficeId', 'seats']);

        foreach ($allocations as $allocation) {
            $key = self::placementKey(
                (string) ($allocation->officeScope ?? ''),
                $allocation->orgRegionalOfficeId !== null ? (int) $allocation->orgRegionalOfficeId : null,
                $allocation->orgSubOfficeId !== null ? (int) $allocation->orgSubOfficeId : null,
            );

            if ($key === $placementKey) {
                $total += max(0, (int) $allocation->seats);
            }
        }

        return $total;
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function remainingSeats(
        int $designationId,
        int $totalRemaining,
        int $usedAtOffice,
        ?array $placement,
        ?int $employeeTypeId = null,
        ?int $projectId = null,
    ): int {
        $totalRemaining = max(0, $totalRemaining);
        $placementKey = self::placementKeyFromArray($placement);

        if ($placementKey === null
            || ! self::allocationsExistForDesignation($designationId, $employeeTypeId, $projectId)) {
            return $totalRemaining;
        }

        $allocated = self::allocatedSeatsForPlacement(
            $designationId,
            $placementKey,
            $employeeTypeId,
            $projectId,
        );
        $officeRemaining = max(0, $allocated - max(0, $usedAtOffice));

        return min($totalRemaining, $officeRemaining);
    }

    public static function officeLabelForPlacementKey(string $placementKey): string
    {
        if ($placementKey === 'hq') {
            return __('Head Office');
        }

        if (str_starts_with($placementKey, 'ro:')) {
            $id = (int) substr($placementKey, 3);
            $name = $id > 0
                ? (string) (HrmsOrgRegionalOffice::query()->whereKey($id)->value('name') ?? '')
                : '';

            return $name !== ''
                ? HrmsOfficeScope::formatOfficeBranchLabel($name, 'RO')
                : __('Regional Office');
        }

        if (str_starts_with($placementKey, 'so:')) {
            $id = (int) substr($placementKey, 3);
            $so = $id > 0
                ? HrmsOrgSubOffice::query()->with('regionalOffice:id,name')->whereKey($id)->first()
                : null;
            $soName = trim((string) ($so?->name ?? ''));
            $roName = trim((string) ($so?->regionalOffice?->name ?? ''));

            if ($soName !== '' && $roName !== '') {
                return HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($roName, $soName);
            }

            if ($soName !== '') {
                return HrmsOfficeScope::formatOfficeBranchLabel($soName, 'SO');
            }

            return __('Sub Office');
        }

        return __('this office');
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     *
     * @throws ValidationException
     */
    public static function assertWithinOfficeAllocation(
        int $designationId,
        int $totalRemaining,
        int $usedAtOffice,
        ?array $placement,
        string $field = 'data.designationId',
        ?int $employeeTypeId = null,
        ?int $projectId = null,
    ): void {
        if ($totalRemaining <= 0) {
            throw ValidationException::withMessages([
                $field => __('All Sanctioned Strength seats for this designation are already used.'),
            ]);
        }

        $placementKey = self::placementKeyFromArray($placement);
        if ($placementKey === null
            || ! self::allocationsExistForDesignation($designationId, $employeeTypeId, $projectId)) {
            return;
        }

        $allocated = self::allocatedSeatsForPlacement(
            $designationId,
            $placementKey,
            $employeeTypeId,
            $projectId,
        );
        $officeLabel = self::officeLabelForPlacementKey($placementKey);

        if ($allocated <= 0) {
            throw ValidationException::withMessages([
                $field => __('No Sanctioned Strength seats are allocated to :office for this designation.', [
                    'office' => $officeLabel,
                ]),
            ]);
        }

        if ($usedAtOffice >= $allocated) {
            throw ValidationException::withMessages([
                $field => __('All :allocated Sanctioned Strength seat(s) allocated to :office for this designation are already used.', [
                    'allocated' => $allocated,
                    'office' => $officeLabel,
                ]),
            ]);
        }
    }

    /**
     * Constrain an employee query to an office placement (org RO/SO columns).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsEmployee>|\Illuminate\Database\Query\Builder  $query
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function constrainEmployeeQueryToPlacement($query, ?array $placement): void
    {
        $key = self::placementKeyFromArray($placement);
        if ($key === null) {
            return;
        }

        if ($key === 'hq') {
            $query->whereNull('orgRegionalOfficeId')->whereNull('orgSubOfficeId');

            return;
        }

        if (str_starts_with($key, 'so:')) {
            $query->where('orgSubOfficeId', (int) substr($key, 3));

            return;
        }

        if (str_starts_with($key, 'ro:')) {
            $query->where('orgRegionalOfficeId', (int) substr($key, 3))
                ->whereNull('orgSubOfficeId');
        }
    }
}
