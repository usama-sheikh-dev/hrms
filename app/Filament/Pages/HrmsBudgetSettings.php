<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsBudget;
use App\Support\Hrms;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsBudgetService;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;

/**
 * Settings → Budget Settings: Medical / House tabs (same pattern as Organizational Structure).
 */
class HrmsBudgetSettings extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    public const TAB_MEDICAL = 'medical';

    public const TAB_HOUSE = 'house';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Budget Settings';

    protected static string $routePath = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected string $view = 'filament.pages.budget-settings';

    /** @see HrmsOrganizationalStructure — tab synced to ?tab= */
    #[Url(as: 'tab', history: true, except: self::TAB_MEDICAL)]
    public string $activeTab = self::TAB_MEDICAL;

    public string $statusFilter = 'all';

    public string $listSearch = '';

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
        if (! in_array($this->activeTab, [self::TAB_MEDICAL, self::TAB_HOUSE], true)) {
            $this->activeTab = self::TAB_MEDICAL;
        }

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }

        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('error');
            session()->forget('error');
        }
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, [self::TAB_MEDICAL, self::TAB_HOUSE], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->page = 1;
        $this->listSearch = '';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->dispatchFiltersReset();
    }

    public function budgetCategory(): string
    {
        return $this->activeTab === self::TAB_HOUSE
            ? HrmsBudgetService::CATEGORY_HOUSE
            : HrmsBudgetService::CATEGORY_MEDICAL;
    }

    public static function categoryLabelFor(?string $category = null): string
    {
        $cat = $category ?? HrmsBudgetService::CATEGORY_MEDICAL;

        return $cat === HrmsBudgetService::CATEGORY_HOUSE
            ? __('House Requisition')
            : __('Medical Reimbursement');
    }

    public static function tabForCategory(string $category): string
    {
        return $category === HrmsBudgetService::CATEGORY_HOUSE
            ? self::TAB_HOUSE
            : self::TAB_MEDICAL;
    }

    /**
     * Hub list URL with the correct Medical / House tab (org-structure pattern).
     */
    public static function listUrlForCategory(string $category): string
    {
        $tab = self::tabForCategory($category);
        $url = self::getUrl();

        if ($tab === self::TAB_MEDICAL) {
            return $url;
        }

        return $url.'?tab='.$tab;
    }

    /**
     * @return class-string<HrmsBudgetSettingsCreate>
     */
    public static function createPageClassFor(string $category): string
    {
        return $category === HrmsBudgetService::CATEGORY_HOUSE
            ? HrmsHouseBudgetSettingsCreate::class
            : HrmsMedicalBudgetSettingsCreate::class;
    }

    /**
     * @return class-string<HrmsBudgetSettingsEdit>
     */
    public static function editPageClassFor(string $category): string
    {
        return $category === HrmsBudgetService::CATEGORY_HOUSE
            ? HrmsHouseBudgetSettingsEdit::class
            : HrmsMedicalBudgetSettingsEdit::class;
    }

    /**
     * @return class-string<HrmsBudgetSettingsReappropriate>
     */
    public static function reappropriatePageClassFor(string $category): string
    {
        return $category === HrmsBudgetService::CATEGORY_HOUSE
            ? HrmsHouseBudgetSettingsReappropriate::class
            : HrmsMedicalBudgetSettingsReappropriate::class;
    }

    /**
     * @return class-string<HrmsBudgetSettingsReappropriationHistory>
     */
    public static function reappropriationHistoryPageClassFor(string $category): string
    {
        return $category === HrmsBudgetService::CATEGORY_HOUSE
            ? HrmsHouseBudgetSettingsReappropriationHistory::class
            : HrmsMedicalBudgetSettingsReappropriationHistory::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $canCreate = Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update');
        $category = $this->budgetCategory();
        $label = static::categoryLabelFor($category);
        $createClass = static::createPageClassFor($category);

        return [
            'breadcrumbLabel' => __('Budget Settings'),
            'listTitle' => __(':label Budget Records', ['label' => $label]),
            'dashboardUrl' => Dashboard::getUrl(),
            'createLabel' => __('Set Budget'),
            'createUrl' => $canCreate ? $createClass::getUrl() : null,
            'canEditBudget' => $canCreate,
            'editPageClass' => static::editPageClassFor($category),
            'reappropriatePageClass' => static::reappropriatePageClassFor($category),
            'reappropriationHistoryPageClass' => static::reappropriationHistoryPageClassFor($category),
            'statusFilterOptions' => [
                ['id' => 'all', 'name' => __('All status')],
                ['id' => 'active', 'name' => __('Active')],
                ['id' => 'inactive', 'name' => __('Inactive')],
            ],
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        if (! Schema::hasTable('hrms_budgets')) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        $query = HrmsBudget::query()->where('category', $this->budgetCategory());

        if (Schema::hasColumn('hrms_budgets', 'isActive')) {
            if ($this->statusFilter === 'active') {
                $query->where('isActive', true);
            } elseif ($this->statusFilter === 'inactive') {
                $query->where('isActive', false);
            }
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('startDate', 'LIKE', $search)
                    ->orWhere('endDate', 'LIKE', $search)
                    ->orWhere('amount', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $sortable = ['amount', 'startDate', 'endDate', 'isActive'];

        if ($this->sortColumn && in_array($this->sortColumn, $sortable, true)) {
            if ($this->sortColumn === 'startDate' && ! Schema::hasColumn('hrms_budgets', 'startDate')) {
                $query->orderByDesc('id');
            } elseif ($this->sortColumn === 'endDate' && ! Schema::hasColumn('hrms_budgets', 'endDate')) {
                $query->orderByDesc('id');
            } elseif ($this->sortColumn === 'isActive' && ! Schema::hasColumn('hrms_budgets', 'isActive')) {
                $query->orderByDesc('id');
            } else {
                $query->orderBy($this->sortColumn, $dir);
            }
        } else {
            if (Schema::hasColumn('hrms_budgets', 'isActive')) {
                $query->orderByDesc('isActive');
            }
            if (Schema::hasColumn('hrms_budgets', 'startDate')) {
                $query->orderByDesc('startDate');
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

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function hasActiveListFilters(): bool
    {
        return filled($this->listSearch)
            || ($this->statusFilter !== '' && $this->statusFilter !== 'all')
            || filled($this->sortColumn);
    }

    public function categoryLabel(string $category): string
    {
        return static::categoryLabelFor($category);
    }

    public function formatBudgetAmount(mixed $allocated, mixed $reappropriation = 0): string
    {
        return HrmsBudgetCalculator::formatAmount(
            HrmsBudgetCalculator::toFloat($allocated) + HrmsBudgetCalculator::toFloat($reappropriation)
        );
    }

    /**
     * @return array{
     *     allocated: string,
     *     reappropriation: string,
     *     expenditure: string,
     *     balance: string,
     * }
     */
    public function allocationTotals(HrmsBudget $budget): array
    {
        $snap = HrmsBudgetService::allocationSnapshot($budget);

        return [
            'allocated' => $snap['allocated'],
            'reappropriation' => $snap['reappropriation'],
            'expenditure' => $snap['expenditure'],
            'balance' => $snap['balance'],
        ];
    }

    public function canReappropriateBudget(HrmsBudget $budget): bool
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            return false;
        }

        if (! Schema::hasTable('hrms_budget_reappropriations')) {
            return false;
        }

        return (string) $budget->category === $this->budgetCategory();
    }

    public function canDisableBudget(HrmsBudget $budget): bool
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            return false;
        }

        if (! Schema::hasColumn('hrms_budgets', 'isActive')) {
            return false;
        }

        return (bool) $budget->isActive
            && (string) $budget->category === $this->budgetCategory();
    }

    public function canEnableBudget(HrmsBudget $budget): bool
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            return false;
        }

        if (! Schema::hasColumn('hrms_budgets', 'isActive')) {
            return false;
        }

        return ! (bool) $budget->isActive
            && (string) $budget->category === $this->budgetCategory();
    }

    public function disableBudget(int $budgetId): void
    {
        $budget = HrmsBudget::query()
            ->where('category', $this->budgetCategory())
            ->find($budgetId);

        if (! $budget) {
            $this->alertType = 'error';
            $this->alertMessage = __('Budget record not found.');

            return;
        }

        if (! $this->canDisableBudget($budget)) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to mark this budget as inactive.');

            return;
        }

        HrmsBudgetService::markBudgetInactive($budget);

        $label = HrmsBudgetService::periodLabel($budget);
        $this->alertType = 'success';
        $this->alertMessage = __(':label was marked inactive.', ['label' => $label]);
        $this->page = 1;
    }

    public function enableBudget(int $budgetId): void
    {
        $budget = HrmsBudget::query()
            ->where('category', $this->budgetCategory())
            ->find($budgetId);

        if (! $budget) {
            $this->alertType = 'error';
            $this->alertMessage = __('Budget record not found.');

            return;
        }

        if (! $this->canEnableBudget($budget)) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to mark this budget as active.');

            return;
        }

        HrmsBudgetService::markBudgetActive($budget);

        $label = HrmsBudgetService::periodLabel($budget);
        $this->alertType = 'success';
        $this->alertMessage = __(':label has been marked active.', ['label' => $label]);
        $this->page = 1;
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }
}
