<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsFyBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsMedicalBudgetSettingsEdit extends HrmsBudgetSettingsEdit
{
    protected static ?string $title = 'Edit medical budget';

    protected static string $routePath = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_EDIT;

    protected static ?string $slug = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_EDIT;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_EDIT;
    }

    public static function budgetCategory(): string
    {
        return HrmsFyBudgetService::CATEGORY_MEDICAL;
    }

    public static function listPageClass(): string
    {
        return HrmsMedicalBudgetSettings::class;
    }
}
