<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;

class HrmsReports extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Reports';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_REPORTS;

    protected static ?string $slug = HrmsRouting::PAGE_REPORTS;

    protected string $view = 'filament.pages.hrms-reports.index';

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }
}
