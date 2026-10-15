<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsHouseBudgetSettingsReappropriationHistory extends HrmsBudgetSettingsReappropriationHistory
{
    protected static ?string $title = 'House Budget Re-appropriation History';

    protected static string $routePath = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATION_HISTORY;

    protected static ?string $slug = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATION_HISTORY;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATION_HISTORY;
    }

    public static function budgetCategory(): string
    {
        return HrmsBudgetService::CATEGORY_HOUSE;
    }

    public static function listPageClass(): string
    {
        return HrmsHouseBudgetSettings::class;
    }
}
