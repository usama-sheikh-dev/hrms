<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsFyBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsMedicalBudgetSettings extends HrmsBudgetSettings
{
    protected static ?string $title = 'Medical Reimbursement Budget';

    protected static string $routePath = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS;
    }

    public static function budgetCategory(): string
    {
        return HrmsFyBudgetService::CATEGORY_MEDICAL;
    }

    public static function createPageClass(): string
    {
        return HrmsMedicalBudgetSettingsCreate::class;
    }

    public static function editPageClass(): string
    {
        return HrmsMedicalBudgetSettingsEdit::class;
    }
}
