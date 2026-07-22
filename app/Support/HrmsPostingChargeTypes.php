<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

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
        return [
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
        return $chargeType === self::ADDITIONAL;
    }

    public static function usesOneUpDesignation(?string $chargeType): bool
    {
        return in_array($chargeType, [self::CURRENT, self::ACTING, self::LOOK_AFTER], true);
    }

    /**
     * Additional Charge → current designation.
     * Current / Acting / Look After → one role level above current designation.
     */
    public static function resolvePositionDesignation(HrmsEmployee $employee, ?string $chargeType): ?HrmsDesignation
    {
        if (! filled($chargeType) || ! in_array($chargeType, self::values(), true)) {
            return null;
        }

        $employee->loadMissing('designation');

        if (self::usesCurrentDesignation($chargeType)) {
            return $employee->designation;
        }

        if (! self::usesOneUpDesignation($chargeType)) {
            return null;
        }

        $currentCode = filled($employee->roleLevelCode)
            ? (string) $employee->roleLevelCode
            : (filled($employee->designation?->roleLevelCode)
                ? (string) $employee->designation->roleLevelCode
                : HrmsDesignationPlacement::inferRoleCodeFromName((string) ($employee->designation?->name ?? '')));

        $parentCode = HrmsNavttcRoleLevels::parentRoleCode($currentCode);
        if (! filled($parentCode)) {
            return null;
        }

        $query = HrmsDesignation::query()
            ->active()
            ->where('roleLevelCode', $parentCode);

        if (filled($employee->orgWingId)) {
            $sameWing = (clone $query)
                ->where('orgWingId', $employee->orgWingId)
                ->orderBy('name')
                ->first();
            if ($sameWing) {
                return $sameWing;
            }
        }

        if (filled($employee->orgHeadId)) {
            $sameHead = (clone $query)
                ->where('orgHeadId', $employee->orgHeadId)
                ->orderBy('name')
                ->first();
            if ($sameHead) {
                return $sameHead;
            }
        }

        return $query->orderBy('name')->first();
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
