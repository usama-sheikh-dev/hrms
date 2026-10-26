<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Capacity for employees who do not occupy an HQ organogram seat
 * (Regular/Deputation BPS &lt; 17, BPS ≥ 17 without Org Type, Contract,
 * Short Term, Resource Person, etc.).
 *
 * Enforced when Sanctioned Strength is configured (sanctioned &gt; 0).
 * When SS allocation rows exist, also enforces office-location caps.
 *
 * BPS-17 flexibility: designations WITH Org Type use organogram seat capacity
 * instead (see HrmsDesignationPlacement::occupiesHqOrganogramSeat).
 */
final class HrmsEmployeeSanctionedStrengthCapacity
{
    public static function shouldEnforce(?HrmsDesignation $designation): bool
    {
        if (! $designation) {
            return false;
        }

        return ! HrmsDesignationPlacement::occupiesHqOrganogramSeat($designation);
    }

    public static function sanctionedSeats(
        int $designationId,
        ?int $employeeTypeId,
        ?int $projectId = null,
    ): int {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            return 0;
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

        return (int) $query->sum('sanctioned');
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function filledSeats(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
        ?array $placement = null,
    ): int {
        if ($designationId <= 0 || ! Schema::hasTable('hrms_employees')) {
            return 0;
        }

        $query = HrmsEmployee::query()
            ->where('designationId', $designationId)
            ->where('isActive', true);

        if ($employeeTypeId !== null && $employeeTypeId > 0 && Schema::hasColumn('hrms_employees', 'employeeTypeId')) {
            $query->where('employeeTypeId', $employeeTypeId);
        }

        if ($projectId !== null && $projectId > 0) {
            HrmsEmployeeTypeDetail::constrainProjectId($query, $projectId);
        }

        if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
            $query->where('id', '!=', $excludeEmployeeId);
        }

        HrmsSanctionedStrengthOfficeCapacity::constrainEmployeeQueryToPlacement($query, $placement);

        return (int) $query->count();
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function remainingSeats(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
        ?array $placement = null,
    ): int {
        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        if ($sanctioned <= 0) {
            return PHP_INT_MAX;
        }

        $totalRemaining = max(0, $sanctioned - self::filledSeats(
            $designationId,
            $employeeTypeId,
            $excludeEmployeeId,
            $projectId,
        ));

        $usedAtOffice = $placement === null
            ? 0
            : self::filledSeats(
                $designationId,
                $employeeTypeId,
                $excludeEmployeeId,
                $projectId,
                $placement,
            );

        return HrmsSanctionedStrengthOfficeCapacity::remainingSeats(
            $designationId,
            $totalRemaining,
            $usedAtOffice,
            $placement,
            $employeeTypeId,
            $projectId,
        );
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     */
    public static function isAtCapacity(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
        ?array $placement = null,
    ): bool {
        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        if ($sanctioned <= 0) {
            return false;
        }

        return self::remainingSeats(
            $designationId,
            $employeeTypeId,
            $excludeEmployeeId,
            $projectId,
            $placement,
        ) <= 0;
    }

    /**
     * @param  array{officeScope?: string, regionalOfficeId?: ?int, subOfficeId?: ?int}|null  $placement
     *
     * @throws ValidationException
     */
    public static function assertHasCapacity(
        ?HrmsDesignation $designation,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
        string $errorKey = 'data.designationId',
        ?array $placement = null,
    ): void {
        if (! self::shouldEnforce($designation) || ! $designation) {
            return;
        }

        $designationId = (int) $designation->getKey();
        if ($designationId <= 0) {
            return;
        }

        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        if ($sanctioned <= 0) {
            return;
        }

        $filledTotal = self::filledSeats(
            $designationId,
            $employeeTypeId,
            $excludeEmployeeId,
            $projectId,
        );
        $totalRemaining = max(0, $sanctioned - $filledTotal);

        if ($totalRemaining <= 0) {
            throw ValidationException::withMessages([
                $errorKey => __(
                    'Sanctioned strength for this designation is full (:filled / :sanctioned). No vacant strength remains.',
                    ['filled' => $filledTotal, 'sanctioned' => $sanctioned],
                ),
            ]);
        }

        $usedAtOffice = $placement === null
            ? 0
            : self::filledSeats(
                $designationId,
                $employeeTypeId,
                $excludeEmployeeId,
                $projectId,
                $placement,
            );

        HrmsSanctionedStrengthOfficeCapacity::assertWithinOfficeAllocation(
            $designationId,
            $totalRemaining,
            $usedAtOffice,
            $placement,
            $errorKey,
            $employeeTypeId,
            $projectId,
        );
    }
}
