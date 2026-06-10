<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsAttendanceTabs
{
    public const DAILY = 'daily';

    public const MONTHLY = 'monthly';

    /**
     * @return list<string>
     */
    public static function reportTabIds(): array
    {
        return [self::DAILY, self::MONTHLY];
    }
}
