<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgType;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Head seats are capped by Sanctioned Strength (Regular or Deputation) for
 * designations whose org type is Head, including Head Office allocation.
 *
 * BPS-17 flexibility: Org Type required for this path.
 */
final class HrmsHeadSeatCapacity
{
    public static function headOrgTypeId(): ?int
    {
        if (! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $id = HrmsOrgType::query()
            ->where('name', HrmsOrgType::NAME_HEAD)
            ->value('id');

        return $id ? (int) $id : null;
    }

    public static function sanctionedSeatsForDesignation(int $designationId): int
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            return 0;
        }

        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);

        return (int) HrmsSanctionedStrength::query()
            ->active()
            ->where('designationId', $canonicalId)
            ->sum('sanctioned');
    }

    public static function usedSeatsForDesignation(int $designationId, ?int $excludeHeadId = null): int
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_org_heads')) {
            return 0;
        }

        $poolIds = HrmsSanctionedStrengthOfficeCapacity::organogramSeatPoolDesignationIds($designationId);

        return (int) HrmsOrgHead::query()
            ->whereIn('designationId', $poolIds)
            ->where('status', 'active')
            ->when(
                $excludeHeadId !== null && $excludeHeadId > 0,
                fn ($q) => $q->where('id', '!=', $excludeHeadId),
            )
            ->count();
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function remainingSeatsForDesignation(
        int $designationId,
        ?int $excludeHeadId = null,
        ?array $placement = null,
    ): int {
        $placement ??= HrmsSanctionedStrengthOfficeCapacity::headOfficePlacement();
        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $employeeTypeId = self::designationEmployeeTypeId($canonicalId);
        $used = self::usedSeatsForDesignation($designationId, $excludeHeadId);
        $totalRemaining = max(0, self::sanctionedSeatsForDesignation($designationId) - $used);

        return HrmsSanctionedStrengthOfficeCapacity::remainingSeats(
            $canonicalId,
            $totalRemaining,
            $used,
            $placement,
            $employeeTypeId,
        );
    }

    public static function hasAnyCreatableSeat(): bool
    {
        return self::designationSelectOptions() !== [];
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     * @return array<string, string> designationId => label
     */
    public static function designationSelectOptions(
        ?int $excludeHeadId = null,
        ?int $includeDesignationId = null,
        ?array $placement = null,
    ): array {
        $orgTypeId = self::headOrgTypeId();
        $catalogTypeId = HrmsSanctionedStrengthOfficeCapacity::organogramCatalogEmployeeTypeId();

        if (! $orgTypeId || ! $catalogTypeId || ! Schema::hasTable('hrms_designations')) {
            return [];
        }

        // Regular catalog only — Deputation reuses the same designation / seats (no duplicates).
        $designations = HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->where('orgTypeId', $orgTypeId)
            ->where('employeeTypeId', $catalogTypeId)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);

        $options = [];
        $placement ??= HrmsSanctionedStrengthOfficeCapacity::headOfficePlacement();
        $includeCanonicalId = $includeDesignationId
            ? HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($includeDesignationId)
            : null;

        foreach ($designations as $designation) {
            $id = (int) $designation->id;
            $remaining = self::remainingSeatsForDesignation($id, $excludeHeadId, $placement);
            $includeCurrent = $includeCanonicalId !== null && $includeCanonicalId === $id;

            if ($remaining <= 0 && ! $includeCurrent) {
                continue;
            }

            $sanctioned = self::sanctionedSeatsForDesignation($id);
            if ($sanctioned <= 0 && ! $includeCurrent) {
                continue;
            }

            $label = (string) $designation->name;
            if ($remaining > 0) {
                $label .= ' ('.$remaining.' '.__('seat remaining').')';
            } elseif ($includeCurrent) {
                $label .= ' ('.__('at capacity').')';
            }

            $options[(string) $id] = $label;
        }

        return $options;
    }

    public static function isEligibleHeadDesignation(int $designationId): bool
    {
        $orgTypeId = self::headOrgTypeId();
        $typeIds = HrmsSanctionedStrengthOfficeCapacity::organogramEligibleEmployeeTypeIds();

        if (! $orgTypeId || $typeIds === [] || $designationId <= 0) {
            return false;
        }

        return HrmsDesignation::query()
            ->active()
            ->whereKey($designationId)
            ->where('orgTypeId', $orgTypeId)
            ->whereIn('employeeTypeId', $typeIds)
            ->exists();
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     *
     * @throws ValidationException
     */
    public static function assertCanAssignDesignation(
        int $designationId,
        ?int $excludeHeadId = null,
        ?array $placement = null,
    ): void {
        if (! self::isEligibleHeadDesignation($designationId)) {
            throw ValidationException::withMessages([
                'data.designationId' => __('Select a Regular designation whose org type is Head.'),
            ]);
        }

        if (self::sanctionedSeatsForDesignation($designationId) <= 0) {
            throw ValidationException::withMessages([
                'data.designationId' => __('This designation has no Sanctioned Strength seats. Add Sanctioned Strength first.'),
            ]);
        }

        $placement ??= HrmsSanctionedStrengthOfficeCapacity::headOfficePlacement();
        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $employeeTypeId = self::designationEmployeeTypeId($canonicalId);
        $used = self::usedSeatsForDesignation($designationId, $excludeHeadId);
        $totalRemaining = max(0, self::sanctionedSeatsForDesignation($designationId) - $used);

        HrmsSanctionedStrengthOfficeCapacity::assertWithinOfficeAllocation(
            $canonicalId,
            $totalRemaining,
            $used,
            $placement,
            'data.designationId',
            $employeeTypeId,
        );
    }

    private static function designationEmployeeTypeId(int $designationId): ?int
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_designations')) {
            return null;
        }

        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $typeId = HrmsDesignation::query()->whereKey($canonicalId)->value('employeeTypeId');

        return $typeId ? (int) $typeId : null;
    }
}
