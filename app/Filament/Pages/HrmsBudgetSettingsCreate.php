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

    /** @var array{amount: string, dateFrom: string, dateTo: string, status: string} */
    public array $form = [
        'amount' => '',
        'dateFrom' => '',
        'dateTo' => '',
        'status' => '',
    ];

    abstract public static function budgetCategory(): string;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::can($user, 'HRMS_BUDGET_SETTINGS', 'update');
    }

    public static function listUrl(): string
    {
        return HrmsBudgetSettings::listUrlForCategory(static::budgetCategory());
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
            'status' => 'Status',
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
        $label = HrmsBudgetSettings::categoryLabelFor(static::budgetCategory());

        return [
            'listUrl' => static::listUrl(),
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
            'form.status' => ['required', 'string', 'in:active,inactive'],
        ], [], [
            'form.amount' => __('amount'),
            'form.dateFrom' => __('start date'),
            'form.dateTo' => __('end date'),
            'form.status' => __('status'),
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
        $wantActive = ($validated['form']['status'] ?? '') === 'active';
        $effectiveTodayOrPast = $dateFrom->lte(Carbon::today()->startOfDay());
        $label = HrmsBudgetSettings::categoryLabelFor($category);

        $hadActivePrevious = HrmsBudget::query()
            ->where('category', $category)
            ->when(
                Schema::hasColumn('hrms_budgets', 'isActive'),
                fn ($q) => $q->where('isActive', true),
            )
            ->exists();

        $budget = HrmsBudgetService::activateBudget(
            $category,
            $validated['form']['amount'],
            $dateFrom,
            $dateTo,
        );

        // Respect explicit Status choice (date sync may activate the new row).
        if (! $wantActive && $budget instanceof HrmsBudget) {
            HrmsBudgetService::markBudgetInactive($budget);
        }

        if (! $wantActive) {
            $message = __(':label budget saved as inactive.', ['label' => $label]);
        } elseif ($effectiveTodayOrPast) {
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

        $this->redirect(static::listUrl());
    }

    public function resetCreateForm(): void
    {
        $this->form = [
            'amount' => '',
            'dateFrom' => '',
            'dateTo' => '',
            'status' => '',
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
