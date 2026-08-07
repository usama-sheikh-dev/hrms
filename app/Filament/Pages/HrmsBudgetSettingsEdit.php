<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsFyBudget;
use App\Support\Hrms;
use App\Support\HrmsFyBudgetService;
use App\Support\HrmsRouting;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class HrmsBudgetSettingsEdit extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Edit budget';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_BUDGET_SETTINGS_EDIT;

    protected static ?string $slug = HrmsRouting::PAGE_BUDGET_SETTINGS_EDIT;

    protected string $view = 'filament.pages.budget-settings-edit';

    public ?int $budgetId = null;

    /** @var array{category: string, amount: string, dateFrom: string} */
    public array $form = [
        'category' => '',
        'amount' => '',
        'dateFrom' => '',
    ];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_BUDGET_SETTINGS_EDIT;
    }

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
        $this->budgetId = (int) $budget->id;
        $this->form = [
            'category' => (string) $budget->category,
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
            'category' => 'Type',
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
        return [
            'listUrl' => HrmsBudgetSettings::getUrl(),
            'sectionLabel' => __('Budget Settings'),
            'boxTitle' => __('Edit budget'),
            'submitLabel' => __('Save changes'),
        ];
    }

    public function saveBudget(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            abort(403, 'Unauthorized.');
        }

        $budget = HrmsFyBudget::query()->findOrFail((int) $this->budgetId);

        $validated = $this->validate([
            'form.category' => [
                'required',
                Rule::in([
                    HrmsFyBudgetService::CATEGORY_MEDICAL,
                    HrmsFyBudgetService::CATEGORY_HOUSE,
                ]),
            ],
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.dateFrom' => ['required', 'string'],
        ], [], [
            'form.category' => __('budget type'),
            'form.amount' => __('amount'),
            'form.dateFrom' => __('date from'),
        ]);

        $dateFrom = $this->parseFormDate($validated['form']['dateFrom']);
        if ($dateFrom === null) {
            $this->addError('form.dateFrom', __('Enter a valid date (dd-mm-yyyy).'));

            return;
        }

        $category = $validated['form']['category'];
        $label = $category === HrmsFyBudgetService::CATEGORY_HOUSE
            ? __('House Requisition')
            : __('Medical Reimbursement');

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

        $this->redirect(HrmsBudgetSettings::getUrl());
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
