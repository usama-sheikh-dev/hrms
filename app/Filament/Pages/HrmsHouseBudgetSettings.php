<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Panel;

class HrmsHouseBudgetSettings extends HrmsBudgetSettings
{
    protected static ?string $title = 'House Requisition Budget';

    protected static string $routePath = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS;
    }

    public static function budgetCategory(): string
    {
        return HrmsBudgetService::CATEGORY_HOUSE;
    }

    public static function createPageClass(): string
    {
        return HrmsHouseBudgetSettingsCreate::class;
    }

    public static function editPageClass(): string
    {
        return HrmsHouseBudgetSettingsEdit::class;
    }

    public static function reappropriatePageClass(): string
    {
        return HrmsHouseBudgetSettingsReappropriate::class;
    }

    public static function reappropriationHistoryPageClass(): string
    {
        return HrmsHouseBudgetSettingsReappropriationHistory::class;
    }
}
