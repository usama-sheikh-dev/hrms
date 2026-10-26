<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgType;
use App\Models\HrmsOrgWing;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Wing seats are capped by Sanctioned Strength (Regular or Deputation) for
 * designations whose org type is Director General (Wing), including
 * office-location distribution when SS allocation rows exist.
 *
 * BPS-17 flexibility: only designations with Org Type use this path;
 * BPS 17+ without Org Type uses employee SS capacity instead.
 */
final class HrmsWingSeatCapacity
{
    public static function wingOrgTypeId(): ?int
    {
        if (! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $id = HrmsOrgType::query()
            ->where('name', HrmsOrgType::NAME_DIRECTOR_GENERAL_WING)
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

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function usedSeatsForDesignation(
        int $designationId,
        ?int $excludeWingId = null,
        ?array $placement = null,
    ): int {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_org_wings')) {
            return 0;
        }

        $poolIds = HrmsSanctionedStrengthOfficeCapacity::organogramSeatPoolDesignationIds($designationId);

        return (int) HrmsOrgWing::query()
            ->whereIn('designationId', $poolIds)
            ->where('status', 'active')
            ->when(
                $excludeWingId !== null && $excludeWingId > 0,
                fn ($q) => $q->where('id', '!=', $excludeWingId),
            )
            ->tap(fn (Builder $q) => self::constrainQueryToPlacement($q, $placement))
            ->count();
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function remainingSeatsForDesignation(
        int $designationId,
        ?int $excludeWingId = null,
        ?array $placement = null,
    ): int {
        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $employeeTypeId = self::designationEmployeeTypeId($canonicalId);
        $totalRemaining = max(
            0,
            self::sanctionedSeatsForDesignation($designationId)
                - self::usedSeatsForDesignation($designationId, $excludeWingId),
        );

        $usedAtOffice = $placement === null
            ? 0
            : self::usedSeatsForDesignation($designationId, $excludeWingId, $placement);

        return HrmsSanctionedStrengthOfficeCapacity::remainingSeats(
            $canonicalId,
            $totalRemaining,
            $usedAtOffice,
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
        ?int $excludeWingId = null,
        ?int $includeDesignationId = null,
        ?array $placement = null,
    ): array {
        $orgTypeId = self::wingOrgTypeId();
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
        $includeCanonicalId = $includeDesignationId
            ? HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($includeDesignationId)
            : null;

        foreach ($designations as $designation) {
            $id = (int) $designation->id;
            $remaining = self::remainingSeatsForDesignation($id, $excludeWingId, $placement);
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

    public static function isEligibleWingDesignation(int $designationId): bool
    {
        $orgTypeId = self::wingOrgTypeId();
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
        ?int $excludeWingId = null,
        ?array $placement = null,
    ): void {
        if (! self::isEligibleWingDesignation($designationId)) {
            throw ValidationException::withMessages([
                'data.designationId' => __('Select a Regular designation whose org type is Director General (Wing).'),
            ]);
        }

        if (self::sanctionedSeatsForDesignation($designationId) <= 0) {
            throw ValidationException::withMessages([
                'data.designationId' => __('This designation has no Sanctioned Strength seats. Add Sanctioned Strength first.'),
            ]);
        }

        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $employeeTypeId = self::designationEmployeeTypeId($canonicalId);
        $totalRemaining = max(
            0,
            self::sanctionedSeatsForDesignation($designationId)
                - self::usedSeatsForDesignation($designationId, $excludeWingId),
        );
        $usedAtOffice = $placement === null
            ? 0
            : self::usedSeatsForDesignation($designationId, $excludeWingId, $placement);

        HrmsSanctionedStrengthOfficeCapacity::assertWithinOfficeAllocation(
            $canonicalId,
            $totalRemaining,
            $usedAtOffice,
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

    /**
     * @param  Builder<\App\Models\HrmsOrgWing>  $query
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    private static function constrainQueryToPlacement(Builder $query, ?array $placement): void
    {
        $key = HrmsSanctionedStrengthOfficeCapacity::placementKeyFromArray($placement);
        if ($key === null) {
            return;
        }

        if ($key === 'hq') {
            $query->whereNull('regionalOfficeId')->whereNull('subOfficeId');

            return;
        }

        if (str_starts_with($key, 'so:')) {
            $query->where('subOfficeId', (int) substr($key, 3));

            return;
        }

        if (str_starts_with($key, 'ro:')) {
            $query->where('regionalOfficeId', (int) substr($key, 3))
                ->whereNull('subOfficeId');
        }
    }
}
