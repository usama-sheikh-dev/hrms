<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\Hrms;
use App\Support\HrmsOrganogram;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;

/**
 * Settings → Office Structure: Regional Office + Sub Office CRUD (tier tables).
 */
class HrmsOrganizationalStructure extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    public const TAB_REGIONAL = 'regional';

    public const TAB_SUB = 'sub';

    public const PERMISSION = 'HRMS_ORGANIZATIONAL_STRUCTURE';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Office Structure';

    protected static string $routePath = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE;

    protected static ?string $slug = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE;

    protected string $view = 'filament.pages.organizational-structure';

    /** @see registration_sys VisitDetails — tab synced to ?tab= */
    #[Url(as: 'tab', history: true, except: self::TAB_REGIONAL)]
    public string $activeTab = self::TAB_REGIONAL;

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
        return HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::can($user, self::PERMISSION, 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        if (! in_array($this->activeTab, [self::TAB_REGIONAL, self::TAB_SUB], true)) {
            $this->activeTab = self::TAB_REGIONAL;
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
        if (! in_array($tab, [self::TAB_REGIONAL, self::TAB_SUB], true)) {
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

    public function closeAlert(): void
    {
        $this->alertType = '';
        $this->alertMessage = '';
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $canCreate = Hrms::can(Auth::user(), self::PERMISSION, 'create');
        $isRegional = $this->activeTab === self::TAB_REGIONAL;

        return [
            'dashboardUrl' => Dashboard::getUrl(),
            'breadcrumbLabel' => __('Office Structure'),
            'boxTitle' => $isRegional ? __('Regional Offices') : __('Sub Offices'),
            'createLabel' => $isRegional ? __('Create Regional Office') : __('Create Sub Office'),
            'createUrl' => $canCreate
                ? ($isRegional
                    ? HrmsOrganizationalStructureRegionalCreate::getUrl()
                    : HrmsOrganizationalStructureSubCreate::getUrl())
                : null,
            'canUpdate' => Hrms::can(Auth::user(), self::PERMISSION, 'update'),
            'canDelete' => Hrms::can(Auth::user(), self::PERMISSION, 'delete'),
            'showActionsColumn' => Hrms::can(Auth::user(), self::PERMISSION, 'update')
                || Hrms::can(Auth::user(), self::PERMISSION, 'delete'),
            'statusFilterOptions' => [
                ['id' => 'all', 'name' => __('All status')],
                ['id' => 'active', 'name' => __('Active')],
                ['id' => 'inactive', 'name' => __('Inactive')],
            ],
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        if ($this->activeTab === self::TAB_SUB) {
            return $this->subOfficeRecords();
        }

        return $this->regionalOfficeRecords();
    }

    private function regionalOfficeRecords(): LengthAwarePaginator
    {
        if (! Schema::hasTable('hrms_org_regional_offices')) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        $query = HrmsOrgRegionalOffice::query();

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where('name', 'LIKE', $search);
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'status', 'sortOrder'], true)) {
            $query->orderBy($this->sortColumn, $dir)->orderByDesc('id');
        } else {
            $query->orderBy('sortOrder')->orderBy('name');
        }

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    private function subOfficeRecords(): LengthAwarePaginator
    {
        if (! Schema::hasTable('hrms_org_sub_offices')) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        $query = HrmsOrgSubOffice::query()->with('regionalOffice');

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'LIKE', $search)
                    ->orWhereHas('regionalOffice', fn ($rq) => $rq->where('name', 'LIKE', $search));
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'status', 'sortOrder'], true)) {
            $query->orderBy($this->sortColumn, $dir)->orderByDesc('id');
        } else {
            $query->orderBy('sortOrder')->orderBy('name');
        }

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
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

    public function updatedListSearch(): void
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
        $this->listSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->statusFilter = 'all';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function editUrl(int $id): string
    {
        if ($this->activeTab === self::TAB_SUB) {
            return HrmsOrganizationalStructureSubEdit::getUrl(['record' => $id]);
        }

        return HrmsOrganizationalStructureRegionalEdit::getUrl(['record' => $id]);
    }

    public function deactivateRecord(int $id): void
    {
        $this->setRecordStatus($id, 'inactive');
    }

    public function activateRecord(int $id): void
    {
        $this->setRecordStatus($id, 'active');
    }

    private function setRecordStatus(int $id, string $status): void
    {
        if (! in_array($status, ['active', 'inactive'], true)) {
            return;
        }

        if (! Hrms::can(Auth::user(), self::PERMISSION, 'update')) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to update.');

            return;
        }

        if ($this->activeTab === self::TAB_SUB) {
            $office = HrmsOrgSubOffice::query()->find($id);
            $label = __('Sub Office');
        } else {
            $office = HrmsOrgRegionalOffice::query()->find($id);
            $label = __('Regional Office');
        }

        if (! $office) {
            $this->alertType = 'error';
            $this->alertMessage = __(':label not found.', ['label' => $label]);

            return;
        }

        if ((string) $office->status === $status) {
            return;
        }

        $office->status = $status;
        $office->save();
        $this->rebuildMirror();

        $this->alertType = 'success';
        $this->alertMessage = $status === 'active'
            ? __(':name was marked as active.', ['name' => $office->name])
            : __(':name was marked as inactive.', ['name' => $office->name]);
    }

    private function rebuildMirror(): void
    {
        // Organization / Settings RO·SO UI is tier-native; full org_units rebuild is unused.
    }

    public function hasActiveListFilters(): bool
    {
        return $this->listSearch !== ''
            || ($this->statusFilter !== 'all')
            || filled($this->sortColumn);
    }
}
