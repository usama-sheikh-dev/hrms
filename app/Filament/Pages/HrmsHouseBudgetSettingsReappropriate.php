<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsHouseBudgetSettingsReappropriate extends HrmsBudgetSettingsReappropriate
{
    protected static ?string $title = 'Re-appropriate House Budget';

    protected static string $routePath = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATE;

    protected static ?string $slug = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATE;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATE;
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
