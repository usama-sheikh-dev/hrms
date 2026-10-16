<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\Hrms;
use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;

/**
 * Legacy list URL → unified Budget Settings hub (Medical tab).
 */
class HrmsMedicalBudgetSettings extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Medical Reimbursement Budget';

    protected static string $routePath = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;

    protected string $view = 'filament.pages.budget-settings-redirect';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::can($user, 'HRMS_BUDGET_SETTINGS', 'read');
    }

    public function mount(): void
    {
        $this->redirect(
            HrmsBudgetSettings::listUrlForCategory(HrmsBudgetService::CATEGORY_MEDICAL),
            navigate: false,
        );
    }
}
