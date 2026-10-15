<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsBudget;
use App\Support\Hrms;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsBudgetService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Separate positive-only re-appropriation form linked to a Medical / House allocation.
 */
abstract class HrmsBudgetSettingsReappropriate extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.budget-settings-reappropriate';

    public ?int $budgetId = null;

    /** @var array{amount: string, dateFrom: string, remarks: string} */
    public array $form = [
        'amount' => '',
        'dateFrom' => '',
        'remarks' => '',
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
        abort_unless(Schema::hasTable('hrms_budget_reappropriations'), 404);

        $budget = HrmsBudget::query()->findOrFail((int) $record);
        abort_unless((string) $budget->category === static::budgetCategory(), 404);

        $this->budgetId = (int) $budget->id;
        $this->form = [
            'amount' => '',
            'dateFrom' => Carbon::today()->format('d-m-Y'),
            'remarks' => '',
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
        $budget = $this->budget();

        return [
            'listUrl' => $listClass::getUrl(),
            'sectionLabel' => $label.' '.__('Budget'),
            'boxTitle' => __('Re-appropriate :label Budget', ['label' => $label]),
            'budget' => $budget,
            'allocation' => $budget
                ? HrmsBudgetService::allocationSnapshot($budget)
                : [],
        ];
    }

    public function saveReappropriation(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(Schema::hasTable('hrms_budget_reappropriations'), 404);

        $budget = $this->budget();
        abort_unless($budget !== null, 404);

        $validated = $this->validate([
            'form.amount' => ['required', 'numeric', 'gt:0'],
            'form.dateFrom' => ['nullable', 'string'],
            'form.remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'form.amount.gt' => __('Re-appropriation amount must be greater than zero.'),
        ], [
            'form.amount' => __('amount'),
            'form.dateFrom' => __('date'),
            'form.remarks' => __('remarks'),
        ]);

        $dateFrom = null;
        if (filled($validated['form']['dateFrom'] ?? null)) {
            $dateFrom = $this->parseFormDate((string) $validated['form']['dateFrom']);
            if ($dateFrom === null) {
                $this->addError('form.dateFrom', __('Enter a valid date (dd-mm-yyyy).'));

                return;
            }

            if ($budget->startDate && $dateFrom->lt($budget->startDate->copy()->startOfDay())) {
                $this->addError('form.dateFrom', __('Date cannot be before the allocation start date.'));

                return;
            }

            if ($budget->endDate && $dateFrom->gt($budget->endDate->copy()->startOfDay())) {
                $this->addError('form.dateFrom', __('Date cannot be after the allocation end date.'));

                return;
            }
        }

        HrmsBudgetService::addReappropriation(
            $budget,
            $validated['form']['amount'],
            $dateFrom,
            $validated['form']['remarks'] ?? null,
            Auth::id() ? (int) Auth::id() : null,
        );

        $listClass = static::listPageClass();
        $label = $listClass::categoryLabelFor(static::budgetCategory());

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __(':label re-appropriation of :amount saved successfully.', [
            'label' => $label,
            'amount' => HrmsBudgetCalculator::formatAmount($validated['form']['amount']),
        ]));

        $this->redirect($listClass::getUrl());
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
