<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Services\Hrms\HrmsOpsPortalAccessService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsOpsPortalGrant;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Throwable;

/**
 * Settings → Portal Access Manager list (Organizational Structure / Quotas pattern).
 */
class HrmsUserManager extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    public const PERMISSION = 'HRMS_USER_MANAGER';

    public const TAB_ADMIN = 'HRMS_ADMIN';

    public const TAB_DIRECTOR = 'HRMS_DIRECTOR';

    public const TAB_AD_I = 'HRMS_AD_I';

    public const TAB_AD_II = 'HRMS_AD_II';

    public const TAB_HISTORY = 'history';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Portal Access Manager';

    protected static string $routePath = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER;

    protected static ?string $slug = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER;

    protected string $view = 'filament.pages.user-manager';

    /** Role / History tab synced to ?tab= */
    #[Url(as: 'tab', history: true, except: self::TAB_ADMIN)]
    public string $activeTab = self::TAB_ADMIN;

    public string $listSearch = '';

    /** History filters (reports-style). */
    public string $roleFilter = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public int $filtersUiKey = 0;

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public int $tableRecordsPerPage = 10;

    public string $alertType = '';

    public string $alertMessage = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return HrmsAdPortalAccess::isAdmin($user)
            && Hrms::can($user, self::PERMISSION, 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        if (! $this->isValidTab($this->activeTab)) {
            $this->activeTab = self::TAB_ADMIN;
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
        if (! $this->isValidTab($tab)) {
            return;
        }

        $this->activeTab = $tab;
        $this->page = 1;
        $this->listSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->clearHistoryFilters(bumpUiKey: true);
    }

    public function getViewData(): array
    {
        $canGrant = Hrms::can(Auth::user(), self::PERMISSION, 'create');
        $isHistory = $this->isHistoryTab();

        return [
            'dashboardUrl' => Dashboard::getUrl(),
            'breadcrumbLabel' => __('Portal Access Manager'),
            'boxTitle' => $isHistory ? __('History') : $this->roleLabel($this->activeTab),
            'createLabel' => __('Grant Access'),
            'createUrl' => $canGrant
                ? HrmsUserManagerGrant::getUrl()
                : null,
            'canRevoke' => ! $isHistory && Hrms::can(Auth::user(), self::PERMISSION, 'delete'),
            'isHistoryTab' => $isHistory,
            'historyRoleOptions' => $this->historyRoleFilterOptions(),
            'historyStatusOptions' => $this->historyStatusFilterOptions(),
            'showHistoryReset' => $this->hasActiveHistoryFilters(),
            'filtersUiKey' => $this->filtersUiKey,
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        try {
            $service = app(HrmsOpsPortalAccessService::class);
            $query = $this->isHistoryTab()
                ? $service->historyQuery([
                    'roleCode' => $this->roleFilter,
                    'status' => $this->statusFilter,
                    'search' => $this->listSearch,
                    'dateFrom' => $this->dateFrom,
                    'dateTo' => $this->dateTo,
                ])
                : $service->activeGrantsQuery($this->activeTab, $this->listSearch);
        } catch (Throwable) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        $sortColumn = $this->sortColumn;
        $sortDirection = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($sortColumn === 'name') {
            $query->orderBy('login.Name', $sortDirection);
        } elseif ($sortColumn === 'username') {
            $query->orderBy('login.username', $sortDirection);
        } elseif ($sortColumn === 'email') {
            $query->orderBy('login.email', $sortDirection);
        } elseif ($sortColumn === 'role' && $this->isHistoryTab()) {
            $query->orderBy('hrms_portal_access.roleId', $sortDirection);
        } elseif ($sortColumn === 'status' && $this->isHistoryTab()) {
            $query->orderBy('hrms_portal_access.isActive', $sortDirection);
        } elseif ($sortColumn === 'grantedAt') {
            $query->orderBy('hrms_portal_access.grantedAt', $sortDirection);
        } elseif ($sortColumn === 'revokedAt' && $this->isHistoryTab()) {
            $query->orderBy('hrms_portal_access.revokedAt', $sortDirection);
        } else {
            $query->orderByDesc('hrms_portal_access.grantedAt');
        }

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function revokeAccess(int $grantId): void
    {
        if ($this->isHistoryTab()) {
            return;
        }

        if (! Hrms::can(Auth::user(), self::PERMISSION, 'delete')) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to revoke portal access.');

            return;
        }

        try {
            app(HrmsOpsPortalAccessService::class)->revoke($grantId, (int) Auth::id());
            $this->alertType = 'success';
            $this->alertMessage = __('Portal access revoked. The user will land on Employee Self-Service.');
        } catch (Throwable $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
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

    public function updatedRoleFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedDateFrom(): void
    {
        $this->page = 1;
    }

    public function updatedDateTo(): void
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
        $this->page = 1;
        $this->clearHistoryFilters(bumpUiKey: true);
        $this->dispatchFiltersReset();
    }

    public function hasActiveListFilters(): bool
    {
        if ($this->isHistoryTab()) {
            return $this->hasActiveHistoryFilters();
        }

        return $this->listSearch !== '' || filled($this->sortColumn);
    }

    public function hasActiveHistoryFilters(): bool
    {
        return $this->listSearch !== ''
            || $this->roleFilter !== ''
            || $this->statusFilter !== ''
            || filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->sortColumn);
    }

    public function isHistoryTab(): bool
    {
        return $this->activeTab === self::TAB_HISTORY;
    }

    public function roleLabel(string $roleCode): string
    {
        return match ($roleCode) {
            self::TAB_ADMIN => __('HRMS Administrator'),
            self::TAB_DIRECTOR => __('Directors & Senior Officials'),
            self::TAB_AD_I => __('AD-I'),
            self::TAB_AD_II => __('AD-II'),
            self::TAB_HISTORY => __('History'),
            default => $roleCode,
        };
    }

    public function shortRoleLabel(string $roleCode): string
    {
        return match ($roleCode) {
            self::TAB_ADMIN => __('Administrator'),
            self::TAB_DIRECTOR => __('Director'),
            self::TAB_AD_I => __('AD-I'),
            self::TAB_AD_II => __('AD-II'),
            default => $roleCode,
        };
    }

    public function roleLabelForId(int $roleId): string
    {
        $code = HrmsOpsPortalGrant::roleCodeForId($roleId) ?? '';

        return $code !== '' ? $this->shortRoleLabel($code) : '#'.$roleId;
    }

    public function statusLabel(object $row): string
    {
        return ((int) ($row->isActive ?? 0) === 1)
            ? __('Granted')
            : __('Revoked');
    }

    public function displayName(object $row): string
    {
        $name = trim((string) ($row->loginName ?? ''));
        if ($name !== '') {
            return $name;
        }

        $username = trim((string) ($row->loginUsername ?? ''));

        return $username !== '' ? $username : '#'.(int) ($row->loginId ?? 0);
    }

    /**
     * @return list<string>
     */
    private function validTabs(): array
    {
        return [...HrmsOpsPortalGrant::opsRoleCodes(), self::TAB_HISTORY];
    }

    private function isValidTab(string $tab): bool
    {
        return in_array($tab, $this->validTabs(), true);
    }

    private function clearHistoryFilters(bool $bumpUiKey = false): void
    {
        $this->roleFilter = '';
        $this->statusFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        if ($bumpUiKey) {
            $this->filtersUiKey++;
        }
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function historyRoleFilterOptions(): array
    {
        $options = [];
        foreach (HrmsOpsPortalGrant::opsRoleCodes() as $code) {
            $options[] = [
                'id' => $code,
                'name' => $this->shortRoleLabel($code),
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function historyStatusFilterOptions(): array
    {
        return [
            ['id' => 'granted', 'name' => __('Granted')],
            ['id' => 'revoked', 'name' => __('Revoked')],
        ];
    }
}
