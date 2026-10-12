<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsAttendanceTabs
{
    public const DAILY = 'daily';

    public const MONTHLY = 'monthly';

    public const EMPLOYEE_WISE = 'employee-wise';

    /**
     * @return list<string>
     */
    public static function reportTabIds(): array
    {
        return [self::DAILY, self::MONTHLY, self::EMPLOYEE_WISE];
    }
}
