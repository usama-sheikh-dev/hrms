<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\HrmsSanctionedStrength;
use App\Support\Hrms;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;

/**
 * Legacy route under reports/ — redirects to the standalone Sanctioned Strength page.
 *
 * @deprecated Use {@see HrmsSanctionedStrength}
 */
class HrmsReportSanctionedStrength extends Page
{
    protected static ?string $title = 'Sanctioned Strength';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.sanctioned-strength';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_SANCTIONED_STRENGTH;
    }

    public static function canAccess(): bool
    {
        return HrmsSanctionedStrength::canAccess();
    }

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && (Hrms::mayLoginToPanel($user) || Hrms::can($user, 'HRMS_REPORTS', 'read')), 403);

        $this->redirect(HrmsSanctionedStrength::getUrl(), navigate: false);
    }
}
