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

/**
 * Shared edit logic for category-scoped budget settings (Medical / House).
 */
abstract class HrmsBudgetSettingsEdit extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.budget-settings-edit';

    public ?int $budgetId = null;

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

    public function mount(int|string $record): void
    {
        $budget = HrmsFyBudget::query()->findOrFail((int) $record);
        abort_unless((string) $budget->category === static::budgetCategory(), 404);

        $this->budgetId = (int) $budget->id;
        $this->form = [
            'amount' => $budget->budgetAllocatedForTheFy !== null
                ? (string) $budget->budgetAllocatedForTheFy
                : '',
            'dateFrom' => $budget->effectiveFrom?->format('d-m-Y') ?? '',
        ];
        $this->resetValidation();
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
            'boxTitle' => __('Edit :label budget', ['label' => $label]),
            'submitLabel' => __('Save changes'),
        ];
    }

    public function saveBudget(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            abort(403, 'Unauthorized.');
        }

        $budget = HrmsFyBudget::query()->findOrFail((int) $this->budgetId);
        abort_unless((string) $budget->category === static::budgetCategory(), 404);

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
        $label = $listClass::categoryLabelFor($category);

        HrmsFyBudgetService::updateBudget(
            $budget,
            $category,
            $validated['form']['amount'],
            $dateFrom,
            (float) ($budget->reappropriation ?? 0),
        );

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __(':label budget updated successfully.', [
            'label' => $label,
        ]));

        $this->redirect($listClass::getUrl());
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
