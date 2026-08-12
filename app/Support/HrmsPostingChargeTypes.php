<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsChargeType;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Extension / charge helpers. Charge type labels come from hrms_charge_types.
 */
final class HrmsPostingChargeTypes
{
    public const ADDITIONAL = 'additional_charge';

    public const CURRENT = 'current_charge';

    public const ACTING = 'acting_charge';

    public const LOOK_AFTER = 'look_after_charge';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        $codes = HrmsChargeType::activeCodes();

        return $codes !== [] ? $codes : [
            self::ADDITIONAL,
            self::CURRENT,
            self::ACTING,
            self::LOOK_AFTER,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = HrmsChargeType::selectOptions();

        if ($options !== []) {
            return $options;
        }

        // Fallback before seeder/migration runs.
        return [
            self::ADDITIONAL => __('Additional Charge'),
            self::CURRENT => __('Current Charge'),
            self::ACTING => __('Acting Charge'),
            self::LOOK_AFTER => __('Look After Charge'),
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

    public static function usesCurrentDesignation(?string $chargeType): bool
    {
        $rule = HrmsChargeType::positionRuleFor($chargeType);
        if ($rule !== null) {
            return in_array($rule, [
                HrmsChargeType::POSITION_CURRENT,
                HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            ], true);
        }

        // Fallback: Additional = current + one-up; Current / Acting / Look After = current only.
        return filled($chargeType);
    }

    public static function usesOneUpDesignation(?string $chargeType): bool
    {
        $rule = HrmsChargeType::positionRuleFor($chargeType);
        if ($rule !== null) {
            return in_array($rule, [
                HrmsChargeType::POSITION_ONE_UP,
                HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            ], true);
        }

        return $chargeType === self::ADDITIONAL;
    }

    /**
     * Designation choices for Extension → Type of Charge.
     * Additional Charge: current designation + one hierarchy step up (single preferred title).
     * Current / Acting / Look After: current designation only.
     *
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptionsForCharge(HrmsEmployee $employee, ?string $chargeType): array
    {
        if (! filled($chargeType) || ! in_array($chargeType, self::values(), true)) {
            return [];
        }

        $employee->loadMissing('designation');
        $options = [];
        $seenIds = [];

        $push = static function (?HrmsDesignation $designation) use (&$options, &$seenIds): void {
            if (! $designation) {
                return;
            }
            $name = trim((string) $designation->name);
            if ($name === '') {
                return;
            }
            $id = (string) $designation->getKey();
            if (isset($seenIds[$id])) {
                return;
            }
            $seenIds[$id] = true;
            $options[] = [
                'id' => $id,
                'name' => $name,
            ];
        };

        if (self::usesCurrentDesignation($chargeType)) {
            $push(self::resolveCurrentDesignation($employee));
        }

        if (self::usesOneUpDesignation($chargeType)) {
            $push(self::preferredOneUpDesignation($employee));
        }

        return $options;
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
            $inferred = HrmsDesignationPlacement::inferRoleCodeFromName($designationName);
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
                ->where(function ($q) use ($roleCode, $roleTitle): void {
                    if (filled($roleCode)) {
                        $q->where('roleLevelCode', $roleCode);
                    }
                    $q->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($roleTitle)])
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
        $fromCurrent = filled($current?->roleLevelCode)
            ? (string) $current->roleLevelCode
            : HrmsDesignationPlacement::inferRoleCodeFromName((string) ($current?->name ?? ''));

        $fromLinkedDesignation = filled($employee->designation?->roleLevelCode)
            ? (string) $employee->designation->roleLevelCode
            : HrmsDesignationPlacement::inferRoleCodeFromName((string) ($employee->designation?->name ?? ''));

        $fromEmployee = filled($employee->roleLevelCode)
            ? (string) $employee->roleLevelCode
            : null;

        $codes = [];
        foreach ([$fromCurrent, $fromLinkedDesignation, $fromEmployee] as $code) {
            if (filled($code) && ! in_array($code, $codes, true)) {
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
        $query = HrmsDesignation::query()->active();
        $query->where(function ($q) use ($parentCode, $parentTitle): void {
            $q->where('roleLevelCode', $parentCode);
            if ($parentTitle !== '') {
                $q->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($parentTitle)])
                    ->orWhereRaw('LOWER(name) LIKE ?', [mb_strtolower($parentTitle).'%']);
            }
        });

        if (filled($orgWingId)) {
            $wingMatches = (clone $query)
                ->where('orgWingId', (int) $orgWingId)
                ->orderBy('name')
                ->orderBy('id')
                ->get();
            if ($wingMatches->isNotEmpty()) {
                return self::uniqueDesignationsByName($wingMatches->all());
            }
        }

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
        $currentGrade = filled($employee->payScaleGrade)
            ? HrmsPayScaleGrades::normalize((string) $employee->payScaleGrade)
            : HrmsPayScaleGrades::normalize((string) ($employee->designation?->payScaleGrade ?? ''));

        $currentBps = self::bpsNumber($currentGrade);
        if ($currentBps === null) {
            return [];
        }

        $candidates = HrmsDesignation::query()
            ->active()
            ->whereNull('projectId')
            ->whereNotNull('payScaleGrade')
            ->when(
                filled($employee->designationId),
                fn ($q) => $q->where('id', '!=', (int) $employee->designationId),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'payScaleGrade', 'roleLevelCode']);

        $nextBps = null;
        foreach ($candidates as $designation) {
            $bps = self::bpsNumber(HrmsPayScaleGrades::normalize((string) $designation->payScaleGrade));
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
            $bps = self::bpsNumber(HrmsPayScaleGrades::normalize((string) $designation->payScaleGrade));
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
    public static function resolvePositionDesignation(HrmsEmployee $employee, ?string $chargeType): ?HrmsDesignation
    {
        $options = self::designationOptionsForCharge($employee, $chargeType);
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
