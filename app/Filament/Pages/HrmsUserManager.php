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

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Portal Access Manager';

    protected static string $routePath = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER;

    protected static ?string $slug = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER;

    protected string $view = 'filament.pages.user-manager';

    /** Role tab synced to ?tab= (roleCode). */
    #[Url(as: 'tab', history: true, except: self::TAB_ADMIN)]
    public string $activeTab = self::TAB_ADMIN;

    public string $listSearch = '';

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
        if (! in_array($this->activeTab, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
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
        if (! in_array($tab, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->page = 1;
        $this->listSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
    }

    public function getViewData(): array
    {
        $canGrant = Hrms::can(Auth::user(), self::PERMISSION, 'create');

        return [
            'dashboardUrl' => Dashboard::getUrl(),
            'breadcrumbLabel' => __('Portal Access Manager'),
            'boxTitle' => $this->roleLabel($this->activeTab),
            'createLabel' => __('Grant Access'),
            'createUrl' => $canGrant
                ? HrmsUserManagerGrant::getUrl().'?role='.rawurlencode($this->activeTab)
                : null,
            'canRevoke' => Hrms::can(Auth::user(), self::PERMISSION, 'delete'),
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

        try {
            $query = app(HrmsOpsPortalAccessService::class)
                ->activeGrantsQuery($this->activeTab, $this->listSearch);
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
        } elseif ($sortColumn === 'grantedAt') {
            $query->orderBy('hrms_portal_access.grantedAt', $sortDirection);
        } else {
            $query->orderByDesc('hrms_portal_access.grantedAt');
        }

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function revokeAccess(int $grantId): void
    {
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
        $this->dispatchFiltersReset();
    }

    public function hasActiveListFilters(): bool
    {
        return $this->listSearch !== '' || filled($this->sortColumn);
    }

    public function roleLabel(string $roleCode): string
    {
        return match ($roleCode) {
            self::TAB_ADMIN => __('HRMS Administrator'),
            self::TAB_DIRECTOR => __('Directors & Senior Officials'),
            self::TAB_AD_I => __('AD-I'),
            self::TAB_AD_II => __('AD-II'),
            default => $roleCode,
        };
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
}
