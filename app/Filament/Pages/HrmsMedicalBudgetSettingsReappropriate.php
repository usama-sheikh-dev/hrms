<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsMedicalBudgetSettingsReappropriate extends HrmsBudgetSettingsReappropriate
{
    protected static ?string $title = 'Re-appropriate Medical Budget';

    protected static string $routePath = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_REAPPROPRIATE;

    protected static ?string $slug = HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_REAPPROPRIATE;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS_REAPPROPRIATE;
    }

    public static function budgetCategory(): string
    {
        return HrmsBudgetService::CATEGORY_MEDICAL;
    }

    public static function listPageClass(): string
    {
        return HrmsMedicalBudgetSettings::class;
    }
}
