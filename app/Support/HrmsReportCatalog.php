<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsReportCatalog
{
    public const SLUG_SANCTIONED_STRENGTH = 'sanctioned-strength';

    public const SLUG_DISTRIBUTED_SEATS = 'distributed-seats';

    public const SLUG_ATTENDANCE = 'reports/attendance';

    public const SLUG_EMPLOYEE_ANALYTICS = 'reports/employee-analytics';

    public const SLUG_LEAVE = 'reports/leave';

    /** @deprecated Use SLUG_EMPLOYEE_ANALYTICS */
    public const SLUG_WORKFORCE_ANALYTICS = self::SLUG_EMPLOYEE_ANALYTICS;

    /**
     * @return list<array{slug: string, title: string, description: string, icon: string, variant: string, pageClass: class-string}>
     */
    public static function cards(): array
    {
        return [
            [
                'slug' => self::SLUG_SANCTIONED_STRENGTH,
                'title' => 'Sanctioned Strength',
                'description' => 'Multi-select employment types, designations, and pay scales; view sanctioned vs filled posts by office and export the filtered list.',
                'icon' => 'ti ti-building-community',
                'variant' => 'sanctioned',
                'pageClass' => \App\Filament\Pages\HrmsSanctionedStrength::class,
            ],
            [
                'slug' => self::SLUG_DISTRIBUTED_SEATS,
                'title' => 'Distributed Seats',
                'description' => 'Office-wise seat allocation matrix with multi-select filters; export the distributed seats report.',
                'icon' => 'ti ti-layout-grid',
                'variant' => 'sanctioned',
                'pageClass' => \App\Filament\Pages\HrmsDistributedSeats::class,
            ],
            [
                'slug' => self::SLUG_EMPLOYEE_ANALYTICS,
                'title' => 'Employee Reports',
                'description' => 'Filter by office type, designation, employment type, and status; drill down the organogram with checkboxes, then export selected columns.',
                'icon' => 'ti ti-chart-bar',
                'variant' => 'analytics',
                'pageClass' => \App\Filament\Pages\Reports\HrmsReportWorkforceAnalytics::class,
            ],
            [
                'slug' => self::SLUG_ATTENDANCE,
                'title' => 'Attendance Reports',
                'description' => 'Daily summary, monthly employee stats, late arrivals, absentees, and missing check-out.',
                'icon' => 'ti ti-calendar-stats',
                'variant' => 'attendance',
                'pageClass' => \App\Filament\Pages\Reports\HrmsReportAttendance::class,
            ],
            [
                'slug' => self::SLUG_LEAVE,
                'title' => 'Leave Reports',
                'description' => 'Filter leave requests by date range, leave type, status, and employment type; search and export to Excel.',
                'icon' => 'ti ti-calendar-off',
                'variant' => 'leave',
                'pageClass' => \App\Filament\Pages\Reports\HrmsReportLeave::class,
            ],
        ];
    }

    public static function indexUrl(): string
    {
        return \App\Filament\Pages\HrmsReports::getUrl();
    }
}
