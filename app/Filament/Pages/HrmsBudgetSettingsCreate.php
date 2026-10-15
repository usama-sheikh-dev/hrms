<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsBudget;
use App\Support\Hrms;
use App\Support\HrmsBudgetService;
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

    /** @var array{amount: string, dateFrom: string, dateTo: string} */
    public array $form = [
        'amount' => '',
        'dateFrom' => '',
        'dateTo' => '',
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
            'dateFrom' => 'Start date',
            'dateTo' => 'End date',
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
            'boxTitle' => __('Set :label Budget', ['label' => $label]),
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
            'form.dateTo' => ['required', 'string'],
        ], [], [
            'form.amount' => __('amount'),
            'form.dateFrom' => __('start date'),
            'form.dateTo' => __('end date'),
        ]);

        $dateFrom = $this->parseFormDate($validated['form']['dateFrom']);
        if ($dateFrom === null) {
            $this->addError('form.dateFrom', __('Enter a valid date (dd-mm-yyyy).'));

            return;
        }

        $dateTo = $this->parseFormDate($validated['form']['dateTo']);
        if ($dateTo === null) {
            $this->addError('form.dateTo', __('Enter a valid date (dd-mm-yyyy).'));

            return;
        }

        if ($dateTo->lt($dateFrom)) {
            $this->addError('form.dateTo', __('End date must be on or after the start date.'));

            return;
        }

        $category = static::budgetCategory();
        $listClass = static::listPageClass();
        $effectiveTodayOrPast = $dateFrom->lte(Carbon::today()->startOfDay());
        $label = $listClass::categoryLabelFor($category);

        $hadActivePrevious = HrmsBudget::query()
            ->where('category', $category)
            ->when(
                Schema::hasColumn('hrms_budgets', 'isActive'),
                fn ($q) => $q->where('isActive', true),
            )
            ->exists();

        HrmsBudgetService::activateBudget(
            $category,
            $validated['form']['amount'],
            $dateFrom,
            $dateTo,
        );

        if ($effectiveTodayOrPast) {
            $message = $hadActivePrevious
                ? __(':label budget is active from :from to :to. The previous budget for this type was deactivated.', [
                    'label' => $label,
                    'from' => $dateFrom->format('d-m-Y'),
                    'to' => $dateTo->format('d-m-Y'),
                ])
                : __(':label budget saved successfully. It is active from :from to :to.', [
                    'label' => $label,
                    'from' => $dateFrom->format('d-m-Y'),
                    'to' => $dateTo->format('d-m-Y'),
                ]);
        } else {
            $message = $hadActivePrevious
                ? __(':label budget saved. It will become active on :from; the previous budget stays active until then.', [
                    'label' => $label,
                    'from' => $dateFrom->format('d-m-Y'),
                ])
                : __(':label budget saved successfully. It will become active on :from.', [
                    'label' => $label,
                    'from' => $dateFrom->format('d-m-Y'),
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
            'dateTo' => '',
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
