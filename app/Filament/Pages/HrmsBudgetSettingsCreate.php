<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsFyBudget;
use App\Support\Hrms;
use App\Support\HrmsFyBudgetService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Shared create logic for category-scoped budget settings (Medical / House).
 */
abstract class HrmsBudgetSettingsCreate extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.budget-settings-create';

    /** @var array{amount: string, dateFrom: string} */
    public array $form = [
        'amount' => '',
        'dateFrom' => '',
    ];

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

        return Hrms::can($user, 'HRMS_BUDGET_SETTINGS', 'update');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        $this->resetCreateForm();
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'amount' => 'Amount',
            'dateFrom' => 'Date from',
        ];
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-budget-settings-form']);
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $listClass = static::listPageClass();
        $label = $listClass::categoryLabelFor(static::budgetCategory());

        return [
            'listUrl' => $listClass::getUrl(),
            'sectionLabel' => $label.' '.__('Budget'),
            'boxTitle' => __('Set :label budget', ['label' => $label]),
        ];
    }

    public function saveBudget(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $this->validate([
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.dateFrom' => ['required', 'string'],
        ], [], [
            'form.amount' => __('amount'),
            'form.dateFrom' => __('date from'),
        ]);

        $dateFrom = $this->parseFormDate($validated['form']['dateFrom']);
        if ($dateFrom === null) {
            $this->addError('form.dateFrom', __('Enter a valid date (dd-mm-yyyy).'));

            return;
        }

        $category = static::budgetCategory();
        $listClass = static::listPageClass();
        $effectiveTodayOrPast = $dateFrom->lte(Carbon::today()->startOfDay());
        $label = $listClass::categoryLabelFor($category);

        $hadActivePrevious = HrmsFyBudget::query()
            ->where('category', $category)
            ->when(
                Schema::hasColumn('hrms_fy_budgets', 'isActive'),
                fn ($q) => $q->where('isActive', true),
            )
            ->exists();

        HrmsFyBudgetService::activateBudget(
            $category,
            $validated['form']['amount'],
            $dateFrom,
            0,
        );

        if ($effectiveTodayOrPast) {
            $message = $hadActivePrevious
                ? __(':label budget is active from :date. The previous budget for this type was deactivated.', [
                    'label' => $label,
                    'date' => $dateFrom->format('d-m-Y'),
                ])
                : __(':label budget saved successfully. It is active from :date.', [
                    'label' => $label,
                    'date' => $dateFrom->format('d-m-Y'),
                ]);
        } else {
            $message = $hadActivePrevious
                ? __(':label budget saved. It will become active on :date; the previous budget stays active until then.', [
                    'label' => $label,
                    'date' => $dateFrom->format('d-m-Y'),
                ])
                : __(':label budget saved successfully. It will become active on :date.', [
                    'label' => $label,
                    'date' => $dateFrom->format('d-m-Y'),
                ]);
        }

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', $message);

        $this->redirect($listClass::getUrl());
    }

    public function resetCreateForm(): void
    {
        $this->form = [
            'amount' => '',
            'dateFrom' => '',
        ];
        $this->resetValidation();
    }

    protected function parseFormDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
                return Carbon::createFromFormat('d-m-Y', $value)->startOfDay();
            }

            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
