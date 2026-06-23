<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsReportCatalog
{
    public const SLUG_ATTENDANCE = 'reports/attendance';

    public const SLUG_EMPLOYEE_ANALYTICS = 'reports/employee-analytics';

    /** @deprecated Use SLUG_EMPLOYEE_ANALYTICS */
    public const SLUG_WORKFORCE_ANALYTICS = self::SLUG_EMPLOYEE_ANALYTICS;

    /**
     * @return list<array{slug: string, title: string, description: string, icon: string, variant: string, pageClass: class-string}>
     */
    public static function cards(): array
    {
        return [
            [
                'slug' => self::SLUG_ATTENDANCE,
                'title' => 'Attendance Reports',
                'description' => 'Daily summary, monthly employee stats, late arrivals, absentees, and missing check-out.',
                'icon' => 'ti ti-calendar-stats',
                'variant' => 'attendance',
                'pageClass' => \App\Filament\Pages\Reports\HrmsReportAttendance::class,
            ],
            [
                'slug' => self::SLUG_EMPLOYEE_ANALYTICS,
                'title' => 'Employee Analytics',
                'description' => 'Multi-filter employee search by post, BPS band, appointment mode, centre, gender, and qualification.',
                'icon' => 'ti ti-chart-bar',
                'variant' => 'analytics',
                'pageClass' => \App\Filament\Pages\Reports\HrmsReportWorkforceAnalytics::class,
            ],
        ];
    }

    public static function indexUrl(): string
    {
        return \App\Filament\Pages\HrmsReports::getUrl();
    }
}
