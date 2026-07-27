<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Pages;

use App\Enums\RegistrationRoleCode;
use App\Filament\Resources\Dashboard\Concerns\HasDashboardMasterFilter;
use App\Support\Hrms;
use App\Support\HrmsRegistrationDashboardDemo;
use Filament\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

class Dashboard extends Page
{
    use HasDashboardMasterFilter;

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    /**
     * Default: registration_sys admin dashboard replica (v2).
     * Legacy HRMS dashboard: /admin/dashboard?v1
     */
    protected string $view = 'filament.resources.dashboard.dashboard-switcher';

    /** @var array<string, mixed> */
    public array $dashboardData = [];

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    protected static string $routePath = 'dashboard';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::mayLoginToPanel($user);
    }

    public function mount(Request $request): void
    {
        $this->dashboardData = HrmsRegistrationDashboardDemo::nvqfDashboardData();

        if (empty($this->fromDate)) {
            $this->fromDate = now()->subMonths(11)->startOfMonth()->format('Y-m-d');
        }
        if (empty($this->toDate)) {
            $this->toDate = now()->endOfMonth()->format('Y-m-d');
        }

        $this->hydrateMasterFilterDraft();
    }

    /**
     * Registration master filter is not used on the HRMS replica (demo data).
     */
    public function canShowMasterFilter(): bool
    {
        return false;
    }

    public function getUserRole(): string
    {
        // Force admin layout of the registration dashboard replica.
        return RegistrationRoleCode::INST_REG_ADMIN->value;
    }

    public function isApproved(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getKeyMetrics(): array
    {
        return HrmsRegistrationDashboardDemo::keyMetrics();
    }

    /**
     * @return array<string, mixed>
     */
    public function getRegistrationGeoData(): array
    {
        return HrmsRegistrationDashboardDemo::registrationGeoData();
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function getLiveDashboardActivities(int $limit = 25)
    {
        return HrmsRegistrationDashboardDemo::liveActivities($limit);
    }

    /**
     * @return array<string, mixed>
     */
    public function getVisitStats(): array
    {
        return ['active_visits' => 4, 'completed_visits' => 18];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAssessorVisitStats(): array
    {
        return ['active_visits' => 3, 'completed_visits' => 14];
    }

    public function getConvenorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return 4.2;
    }

    public function getAssessorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return 3.6;
    }
}
