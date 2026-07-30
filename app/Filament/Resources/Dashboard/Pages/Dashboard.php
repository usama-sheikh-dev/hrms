<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Pages;

use App\Enums\RegistrationRoleCode;
use App\Filament\Resources\Dashboard\Concerns\HasDashboardMasterFilter;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDashboardMetrics;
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

    /** @var array<string, mixed> */
    public array $keyMetrics = [];

    /** @var array<string, mixed> */
    public array $registrationGeoData = [];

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
        $this->keyMetrics = HrmsRegistrationDashboardDemo::keyMetrics();
        $this->registrationGeoData = HrmsRegistrationDashboardDemo::registrationGeoData();
        $this->applyLiveHrmsKpiMetrics();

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
        if ($this->keyMetrics !== []) {
            return $this->keyMetrics;
        }

        $this->keyMetrics = HrmsRegistrationDashboardDemo::keyMetrics();
        $this->applyLiveHrmsKpiMetrics();

        return $this->keyMetrics;
    }

    /**
     * Replace demo KPIs with live HRMS counts, scoped to the portal role.
     * Same card layout for all portals; AD roles swap content packs in shared slots.
     */
    private function applyLiveHrmsKpiMetrics(): void
    {
        $sections = HrmsAdPortalAccess::dashboardSections();
        $employeeIds = HrmsAdPortalAccess::scopedEmployeeIdsForDashboard();
        $this->keyMetrics['dashboardSections'] = $sections;

        $overview = HrmsDashboardMetrics::overviewSummary(null, $employeeIds);
        $extras = HrmsDashboardMetrics::carouselExtraKpis($employeeIds);
        $carouselMode = (string) ($sections['carouselMode'] ?? 'admin');
        $budgetMode = (string) ($sections['budgetColumnMode'] ?? 'house_medical');

        if (! isset($this->keyMetrics['registrationAdminKeyMetrics']) || ! is_array($this->keyMetrics['registrationAdminKeyMetrics'])) {
            $this->keyMetrics['registrationAdminKeyMetrics'] = [];
        }

        $this->keyMetrics['registrationAdminKeyMetrics']['applications'] = (int) ($overview['newEmployees30'] ?? 0);
        $this->keyMetrics['registrationAdminKeyMetrics']['visit_pending'] = (int) ($overview['jobsTotal'] ?? 0);

        if ($carouselMode === 'ad') {
            $this->keyMetrics['registrationAdminKeyMetrics']['on_deputation'] = (int) ($extras['onLeaveToday'] ?? 0);
            $this->keyMetrics['registrationAdminKeyMetrics']['open_positions'] = (int) ($extras['pendingLeave'] ?? 0);
        } else {
            $this->keyMetrics['registrationAdminKeyMetrics']['on_deputation'] = (int) ($extras['onDeputation'] ?? 0);
            $this->keyMetrics['registrationAdminKeyMetrics']['open_positions'] = (int) ($extras['openPositions'] ?? 0);
        }

        unset(
            $this->keyMetrics['registrationAdminKeyMetrics']['present_today'],
            $this->keyMetrics['registrationAdminKeyMetrics']['missing_documents'],
            $this->keyMetrics['registrationAdminKeyMetrics']['on_leave_today'],
            $this->keyMetrics['registrationAdminKeyMetrics']['pending_leave'],
            $this->keyMetrics['registrationAdminKeyMetrics']['visit_visited'],
            $this->keyMetrics['registrationAdminKeyMetrics']['visit_recommended'],
            $this->keyMetrics['registrationAdminKeyMetrics']['visit_not_recommended'],
        );

        $this->keyMetrics['hrmsJobsOverview'] = [
            'total' => (int) ($overview['jobsTotal'] ?? 0),
            'published' => (int) ($overview['jobsPublished'] ?? 0),
            'draft' => (int) ($overview['jobsDraft'] ?? 0),
        ];
        $this->keyMetrics['hrmsEmployeesOverview'] = [
            'total' => (int) ($overview['employeesTotal'] ?? 0),
            'active' => (int) ($overview['employeesActive'] ?? 0),
            'inactive' => (int) ($overview['employeesInactive'] ?? 0),
        ];

        $strength = HrmsDashboardMetrics::sanctionedStrengthDataCheck();
        $grand = collect($strength['rows'] ?? [])->first(
            static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'grand_total'
        );
        $filled = (int) (is_array($grand) ? ($grand['filled'] ?? 0) : 0);
        $vacant = (int) (is_array($grand) ? ($grand['vacant'] ?? 0) : 0);
        $sanctioned = (int) (is_array($grand) ? ($grand['sanctioned'] ?? ($filled + $vacant)) : ($filled + $vacant));

        $this->keyMetrics['hrmsSanctionedStrengthOverview'] = [
            'total' => $sanctioned,
            'filled' => $filled,
            'vacant' => $vacant,
        ];
        $this->keyMetrics['hrmsGenderOverview'] = HrmsDashboardMetrics::employeesByGender($employeeIds);
        $this->keyMetrics['visitStatus'] = HrmsDashboardMetrics::employeesByEmployeeTypeMap($employeeIds);

        if ($budgetMode === 'house_medical') {
            $this->keyMetrics['hrmsHouseMedicalTotals'] = HrmsDashboardMetrics::houseMedicalTotals();
            $this->keyMetrics['hrmsHouseMedicalBalanceTrends'] = HrmsDashboardMetrics::houseMedicalBalanceTrends();
            $this->keyMetrics['hrmsBudgetColumnPack'] = [
                'mode' => 'house_medical',
            ];
        } else {
            $subs = HrmsDashboardMetrics::adSubstituteBudgetColumn($employeeIds);
            $this->keyMetrics['hrmsHouseMedicalTotals'] = [
                'houseTotal' => (float) ($subs['deputationEndingSoonTotal'] ?? 0),
                'houseBudget' => 0.0,
                'houseBalance' => (float) ($subs['deputationEndingSoonTotal'] ?? 0),
                'houseCount' => (int) ($subs['deputationEndingSoonTotal'] ?? 0),
                'medicalTotal' => (float) ($subs['missingDocumentsTotal'] ?? 0),
                'medicalBudget' => 0.0,
                'medicalBalance' => (float) ($subs['missingDocumentsTotal'] ?? 0),
                'medicalCount' => (int) ($subs['missingDocumentsTotal'] ?? 0),
            ];
            $this->keyMetrics['hrmsHouseMedicalBalanceTrends'] = [
                'medical' => $subs['missingDocumentsTrend'] ?? ['labels' => [], 'series' => ['balance' => []]],
                'house' => $subs['deputationEndingSoonTrend'] ?? ['labels' => [], 'series' => ['balance' => []]],
            ];
            $this->keyMetrics['hrmsBudgetColumnPack'] = [
                'mode' => 'ad_substitutes',
                'upperLabel' => 'Missing Documents',
                'upperTotalLabel' => 'Incomplete',
                'lowerLabel' => 'Deputation Ending Soon',
                'lowerTotalLabel' => 'Within 90 Days',
                'hideUnitBadges' => true,
            ];
        }

        $this->keyMetrics['registrationTrends'] = HrmsDashboardMetrics::attendanceTrendsCalendarYear(null, $employeeIds);
        $this->keyMetrics['feeCollectionTrends'] = HrmsDashboardMetrics::organizationByOfficeAndRole();
        $this->keyMetrics['qabPerformanceOverview'] = HrmsDashboardMetrics::leaveTrendsCalendarYear(null, $employeeIds);
        $this->keyMetrics['hrmsCarouselPack'] = [
            'mode' => $carouselMode,
            'tile3Label' => $carouselMode === 'ad' ? 'On Leave Today' : 'On Deputation',
            'tile4Label' => $carouselMode === 'ad' ? 'Pending Leave Approvals' : 'Open Vacancy Slots',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRegistrationGeoData(): array
    {
        if ($this->registrationGeoData !== []) {
            return $this->registrationGeoData;
        }

        $this->registrationGeoData = HrmsRegistrationDashboardDemo::registrationGeoData();

        return $this->registrationGeoData;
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
        return HrmsRegistrationDashboardDemo::visitStats();
    }

    /**
     * @return array<string, mixed>
     */
    public function getAssessorVisitStats(): array
    {
        return HrmsRegistrationDashboardDemo::assessorVisitStats();
    }

    public function getConvenorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return HrmsRegistrationDashboardDemo::convenorVisitCarouselMonthOverMonthTrendPct();
    }

    public function getAssessorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return HrmsRegistrationDashboardDemo::assessorVisitCarouselMonthOverMonthTrendPct();
    }
}
