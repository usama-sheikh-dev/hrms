<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgType;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Assistant Director seats are capped by Sanctioned Strength (Regular or Deputation)
 * for designations whose org type is Assistant Director, including office distribution.
 *
 * BPS-17 flexibility: Org Type required for this path.
 */
final class HrmsAssistantDirectorSeatCapacity
{
    public static function assistantDirectorOrgTypeId(): ?int
    {
        if (! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $id = HrmsOrgType::query()
            ->where('name', HrmsOrgType::NAME_ASSISTANT_DIRECTOR)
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
        ?int $excludeAssistantDirectorId = null,
        ?array $placement = null,
    ): int {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_org_assistant_directors')) {
            return 0;
        }

        $poolIds = HrmsSanctionedStrengthOfficeCapacity::organogramSeatPoolDesignationIds($designationId);

        return (int) HrmsOrgAssistantDirector::query()
            ->whereIn('designationId', $poolIds)
            ->where('status', 'active')
            ->when(
                $excludeAssistantDirectorId !== null && $excludeAssistantDirectorId > 0,
                fn ($q) => $q->where('id', '!=', $excludeAssistantDirectorId),
            )
            ->tap(fn (Builder $q) => self::constrainQueryToPlacement($q, $placement))
            ->count();
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function remainingSeatsForDesignation(
        int $designationId,
        ?int $excludeAssistantDirectorId = null,
        ?array $placement = null,
    ): int {
        $canonicalId = HrmsSanctionedStrengthOfficeCapacity::organogramCanonicalDesignationId($designationId);
        $employeeTypeId = self::designationEmployeeTypeId($canonicalId);
        $totalRemaining = max(
            0,
            self::sanctionedSeatsForDesignation($designationId)
                - self::usedSeatsForDesignation($designationId, $excludeAssistantDirectorId),
        );
        $usedAtOffice = $placement === null
            ? 0
            : self::usedSeatsForDesignation($designationId, $excludeAssistantDirectorId, $placement);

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
        ?int $excludeAssistantDirectorId = null,
        ?int $includeDesignationId = null,
        ?array $placement = null,
    ): array {
        $orgTypeId = self::assistantDirectorOrgTypeId();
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
            $remaining = self::remainingSeatsForDesignation($id, $excludeAssistantDirectorId, $placement);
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

    public static function isEligibleAssistantDirectorDesignation(int $designationId): bool
    {
        $orgTypeId = self::assistantDirectorOrgTypeId();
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
        ?int $excludeAssistantDirectorId = null,
        ?array $placement = null,
    ): void {
        if (! self::isEligibleAssistantDirectorDesignation($designationId)) {
            throw ValidationException::withMessages([
                'data.designationId' => __('Select a Regular designation whose org type is Assistant Director.'),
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
                - self::usedSeatsForDesignation($designationId, $excludeAssistantDirectorId),
        );
        $usedAtOffice = $placement === null
            ? 0
            : self::usedSeatsForDesignation($designationId, $excludeAssistantDirectorId, $placement);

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
     * @param  Builder<\App\Models\HrmsOrgAssistantDirector>  $query
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    private static function constrainQueryToPlacement(Builder $query, ?array $placement): void
    {
        if ($placement === null) {
            return;
        }

        $scope = (string) ($placement['officeScope'] ?? '');
        if ($scope === '') {
            return;
        }

        HrmsOfficeScope::constrainQueryToType($query, $scope);

        $soId = isset($placement['subOfficeId']) ? (int) $placement['subOfficeId'] : 0;
        $roId = isset($placement['regionalOfficeId']) ? (int) $placement['regionalOfficeId'] : 0;

        if ($soId > 0) {
            $query->whereHas(
                'deputyDirector.director.wing',
                fn (Builder $q) => $q->where('subOfficeId', $soId),
            );

            return;
        }

        if ($roId > 0) {
            $query->whereHas(
                'deputyDirector.director.wing',
                fn (Builder $q) => $q->where('regionalOfficeId', $roId)->whereNull('subOfficeId'),
            );
        }
    }
}
