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
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HrmsBudgetSettingsCreate extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Set budget';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_BUDGET_SETTINGS_CREATE;

    protected static ?string $slug = HrmsRouting::PAGE_BUDGET_SETTINGS_CREATE;

    protected string $view = 'filament.pages.budget-settings-create';

    /** @var array{category: string, amount: string, dateFrom: string} */
    public array $form = [
        'category' => '',
        'amount' => '',
        'dateFrom' => '',
    ];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_BUDGET_SETTINGS_CREATE;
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
        ];
    }

    public function saveBudget(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            abort(403, 'Unauthorized.');
        }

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
        $effectiveTodayOrPast = $dateFrom->lte(Carbon::today()->startOfDay());
        $label = $category === HrmsFyBudgetService::CATEGORY_HOUSE
            ? __('House Requisition')
            : __('Medical Reimbursement');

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

        $this->redirect(HrmsBudgetSettings::getUrl());
    }

    public function resetCreateForm(): void
    {
        $this->form = [
            'category' => '',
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
