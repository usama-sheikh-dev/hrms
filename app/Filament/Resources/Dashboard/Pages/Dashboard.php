<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Pages;

use App\Enums\RegistrationRoleCode;
use App\Filament\Resources\Dashboard\Concerns\HasDashboardMasterFilter;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDashboardMetrics;
use App\Support\HrmsRegistrationDashboardDemo;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;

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

    // Not URL-bound — URL sync remorphed the dashboard and reset filtered charts.
    public ?string $fromDate = null;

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

        // Master filter: dates apply only after user Applies a mode (All values = no date slice).
        if (! filled($this->masterFilterActiveMode)) {
            $this->fromDate = null;
            $this->toDate = null;
        } elseif (empty($this->fromDate) || empty($this->toDate)) {
            [$from, $to] = $this->resolveMasterFilterDateRange();
            $this->fromDate = $from;
            $this->toDate = $to;
        }

        $this->hydrateMasterFilterDraft();
        $this->applyLiveHrmsKpiMetrics();
    }

    /**
     * Show dashboard filters for all HRMS portal roles (Admin / Director / AD-I / AD-II).
     * Do not gate on the named dashboard route — Livewire AJAX uses livewire.update.
     */
    public function canShowMasterFilter(): bool
    {
        if (request()->has('v1')) {
            return false;
        }

        $user = Auth::user();

        return $user !== null && Hrms::mayLoginToPanel($user);
    }

    protected function isDashboardDateFilterAtDefault(): bool
    {
        return empty($this->masterFilterActiveMode)
            && empty($this->fromDate)
            && empty($this->toDate);
    }

    /**
     * @return array{quickRange: string, monthYear: string, customFrom: string, customTo: string}
     */
    public function getMasterFilterDraftPayload(): array
    {
        $customFrom = $this->masterFilterCustomFrom;
        $customTo = $this->masterFilterCustomTo;

        if (filled($customFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom)) {
            // Keep ISO for native <input type="date"> hydration.
            $customFrom = Carbon::parse($customFrom)->format('Y-m-d');
        }
        if (filled($customTo) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo)) {
            $customTo = Carbon::parse($customTo)->format('Y-m-d');
        }

        return [
            'quickRange' => $this->masterFilterQuickRange ?? '',
            'monthYear' => $this->masterFilterMonthYear ?? '',
            'customFrom' => $customFrom ?? '',
            'customTo' => $customTo ?? '',
        ];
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
     * Rebuild live KPIs after filter apply/reset (clears cached metrics first).
     */
    public function refreshLiveHrmsKpiMetrics(): void
    {
        $this->keyMetrics = HrmsRegistrationDashboardDemo::keyMetrics();
        $this->applyLiveHrmsKpiMetrics();
    }

    #[Renderless]
    public function applyMasterFilterFromDraft(
        ?string $quickRange = null,
        ?string $monthYear = null,
        ?string $customFrom = null,
        ?string $customTo = null,
    ): ?array {
        $mode = $this->resolveMasterFilterModeFromDraft($quickRange, $monthYear, $customFrom, $customTo);

        if ($mode === 'custom') {
            if (empty($customFrom) || empty($customTo)) {
                $this->dispatch('master-filter-validation-failed', errors: [
                    'customFrom' => 'Please select both From Date and To Date.',
                ]);

                return null;
            }

            if (strtotime($customFrom) > strtotime($customTo)) {
                $this->dispatch('master-filter-validation-failed', errors: [
                    'customTo' => 'To Date must be on or after From Date.',
                ]);

                return null;
            }
        }

        $this->resetErrorBag();

        $this->masterFilterActiveMode = $mode;
        $this->masterFilterQuickRange = $mode === 'quick' ? $quickRange : null;
        $this->masterFilterMonthYear = $mode === 'month_year' ? $monthYear : null;
        $this->masterFilterCustomFrom = $mode === 'custom' ? $customFrom : null;
        $this->masterFilterCustomTo = $mode === 'custom' ? $customTo : null;

        $this->hydrateMasterFilterDraft();

        if ($mode === null) {
            $this->fromDate = null;
            $this->toDate = null;
        } else {
            [$from, $to] = $this->resolveMasterFilterDateRange();
            $this->fromDate = $from;
            $this->toDate = $to;
        }

        $this->refreshLiveHrmsKpiMetrics();

        $payload = $this->buildMasterFilterDashboardPayload();
        // Browser event is more reliable than relying only on $wire.call() return value.
        $this->dispatch('hrms-dashboard-filter-updated', payload: $payload);

        return $payload;
    }

    #[Renderless]
    public function resetMasterFilter(): array
    {
        $this->masterFilterActiveMode = null;
        $this->masterFilterQuickRange = null;
        $this->masterFilterMonthYear = null;
        $this->masterFilterCustomFrom = null;
        $this->masterFilterCustomTo = null;
        $this->fromDate = null;
        $this->toDate = null;

        $this->hydrateMasterFilterDraft();
        $this->resetErrorBag();
        $this->refreshLiveHrmsKpiMetrics();

        $payload = $this->buildMasterFilterDashboardPayload();
        $this->dispatch('hrms-dashboard-filter-updated', payload: $payload);

        return $payload;
    }

    /**
     * HRMS payload for in-place KPI updates (suitable filterable cards only).
     *
     * @return array<string, mixed>
     */
    public function buildMasterFilterDashboardPayload(): array
    {
        $keyMetrics = $this->keyMetrics;
        $adminKpis = $keyMetrics['registrationAdminKeyMetrics'] ?? [];
        $budgetPack = $keyMetrics['hrmsBudgetColumnPack'] ?? [];
        $houseMedicalTotals = $keyMetrics['hrmsHouseMedicalTotals'] ?? [];
        $houseMedicalTrends = $keyMetrics['hrmsHouseMedicalBalanceTrends'] ?? [];
        $isSubstitute = (($budgetPack['mode'] ?? '') === 'ad_substitutes');

        $upperPrimary = $isSubstitute
            ? number_format((int) ($houseMedicalTotals['medicalBalance'] ?? 0))
            : number_format((float) ($houseMedicalTotals['medicalBalance'] ?? 0), 2);
        $lowerPrimary = $isSubstitute
            ? number_format((int) ($houseMedicalTotals['houseBalance'] ?? 0))
            : number_format((float) ($houseMedicalTotals['houseBalance'] ?? 0), 2);

        $medicalTrend = $houseMedicalTrends['medical'] ?? ['labels' => [], 'series' => ['balance' => []]];
        $houseTrend = $houseMedicalTrends['house'] ?? ['labels' => [], 'series' => ['balance' => []]];

        $filtered = $this->isMasterFilterDateScoped();
        $employeesOverview = $keyMetrics['hrmsEmployeesOverview'] ?? [];
        $genderOverview = $keyMetrics['hrmsGenderOverview'] ?? [];
        $sanctionedOverview = $keyMetrics['hrmsSanctionedStrengthOverview'] ?? [];
        $jobsOverview = $keyMetrics['hrmsJobsOverview'] ?? [];
        $visitStatus = $keyMetrics['visitStatus'] ?? [];

        $widgetInstGovt = (int) ($employeesOverview['active'] ?? 0);
        $widgetInstPrivate = (int) ($employeesOverview['inactive'] ?? 0);
        $widgetInstTotal = (int) ($employeesOverview['total'] ?? ($widgetInstGovt + $widgetInstPrivate));
        $widgetCertReg = (int) ($genderOverview['male'] ?? 0);
        $widgetCertAff = (int) ($genderOverview['female'] ?? 0);
        $widgetCertPending = (int) ($genderOverview['others'] ?? 0);
        $widgetCertTotal = (int) ($genderOverview['total'] ?? ($widgetCertReg + $widgetCertAff + $widgetCertPending));
        $widgetFeePaid = (int) ($sanctionedOverview['filled'] ?? 0);
        $widgetFeePending = (int) ($sanctionedOverview['vacant'] ?? 0);
        $widgetFeeTotal = (int) ($sanctionedOverview['total'] ?? ($widgetFeePaid + $widgetFeePending));
        $jobsPublished = (int) ($jobsOverview['published'] ?? 0);
        $jobsDraft = (int) ($jobsOverview['draft'] ?? 0);

        return [
            'summary' => $this->getMasterFilterSummary(),
            'isDefault' => $this->isMasterFilterAtDefault(),
            'draft' => $this->getMasterFilterDraftPayload(),
            'newEmployeesLabel' => $filtered
                ? 'New Employees In Selected Range'
                : 'New Employees In Last 30 Days',
            'kpiValues' => [
                'carousel-card-applications' => (int) ($adminKpis['applications'] ?? 0),
                'carousel-card-visit-pending' => (int) ($jobsOverview['total'] ?? 0),
                'carousel-card-on-deputation' => (int) ($adminKpis['on_deputation'] ?? 0),
                'carousel-card-open-positions' => (int) ($adminKpis['open_positions'] ?? 0),
            ],
            'jobsSubline' => 'Total Jobs · Published '.number_format($jobsPublished).' | Draft '.number_format($jobsDraft),
            'budget' => [
                'upperPrimary' => $upperPrimary,
                'lowerPrimary' => $lowerPrimary,
                'upperSecondary' => $isSubstitute
                    ? number_format((int) ($houseMedicalTotals['medicalTotal'] ?? 0))
                    : number_format((float) ($houseMedicalTotals['medicalBudget'] ?? 0), 2),
                'lowerSecondary' => $isSubstitute
                    ? number_format((int) ($houseMedicalTotals['houseTotal'] ?? 0))
                    : number_format((float) ($houseMedicalTotals['houseBudget'] ?? 0), 2),
                'medicalTrends' => [
                    'labels' => $medicalTrend['labels'] ?? [],
                    'series' => ['total' => $medicalTrend['series']['balance'] ?? []],
                ],
                'houseTrends' => [
                    'labels' => $houseTrend['labels'] ?? [],
                    'series' => ['total' => $houseTrend['series']['balance'] ?? []],
                ],
            ],
            'widgetMetrics' => [
                'institutes' => [
                    'govt' => $widgetInstGovt,
                    'private' => $widgetInstPrivate,
                    'total' => $widgetInstTotal,
                ],
                'certificates' => [
                    'registration' => $widgetCertReg,
                    'affiliation' => $widgetCertAff,
                    'pending' => $widgetCertPending,
                    'total' => $widgetCertTotal,
                ],
                'feeChallans' => [
                    'paid' => $widgetFeePaid,
                    'pending' => $widgetFeePending,
                    'total' => $widgetFeeTotal,
                ],
            ],
            'charts' => [
                'registrationTrends' => $keyMetrics['registrationTrends'] ?? [],
                'qabPerformanceOverview' => $keyMetrics['qabPerformanceOverview'] ?? [],
                'visitStatus' => $visitStatus,
                'feeCollectionTrends' => $keyMetrics['feeCollectionTrends'] ?? [],
            ],
        ];
    }

    /**
     * Replace demo KPIs with live HRMS counts, scoped to the portal role.
     * Date range from master filter applies only to suitable cards.
     */
    private function applyLiveHrmsKpiMetrics(): void
    {
        $sections = HrmsAdPortalAccess::dashboardSections();
        $employeeIds = HrmsAdPortalAccess::scopedEmployeeIdsForDashboard();
        $this->keyMetrics['dashboardSections'] = $sections;

        $bounds = $this->masterFilterDateBounds();
        $from = $bounds[0] ?? null;
        $to = $bounds[1] ?? null;
        $asOf = $to?->copy()->startOfDay() ?? Carbon::today();

        $overview = HrmsDashboardMetrics::overviewSummary($asOf, $employeeIds, $from, $to);
        $extras = HrmsDashboardMetrics::carouselExtraKpis($employeeIds, $asOf, $from, $to);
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
        $dataRows = collect($strength['rows'] ?? [])->filter(
            static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'data'
        );
        $grand = collect($strength['rows'] ?? [])->first(
            static fn ($row): bool => is_array($row) && ($row['rowType'] ?? '') === 'grand_total'
        );

        // Same formula as the sanctioned-strength table (all posts):
        // Filled = Regular + Deputation, Vacant = Sanctioned − Filled.
        $regular = (int) (is_array($grand) ? ($grand['regular'] ?? $dataRows->sum('regular')) : $dataRows->sum('regular'));
        $deputation = (int) (is_array($grand) ? ($grand['deputation'] ?? $dataRows->sum('deputation')) : $dataRows->sum('deputation'));
        $filled = (int) (is_array($grand) ? ($grand['filled'] ?? ($regular + $deputation)) : ($regular + $deputation));
        $vacant = (int) (is_array($grand) ? ($grand['vacant'] ?? $dataRows->sum('vacant')) : $dataRows->sum('vacant'));
        $sanctioned = (int) (is_array($grand) ? ($grand['sanctioned'] ?? ($filled + $vacant)) : ($filled + $vacant));

        $this->keyMetrics['hrmsSanctionedStrengthOverview'] = [
            'total' => $sanctioned,
            'regular' => $regular,
            'deputation' => $deputation,
            'filled' => $filled,
            'vacant' => $vacant,
        ];
        $this->keyMetrics['hrmsGenderOverview'] = HrmsDashboardMetrics::employeesByGender($employeeIds, $from, $to);
        $this->keyMetrics['visitStatus'] = HrmsDashboardMetrics::employeesByEmployeeTypeMap($employeeIds, $from, $to);

        if ($budgetMode === 'house_medical') {
            $this->keyMetrics['hrmsHouseMedicalTotals'] = HrmsDashboardMetrics::houseMedicalTotals($from, $to);
            $this->keyMetrics['hrmsHouseMedicalBalanceTrends'] = HrmsDashboardMetrics::houseMedicalBalanceTrends($asOf, $from, $to);
            $this->keyMetrics['hrmsBudgetColumnPack'] = [
                'mode' => 'house_medical',
            ];
        } else {
            $subs = HrmsDashboardMetrics::adSubstituteBudgetColumn($employeeIds, $asOf, $from, $to);
            $this->keyMetrics['hrmsHouseMedicalTotals'] = [
                'houseTotal' => (float) ($subs['deputationEndingSoonTotal'] ?? 0),
                'houseBudget' => 0.0,
                'houseBalance' => (float) ($subs['deputationEndingSoonTotal'] ?? 0),
                'houseCount' => (int) ($subs['deputationEndingSoonTotal'] ?? 0),
                'medicalTotal' => (float) ($subs['missingDocumentsTotal'] ?? 0),
                'medicalBudget' => 0.0,
                'medicalBalance' => (float) ($subs['missingDocumentsTotal'] ?? 0),
                'medicalCount' => (int) ($subs['missingDocumentsTotal'] ?? 0),
                'houseHasBudgetRecord' => false,
                'medicalHasBudgetRecord' => false,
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

        $this->keyMetrics['registrationTrends'] = HrmsDashboardMetrics::attendanceTrendsCalendarYear($asOf, $employeeIds, $from, $to);
        $this->keyMetrics['feeCollectionTrends'] = HrmsDashboardMetrics::organizationByOfficeAndRole();
        $this->keyMetrics['qabPerformanceOverview'] = HrmsDashboardMetrics::leaveTrendsCalendarYear($asOf, $employeeIds, $from, $to);
        $this->keyMetrics['hrmsCarouselPack'] = [
            'mode' => $carouselMode,
            'tile3Label' => $carouselMode === 'ad' ? 'On Leave Today' : 'On Deputation',
            'tile4Label' => $carouselMode === 'ad' ? 'Pending Leave Approvals' : 'Open Vacancy Slots',
            'newEmployeesLabel' => $this->isMasterFilterDateScoped()
                ? 'New Employees In Selected Range'
                : 'New Employees In Last 30 Days',
        ];

        // Same joiningDate window as overviewSummary() → New Employees KPI.
        $newHireFrom = $from?->copy()->startOfDay() ?? $asOf->copy()->subDays(30);
        $newHireTo = $to?->copy()->startOfDay() ?? $asOf->copy()->startOfDay();
        session([
            'hrms_dashboard_new_hire_from' => $newHireFrom->format('d-m-Y'),
            'hrms_dashboard_new_hire_to' => $newHireTo->format('d-m-Y'),
        ]);
        $employeesIndexUrl = \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index');
        $this->keyMetrics['hrmsNewEmployeesListUrl'] = $employeesIndexUrl
            .(str_contains($employeesIndexUrl, '?') ? '&' : '?')
            .'preset=new_hires';
        $this->keyMetrics['hrmsOnDeputationListUrl'] = $employeesIndexUrl
            .(str_contains($employeesIndexUrl, '?') ? '&' : '?')
            .'employmentType=deputation';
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
