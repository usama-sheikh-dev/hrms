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
 * (Regular BPS &lt; 17, Regular ≥ 17 without Org Type, and all other employee types).
 *
 * Enforced only when Sanctioned Strength is configured (sanctioned &gt; 0) for the
 * designation + employee type (+ project when applicable).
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

    public static function filledSeats(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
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

        if ($projectId !== null && $projectId > 0 && Schema::hasColumn('hrms_employees', 'projectId')) {
            $query->where('projectId', $projectId);
        }

        if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
            $query->where('id', '!=', $excludeEmployeeId);
        }

        return (int) $query->count();
    }

    public static function remainingSeats(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
    ): int {
        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        if ($sanctioned <= 0) {
            return PHP_INT_MAX;
        }

        return max(0, $sanctioned - self::filledSeats(
            $designationId,
            $employeeTypeId,
            $excludeEmployeeId,
            $projectId,
        ));
    }

    public static function isAtCapacity(
        int $designationId,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
    ): bool {
        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        if ($sanctioned <= 0) {
            return false;
        }

        return self::filledSeats($designationId, $employeeTypeId, $excludeEmployeeId, $projectId) >= $sanctioned;
    }

    /**
     * @throws ValidationException
     */
    public static function assertHasCapacity(
        ?HrmsDesignation $designation,
        ?int $employeeTypeId,
        ?int $excludeEmployeeId = null,
        ?int $projectId = null,
        string $errorKey = 'data.designationId',
    ): void {
        if (! self::shouldEnforce($designation) || ! $designation) {
            return;
        }

        $designationId = (int) $designation->getKey();
        if ($designationId <= 0) {
            return;
        }

        if (! self::isAtCapacity($designationId, $employeeTypeId, $excludeEmployeeId, $projectId)) {
            return;
        }

        $sanctioned = self::sanctionedSeats($designationId, $employeeTypeId, $projectId);
        $filled = self::filledSeats($designationId, $employeeTypeId, $excludeEmployeeId, $projectId);

        throw ValidationException::withMessages([
            $errorKey => __(
                'Sanctioned strength for this designation is full (:filled / :sanctioned). No vacant strength remains.',
                ['filled' => $filled, 'sanctioned' => $sanctioned],
            ),
        ]);
    }
}
