<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgType;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Deputy Director seats are capped by Regular Sanctioned Strength for designations
 * whose org type is Deputy Director.
 */
final class HrmsDeputyDirectorSeatCapacity
{
    public static function deputyDirectorOrgTypeId(): ?int
    {
        if (! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $id = HrmsOrgType::query()
            ->where('name', HrmsOrgType::NAME_DEPUTY_DIRECTOR)
            ->value('id');

        return $id ? (int) $id : null;
    }

    public static function sanctionedSeatsForDesignation(int $designationId): int
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            return 0;
        }

        $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();
        if (! $regularTypeId) {
            return 0;
        }

        return (int) HrmsSanctionedStrength::query()
            ->active()
            ->where('designationId', $designationId)
            ->where('employeeTypeId', $regularTypeId)
            ->sum('sanctioned');
    }

    public static function usedSeatsForDesignation(int $designationId, ?int $excludeDeputyDirectorId = null): int
    {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_org_deputy_directors')) {
            return 0;
        }

        return (int) HrmsOrgDeputyDirector::query()
            ->where('designationId', $designationId)
            ->where('status', 'active')
            ->when(
                $excludeDeputyDirectorId !== null && $excludeDeputyDirectorId > 0,
                fn ($q) => $q->where('id', '!=', $excludeDeputyDirectorId),
            )
            ->count();
    }

    public static function remainingSeatsForDesignation(int $designationId, ?int $excludeDeputyDirectorId = null): int
    {
        return max(
            0,
            self::sanctionedSeatsForDesignation($designationId)
                - self::usedSeatsForDesignation($designationId, $excludeDeputyDirectorId),
        );
    }

    public static function hasAnyCreatableSeat(): bool
    {
        return self::designationSelectOptions() !== [];
    }

    /**
     * @return array<string, string> designationId => label
     */
    public static function designationSelectOptions(
        ?int $excludeDeputyDirectorId = null,
        ?int $includeDesignationId = null,
    ): array {
        $orgTypeId = self::deputyDirectorOrgTypeId();
        $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();

        if (! $orgTypeId || ! $regularTypeId || ! Schema::hasTable('hrms_designations')) {
            return [];
        }

        $designations = HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->where('orgTypeId', $orgTypeId)
            ->where('employeeTypeId', $regularTypeId)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);

        $options = [];

        foreach ($designations as $designation) {
            $id = (int) $designation->id;
            $remaining = self::remainingSeatsForDesignation($id, $excludeDeputyDirectorId);
            $includeCurrent = $includeDesignationId !== null && $includeDesignationId === $id;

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

    public static function isEligibleDeputyDirectorDesignation(int $designationId): bool
    {
        $orgTypeId = self::deputyDirectorOrgTypeId();
        $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();

        if (! $orgTypeId || ! $regularTypeId || $designationId <= 0) {
            return false;
        }

        return HrmsDesignation::query()
            ->active()
            ->whereKey($designationId)
            ->where('orgTypeId', $orgTypeId)
            ->where('employeeTypeId', $regularTypeId)
            ->exists();
    }

    /**
     * @throws ValidationException
     */
    public static function assertCanAssignDesignation(int $designationId, ?int $excludeDeputyDirectorId = null): void
    {
        if (! self::isEligibleDeputyDirectorDesignation($designationId)) {
            throw ValidationException::withMessages([
                'data.designationId' => __('Select a Regular designation whose org type is Deputy Director.'),
            ]);
        }

        if (self::sanctionedSeatsForDesignation($designationId) <= 0) {
            throw ValidationException::withMessages([
                'data.designationId' => __('This designation has no Sanctioned Strength seats. Add Sanctioned Strength first.'),
            ]);
        }

        if (self::remainingSeatsForDesignation($designationId, $excludeDeputyDirectorId) <= 0) {
            throw ValidationException::withMessages([
                'data.designationId' => __('All Sanctioned Strength seats for this designation are already used.'),
            ]);
        }
    }
}
