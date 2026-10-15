<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsBudget;
use App\Models\HrmsBudgetReappropriation;
use App\Support\Hrms;
use App\Support\HrmsBudgetService;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Re-appropriation history for one Medical / House allocation.
 */
abstract class HrmsBudgetSettingsReappropriationHistory extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.budget-settings-reappropriation-history';

    public ?int $budgetId = null;

    abstract public static function budgetCategory(): string;

    /**
     * @return class-string<HrmsBudgetSettings>
     */
    abstract public static function listPageClass(): string;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::can($user, 'HRMS_BUDGET_SETTINGS', 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        abort_unless(Schema::hasTable('hrms_budget_reappropriations'), 404);

        $budget = HrmsBudget::query()->findOrFail((int) $record);
        abort_unless((string) $budget->category === static::budgetCategory(), 404);

        $this->budgetId = (int) $budget->id;
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-budget-settings-history']);
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $listClass = static::listPageClass();
        $label = $listClass::categoryLabelFor(static::budgetCategory());
        $budget = $this->budget();

        return [
            'listUrl' => $listClass::getUrl(),
            'sectionLabel' => $label.' '.__('Budget'),
            'historyTitle' => __('Re-appropriation history'),
            'historyRows' => $this->historyRows(),
            'budget' => $budget,
            'allocation' => $budget
                ? HrmsBudgetService::allocationSnapshot($budget)
                : [],
        ];
    }

    /**
     * @return Collection<int, HrmsBudgetReappropriation>
     */
    protected function historyRows(): Collection
    {
        if ($this->budgetId === null || ! Schema::hasTable('hrms_budget_reappropriations')) {
            return collect();
        }

        return HrmsBudgetReappropriation::query()
            ->where('hrmsBudgetId', $this->budgetId)
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    protected function budget(): ?HrmsBudget
    {
        if ($this->budgetId === null) {
            return null;
        }

        $budget = HrmsBudget::query()->find($this->budgetId);
        if (! $budget || (string) $budget->category !== static::budgetCategory()) {
            return null;
        }

        return $budget;
    }
}
