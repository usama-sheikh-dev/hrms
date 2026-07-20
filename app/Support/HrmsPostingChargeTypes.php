<?php

declare(strict_types=1);

namespace App\Support;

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
}
