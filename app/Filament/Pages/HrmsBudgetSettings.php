<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsFyBudget;
use App\Support\Hrms;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsFyBudgetService;
use App\Support\HrmsRouting;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HrmsBudgetSettings extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Budget Settings';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected string $view = 'filament.pages.budget-settings';

    /** @var array{category: string, amount: string, dateFrom: string} */
    public array $form = [
        'category' => HrmsFyBudgetService::CATEGORY_MEDICAL,
        'amount' => '',
        'dateFrom' => '',
    ];

    public string $categoryFilter = 'all';

    public string $statusFilter = 'all';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public int $tableRecordsPerPage = 10;

    public string $alertType = '';

    public string $alertMessage = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_BUDGET_SETTINGS;
    }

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

    public function mount(): void
    {
        HrmsFyBudgetService::syncAllActiveBudgets();
        $this->resetCreateForm();
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $canUpdate = Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update');

        return [
            'breadcrumbLabel' => __('Budget Settings'),
            'boxTitle' => __('FY Budget Settings'),
            'listTitle' => __('Budget records'),
            'dashboardUrl' => Dashboard::getUrl(),
            'canUpdate' => $canUpdate,
            'categoryOptions' => [
                ['id' => HrmsFyBudgetService::CATEGORY_MEDICAL, 'name' => __('Medical Reimbursement')],
                ['id' => HrmsFyBudgetService::CATEGORY_HOUSE, 'name' => __('House Requisition')],
            ],
            'categoryFilterOptions' => [
                ['id' => 'all', 'name' => __('All types')],
                ['id' => HrmsFyBudgetService::CATEGORY_MEDICAL, 'name' => __('Medical Reimbursement')],
                ['id' => HrmsFyBudgetService::CATEGORY_HOUSE, 'name' => __('House Requisition')],
            ],
            'statusFilterOptions' => [
                ['id' => 'all', 'name' => __('All status')],
                ['id' => 'active', 'name' => __('Active')],
                ['id' => 'inactive', 'name' => __('Inactive')],
            ],
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        HrmsFyBudgetService::syncAllActiveBudgets();

        if (! Schema::hasTable('hrms_fy_budgets')) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        $query = HrmsFyBudget::query();

        if (in_array($this->categoryFilter, [
            HrmsFyBudgetService::CATEGORY_MEDICAL,
            HrmsFyBudgetService::CATEGORY_HOUSE,
        ], true)) {
            $query->where('category', $this->categoryFilter);
        }

        if (Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
            if ($this->statusFilter === 'active') {
                $query->where('isActive', true);
            } elseif ($this->statusFilter === 'inactive') {
                $query->where('isActive', false);
            }
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $sortable = ['category', 'budgetAllocatedForTheFy', 'effectiveFrom', 'fyKey', 'isActive', 'createdAt'];

        if ($this->sortColumn && in_array($this->sortColumn, $sortable, true)) {
            if ($this->sortColumn === 'effectiveFrom' && ! Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $query->orderByDesc('id');
            } elseif ($this->sortColumn === 'isActive' && ! Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
                $query->orderByDesc('id');
            } else {
                $query->orderBy($this->sortColumn, $dir);
            }
        } else {
            if (Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
                $query->orderByDesc('isActive');
            }
            if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $query->orderByDesc('effectiveFrom');
            }
            $query->orderByDesc('id');
        }

        return $query->paginate(
            max(1, (int) $this->tableRecordsPerPage),
            ['*'],
            'page',
            max(1, $this->page),
        );
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        return $this->sortColumn === $column ? $this->sortDirection : null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function updatedCategoryFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->categoryFilter = 'all';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function hasActiveListFilters(): bool
    {
        return ($this->categoryFilter !== '' && $this->categoryFilter !== 'all')
            || ($this->statusFilter !== '' && $this->statusFilter !== 'all')
            || filled($this->sortColumn);
    }

    public function categoryLabel(string $category): string
    {
        return $category === HrmsFyBudgetService::CATEGORY_HOUSE
            ? __('House Requisition')
            : __('Medical Reimbursement');
    }

    public function formatBudgetAmount(mixed $allocated, mixed $reappropriation = 0): string
    {
        return HrmsBudgetCalculator::formatAmount(
            HrmsBudgetCalculator::toFloat($allocated) + HrmsBudgetCalculator::toFloat($reappropriation)
        );
    }

    public function saveBudget(): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to update budget settings.');

            return;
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

        HrmsFyBudgetService::activateBudget(
            $category,
            $validated['form']['amount'],
            $dateFrom,
            0,
        );

        $this->resetCreateForm();
        $this->page = 1;

        if ($effectiveTodayOrPast) {
            $this->alertType = 'success';
            $this->alertMessage = __(':label budget is active from :date. The previous budget for this type was deactivated.', [
                'label' => $this->categoryLabel($category),
                'date' => $dateFrom->format('d-m-Y'),
            ]);
        } else {
            $this->alertType = 'success';
            $this->alertMessage = __(':label budget saved. It will become active on :date; the previous budget stays active until then.', [
                'label' => $this->categoryLabel($category),
                'date' => $dateFrom->format('d-m-Y'),
            ]);
        }

        Notification::make()
            ->success()
            ->title(__('Budget saved'))
            ->body($this->alertMessage)
            ->send();
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function resetCreateForm(): void
    {
        $this->form = [
            'category' => HrmsFyBudgetService::CATEGORY_MEDICAL,
            'amount' => '',
            'dateFrom' => Carbon::today()->format('d-m-Y'),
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
