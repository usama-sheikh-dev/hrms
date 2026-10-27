<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeTimeScale as HrmsEmployeeTimeScaleModel;
use App\Models\HrmsPayScale;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Domain logic for Employee → More → Time Scale.
 *
 * Keeps designation and posting; grants the next higher BPS for pay
 * (effective pay = timeScalePayScale ?? designation.payScale).
 */
final class HrmsEmployeeTimeScale
{
    public static function isEligible(?HrmsEmployee $employee): bool
    {
        if (! $employee) {
            return false;
        }

        if (! $employee->isCurrentlyActive()) {
            return false;
        }

        if (! HrmsEmployeeModuleCatalog::isRegularOrDeputationEmploymentType($employee->employeeTypeId)) {
            return false;
        }

        if ($employee->relationLoaded('deathCases')) {
            if ($employee->deathCases->isNotEmpty()) {
                return false;
            }
        } elseif ($employee->deathCases()->exists()) {
            return false;
        }

        return filled($employee->designationId);
    }

    /**
     * @throws ValidationException
     */
    public static function assertEligible(HrmsEmployee $employee): void
    {
        if (! $employee->isCurrentlyActive()) {
            throw ValidationException::withMessages([
                'timeScaleForm.effectiveDate' => __('Time Scale is only available for active employees.'),
            ]);
        }

        if (! HrmsEmployeeModuleCatalog::isRegularOrDeputationEmploymentType($employee->employeeTypeId)) {
            throw ValidationException::withMessages([
                'timeScaleForm.effectiveDate' => __('Time Scale is only available for Regular and Deputation employees.'),
            ]);
        }

        if ($employee->deathCases()->exists()) {
            throw ValidationException::withMessages([
                'timeScaleForm.effectiveDate' => __('Time Scale is not available for deceased employees.'),
            ]);
        }

        if (! filled($employee->designationId)) {
            throw ValidationException::withMessages([
                'timeScaleForm.effectiveDate' => __('Assign a designation before granting Time Scale.'),
            ]);
        }
    }

    /**
     * Designation BPS (seat/post scale) — not the Time Scale override.
     */
    public static function designationPayScale(HrmsEmployee $employee): ?HrmsPayScale
    {
        $employee->loadMissing('designation.payScale');

        $scale = $employee->designation?->payScale;

        return $scale instanceof HrmsPayScale ? $scale : null;
    }

    /**
     * Scale currently used for pay (Time Scale grant if set, else designation).
     */
    public static function effectivePayScale(HrmsEmployee $employee): ?HrmsPayScale
    {
        $employee->loadMissing(['timeScalePayScale', 'designation.payScale']);

        if ($employee->timeScalePayScale instanceof HrmsPayScale) {
            return $employee->timeScalePayScale;
        }

        return self::designationPayScale($employee);
    }

    /**
     * Next higher active pay scale for this employment type (one step).
     */
    public static function nextPayScale(HrmsEmployee $employee): ?HrmsPayScale
    {
        $current = self::effectivePayScale($employee);
        $typeId = filled($employee->employeeTypeId) ? (int) $employee->employeeTypeId : 0;

        if (! $current || $typeId <= 0 || ! filled($current->sortOrder)) {
            return null;
        }

        return HrmsPayScale::query()
            ->active()
            ->where('employeeTypeId', $typeId)
            ->where('sortOrder', ((int) $current->sortOrder) + 1)
            ->orderBy('id')
            ->first();
    }

    /**
     * @throws ValidationException
     */
    public static function assertCanGrant(
        HrmsEmployee $employee,
        string $effectiveDate,
        string $errorKeyPrefix = 'timeScaleForm',
    ): HrmsPayScale {
        self::assertEligible($employee);

        if ($effectiveDate === '') {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.effectiveDate' => __('The Time Scale effective date is required.'),
            ]);
        }

        try {
            $effective = Carbon::parse($effectiveDate)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.effectiveDate' => __('The Time Scale effective date is invalid.'),
            ]);
        }

        if ($effective->lt(Carbon::today()->startOfDay())) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.effectiveDate' => __('Time Scale effective date cannot be in the past.'),
            ]);
        }

        if ($employee->joiningDate && $effective->lt($employee->joiningDate->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.effectiveDate' => __('Time Scale effective date cannot be before the joining date.'),
            ]);
        }

        $current = self::effectivePayScale($employee);
        if (! $current) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.newPayScaleGrade' => __(
                    'Current pay scale could not be resolved. Configure the designation pay scale in Settings first.'
                ),
            ]);
        }

        $next = self::nextPayScale($employee);
        if (! $next) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.newPayScaleGrade' => __(
                    'No higher pay scale is available for this employment type. Time Scale cannot be granted.'
                ),
            ]);
        }

        return $next;
    }

    /**
     * @return array{
     *     effectiveDate: string,
     *     designation: string,
     *     oldPayScale: string,
     *     newPayScale: string,
     *     remarks: string,
     *     note: string
     * }
     *
     * @throws ValidationException
     */
    public static function previewImpact(
        HrmsEmployee $employee,
        string $effectiveDate,
        ?string $remarks = null,
    ): array {
        $next = self::assertCanGrant($employee, $effectiveDate);
        $current = self::effectivePayScale($employee);
        $employee->loadMissing('designation');

        return [
            'effectiveDate' => Carbon::parse($effectiveDate)->format('d-m-Y'),
            'designation' => trim((string) ($employee->designation?->name ?? '')) ?: '—',
            'oldPayScale' => trim((string) ($current?->name ?? '')) ?: '—',
            'newPayScale' => trim((string) $next->name) ?: '—',
            'remarks' => trim((string) ($remarks ?? '')) ?: '—',
            'note' => __(
                'Designation and posting will not change. The employee will be paid on the granted Time Scale BPS.'
            ),
        ];
    }

    /**
     * @throws ValidationException
     */
    public static function grant(
        HrmsEmployee $employee,
        string $effectiveDate,
        ?string $remarks = null,
        ?int $performedBy = null,
    ): HrmsEmployeeTimeScaleModel {
        $next = self::assertCanGrant($employee, $effectiveDate);
        $current = self::effectivePayScale($employee);
        $actorId = $performedBy ?? (Auth::id() ? (int) Auth::id() : null);

        $employee->loadMissing(['designation.payScale', 'timeScalePayScale']);

        return DB::transaction(function () use (
            $employee,
            $effectiveDate,
            $next,
            $current,
            $remarks,
            $actorId,
        ): HrmsEmployeeTimeScaleModel {
            $history = HrmsEmployeeTimeScaleModel::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'effectiveDate' => $effectiveDate,
                'designationId' => filled($employee->designationId) ? (int) $employee->designationId : null,
                'oldPayScaleId' => $current ? (int) $current->getKey() : null,
                'newPayScaleId' => (int) $next->getKey(),
                'remarks' => trim((string) ($remarks ?? '')) ?: null,
                'performedBy' => $actorId,
                'performedAt' => now(),
            ]);

            $employee->timeScalePayScaleId = (int) $next->getKey();
            $employee->save();

            return $history;
        });
    }

    /**
     * Clear Time Scale pay override (e.g. after formal Promotion).
     */
    public static function clearCurrentGrant(HrmsEmployee $employee): void
    {
        if (! filled($employee->timeScalePayScaleId)) {
            return;
        }

        $employee->timeScalePayScaleId = null;
        $employee->save();
    }
}
