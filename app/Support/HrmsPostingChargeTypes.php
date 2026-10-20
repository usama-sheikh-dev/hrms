<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsChargeType;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Extension / charge helpers. Charge type labels come from hrms_charge_types (keyed by id).
 */
final class HrmsPostingChargeTypes
{
    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return HrmsChargeType::activeIds();
    }

    /**
     * @return array<int|string, string>
     */
    public static function options(): array
    {
        $options = HrmsChargeType::selectOptions();

        if ($options !== []) {
            return $options;
        }

        // Fallback before seeder/migration runs (keys match expected seed order).
        return [
            1 => __('Additional Charge'),
            2 => __('Current Charge'),
            3 => __('Acting Charge'),
            4 => __('Look After Charge'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            '89_days' => __('89 days'),
            '3_months' => __('3 months'),
            '6_months' => __('6 months'),
            '1_year' => __('1 year'),
            'other' => __('Other'),
        ];
    }

    public static function usesCurrentDesignation(int|string|null $chargeTypeId): bool
    {
        $rule = HrmsChargeType::positionRuleFor($chargeTypeId);
        if ($rule !== null) {
            return in_array($rule, [
                HrmsChargeType::POSITION_CURRENT,
                HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            ], true);
        }

        // Fallback when catalog missing: any selected type includes current designation.
        return filled($chargeTypeId);
    }

    public static function usesOneUpDesignation(int|string|null $chargeTypeId): bool
    {
        $rule = HrmsChargeType::positionRuleFor($chargeTypeId);
        if ($rule !== null) {
            return in_array($rule, [
                HrmsChargeType::POSITION_ONE_UP,
                HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            ], true);
        }

        return false;
    }

    /**
     * Designation choices for Type of Charge (by charge type id).
     * Always uses Regular catalog designation IDs (same titles as Deputation, different ids)
     * so HQ / vacant-seat organogram logic stays correct for Regular and Deputation employees.
     * Filtered by exact BPS from positionRule:
     * - current → same BPS as employee
     * - one_up → exact next BPS (e.g. 17 → 18)
     * - current_and_one_up → current BPS and next BPS
     *
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptionsForCharge(HrmsEmployee $employee, int|string|null $chargeTypeId): array
    {
        if (! filled($chargeTypeId)) {
            return [];
        }

        $chargeTypeKey = (string) $chargeTypeId;
        if (! in_array($chargeTypeKey, self::values(), true)) {
            return [];
        }

        $allowedBps = self::allowedBpsForCharge($employee, $chargeTypeId);
        if ($allowedBps === []) {
            return [];
        }

        $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();
        if ($regularTypeId === null) {
            return [];
        }

        $rows = HrmsDesignation::query()
            ->active()
            ->whereNotNull('payScaleId')
            ->whereNull('projectId')
            ->whereHas(
                'employeeTypes',
                fn ($q) => $q->where('hrms_employee_types.id', $regularTypeId),
            )
            ->with(['payScale:id,name'])
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'payScaleId']);

        $options = [];
        $seenNames = [];
        foreach ($rows as $designation) {
            $bps = self::bpsNumber(HrmsPayScaleGrades::normalize((string) ($designation->payScaleLabel() ?? '')));
            if ($bps === null || ! in_array($bps, $allowedBps, true)) {
                continue;
            }

            $name = trim((string) $designation->name);
            if ($name === '') {
                continue;
            }

            $nameKey = mb_strtolower($name);
            if (isset($seenNames[$nameKey])) {
                continue;
            }
            $seenNames[$nameKey] = true;

            $options[] = [
                'id' => (string) $designation->getKey(),
                'name' => $name,
            ];
        }

        return $options;
    }

    /**
     * @return list<int>
     */
    public static function allowedBpsForCharge(HrmsEmployee $employee, int|string|null $chargeTypeId): array
    {
        $currentBps = self::bpsNumber(
            HrmsPayScaleGrades::normalize((string) ($employee->resolvedPayScaleGrade() ?? ''))
        );
        if ($currentBps === null) {
            return [];
        }

        $rule = HrmsChargeType::positionRuleFor($chargeTypeId);

        return match ($rule) {
            HrmsChargeType::POSITION_ONE_UP => [$currentBps + 1],
            HrmsChargeType::POSITION_CURRENT_AND_ONE_UP => [$currentBps, $currentBps + 1],
            default => [$currentBps],
        };
    }

    /**
     * Inclusive day span: days=89 → end = start + 88 days.
     */
    public static function endDateFromStartAndDays(mixed $from, int $days): ?Carbon
    {
        if ($days <= 0 || ! filled($from)) {
            return null;
        }

        try {
            $start = $from instanceof CarbonInterface
                ? Carbon::instance($from)->startOfDay()
                : Carbon::parse((string) $from)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        return $start->copy()->addDays(max(0, $days - 1));
    }

    public static function durationDaysBetween(mixed $from, mixed $to): ?int
    {
        if (! filled($from) || ! filled($to)) {
            return null;
        }

        try {
            $start = $from instanceof CarbonInterface
                ? Carbon::instance($from)->startOfDay()
                : Carbon::parse((string) $from)->startOfDay();
            $end = $to instanceof CarbonInterface
                ? Carbon::instance($to)->startOfDay()
                : Carbon::parse((string) $to)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($end->lt($start)) {
            return null;
        }

        return (int) $start->diffInDays($end) + 1;
    }

    /**
     * Single next-higher designation for charge dropdowns.
     * Prefers the generic parent role title (e.g. "Deputy Director") over wing-specific variants.
     */
    public static function preferredOneUpDesignation(HrmsEmployee $employee): ?HrmsDesignation
    {
        $candidates = self::oneUpDesignations($employee);
        if ($candidates === []) {
            return null;
        }

        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $parentTitles = [];
        foreach (self::roleCodesToTryForOneUp($employee) as $roleCode) {
            $parentCode = HrmsNavttcRoleLevels::parentRoleCode($roleCode);
            if (! filled($parentCode)) {
                continue;
            }
            $title = mb_strtolower(trim((string) (HrmsNavttcRoleLevels::get($parentCode)['title'] ?? '')));
            if ($title !== '' && ! in_array($title, $parentTitles, true)) {
                $parentTitles[] = $title;
            }
        }

        foreach ($parentTitles as $titleLower) {
            foreach ($candidates as $designation) {
                if (mb_strtolower(trim((string) $designation->name)) === $titleLower) {
                    return $designation;
                }
            }
        }

        usort($candidates, static function (HrmsDesignation $a, HrmsDesignation $b): int {
            $aParen = str_contains((string) $a->name, '(');
            $bParen = str_contains((string) $b->name, '(');
            if ($aParen !== $bParen) {
                return $aParen ? 1 : -1;
            }

            return strlen(trim((string) $a->name)) <=> strlen(trim((string) $b->name));
        });

        return $candidates[0] ?? null;
    }

    /**
     * Best match for the employee's current post (role-aware when designationId is wrong).
     */
    public static function resolveCurrentDesignation(HrmsEmployee $employee): ?HrmsDesignation
    {
        $employee->loadMissing('designation');

        $roleCode = filled($employee->roleLevelCode) ? (string) $employee->roleLevelCode : null;
        $roleTitle = $roleCode ? (string) (HrmsNavttcRoleLevels::get($roleCode)['title'] ?? '') : '';
        $designationName = trim((string) ($employee->designation?->name ?? ''));

        if ($employee->designation && $roleTitle !== '') {
            $inferred = HrmsDesignationPlacement::roleLevelCodeForDesignation($employee->designation);
            $designationLower = mb_strtolower($designationName);
            $roleLower = mb_strtolower($roleTitle);

            if ($inferred === $roleCode || $designationLower === $roleLower) {
                return $employee->designation;
            }

            // Keep linked post when it is a more specific title than the role label
            // (e.g. role "Assistant" vs designation "Assistant Director").
            if ($roleLower !== '' && str_contains($designationLower, $roleLower) && $designationLower !== $roleLower) {
                return $employee->designation;
            }
        } elseif ($employee->designation && ! filled($roleCode)) {
            return $employee->designation;
        }

        if ($roleTitle !== '') {
            $match = HrmsDesignation::query()
                ->active()
                ->where(function ($q) use ($roleTitle): void {
                    $q->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($roleTitle)])
                        ->orWhereRaw('LOWER(name) LIKE ?', [mb_strtolower($roleTitle).'%']);
                })
                ->orderBy('id')
                ->first();
            if ($match) {
                return $match;
            }
        }

        return $employee->designation;
    }

    /**
     * @return list<HrmsDesignation>
     */
    public static function oneUpDesignations(HrmsEmployee $employee): array
    {
        $employee->loadMissing('designation');

        foreach (self::roleCodesToTryForOneUp($employee) as $roleCode) {
            $byRole = self::oneUpDesignationsForRoleCode($roleCode, $employee->orgWingId);
            if ($byRole !== []) {
                return $byRole;
            }
        }

        return self::oneUpDesignationsByPayScale($employee);
    }

    /**
     * Try designation-derived level first, then employee roleLevelCode.
     * Employee role is only a fallback when designation one-up is empty
     * (e.g. DG employee wrongly linked to Executive Director — ED one-up is Chairman,
     * which may be absent from the catalog, then DG → ED succeeds).
     *
     * @return list<string>
     */
    private static function roleCodesToTryForOneUp(HrmsEmployee $employee): array
    {
        $current = self::resolveCurrentDesignation($employee);
        $fromCurrent = HrmsDesignationPlacement::roleLevelCodeForDesignation($current);

        $linked = $employee->relationLoaded('designation')
            ? $employee->designation
            : $employee->designation()->with('orgType')->first();
        $fromLinkedDesignation = HrmsDesignationPlacement::roleLevelCodeForDesignation($linked);

        $fromEmployee = HrmsDesignationPlacement::roleLevelCodeForDesignation(
            $linked ?? $employee->designation
        );

        $codes = [];
        foreach ([$fromCurrent, $fromLinkedDesignation, $fromEmployee] as $code) {
            if (filled($code)
                && $code !== HrmsNavttcRoleLevels::ROLE_EMPLOYEE
                && ! in_array($code, $codes, true)
            ) {
                $codes[] = (string) $code;
            }
        }

        return $codes;
    }

    /**
     * @return list<HrmsDesignation>
     */
    private static function oneUpDesignationsForRoleCode(string $currentCode, mixed $orgWingId = null): array
    {
        $parentCode = HrmsNavttcRoleLevels::parentRoleCode($currentCode);
        if (! filled($parentCode)) {
            return [];
        }

        $parentTitle = (string) (HrmsNavttcRoleLevels::get($parentCode)['title'] ?? '');
        if ($parentTitle === '') {
            return [];
        }

        $query = HrmsDesignation::query()->active();
        $query->where(function ($q) use ($parentTitle): void {
            $q->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($parentTitle)])
                ->orWhereRaw('LOWER(name) LIKE ?', [mb_strtolower($parentTitle).'%']);
        });

        return self::uniqueDesignationsByName(
            $query->orderBy('name')->orderBy('id')->get()->all()
        );
    }

    /**
     * Fallback when role hierarchy is missing on catalog posts: next higher BPS band.
     *
     * @return list<HrmsDesignation>
     */
    private static function oneUpDesignationsByPayScale(HrmsEmployee $employee): array
    {
        $currentGrade = HrmsPayScaleGrades::normalize((string) ($employee->resolvedPayScaleGrade() ?? ''));

        $currentBps = self::bpsNumber($currentGrade);
        if ($currentBps === null) {
            return [];
        }

        $candidates = HrmsDesignation::query()
            ->active()
            ->whereNull('projectId')
            ->whereNotNull('payScaleId')
            ->with(['payScale:id,name'])
            ->when(
                filled($employee->designationId),
                fn ($q) => $q->where('id', '!=', (int) $employee->designationId),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'payScaleId']);

        $nextBps = null;
        foreach ($candidates as $designation) {
            $bps = self::bpsNumber(HrmsPayScaleGrades::normalize((string) ($designation->payScaleLabel() ?? '')));
            if ($bps === null || $bps <= $currentBps) {
                continue;
            }
            if ($nextBps === null || $bps < $nextBps) {
                $nextBps = $bps;
            }
        }

        if ($nextBps === null) {
            return [];
        }

        $matches = [];
        foreach ($candidates as $designation) {
            $bps = self::bpsNumber(HrmsPayScaleGrades::normalize((string) ($designation->payScaleLabel() ?? '')));
            if ($bps === $nextBps) {
                $matches[] = $designation;
            }
        }

        return self::uniqueDesignationsByName($matches);
    }

    private static function bpsNumber(?string $grade): ?int
    {
        if (! filled($grade)) {
            return null;
        }

        if (preg_match('/(\d{1,2})/', (string) $grade, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * @param  list<HrmsDesignation>  $designations
     * @return list<HrmsDesignation>
     */
    private static function uniqueDesignationsByName(array $designations): array
    {
        $unique = [];
        $seenNames = [];

        foreach ($designations as $designation) {
            $key = mb_strtolower(trim((string) $designation->name));
            if ($key === '' || isset($seenNames[$key])) {
                continue;
            }
            $seenNames[$key] = true;
            $unique[] = $designation;
        }

        return $unique;
    }

    /**
     * Prefer first matching option for the charge type (current designation when present).
     */
    public static function resolvePositionDesignation(HrmsEmployee $employee, int|string|null $chargeTypeId): ?HrmsDesignation
    {
        $options = self::designationOptionsForCharge($employee, $chargeTypeId);
        if ($options === []) {
            return null;
        }

        return HrmsDesignation::query()->find((int) $options[0]['id']);
    }

    public static function periodEndDate(?string $period, mixed $from): ?Carbon
    {
        if (! filled($period) || $period === 'other' || ! filled($from)) {
            return null;
        }

        try {
            $start = $from instanceof CarbonInterface
                ? Carbon::instance($from)->startOfDay()
                : Carbon::parse((string) $from)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        return match ($period) {
            '89_days' => $start->copy()->addDays(88),
            '3_months' => $start->copy()->addMonths(3)->subDay(),
            '6_months' => $start->copy()->addMonths(6)->subDay(),
            '1_year' => $start->copy()->addYear()->subDay(),
            default => null,
        };
    }
}
