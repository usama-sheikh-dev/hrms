<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Pages;

use App\Enums\RegistrationRoleCode;
use App\Filament\Resources\Dashboard\Concerns\HasDashboardMasterFilter;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDashboardMetrics;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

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

    /**
     * Live HRMS KPI bag only — keep this small for Livewire dehydrate under 128M.
     * Registration replica shells are empty arrays (no dummy JSON); charts use live KPIs.
     *
     * @var array<string, mixed>
     */
    public array $keyMetrics = [];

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
        $this->keyMetrics = [];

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
     * NVQF filter shell — unused in HRMS (live metrics only). Kept empty for Blade/JS contracts.
     *
     * @return array<string, mixed>
     */
    public function getDashboardShellData(): array
    {
        return [];
    }

    /**
     * Geo map shell — unused in HRMS (no registration geo DB). Kept empty for Blade/JS contracts.
     *
     * @return array<string, mixed>
     */
    public function getRegistrationGeoShellData(): array
    {
        return [];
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

        $this->applyLiveHrmsKpiMetrics();

        return $this->keyMetrics;
    }

    /**
     * Rebuild live KPIs after filter apply/reset.
     */
    public function refreshLiveHrmsKpiMetrics(): void
    {
        $this->keyMetrics = [];
        $this->applyLiveHrmsKpiMetrics();
    }

    /**
     * Sanctioned-strength table dataset (request-scoped via service static cache —
     * same build as overview totals in applyLiveHrmsKpiMetrics).
     *
     * @return array<string, mixed>
     */
    public function getSanctionedStrengthDataset(): array
    {
        return HrmsDashboardMetrics::sanctionedStrengthDataCheck();
    }

    /**
     * Role-based dashboard section flags (employees, leave, budget column mode, …).
     *
     * @return array<string, mixed>
     */
    public function getDashboardSections(): array
    {
        if (isset($this->keyMetrics['dashboardSections']) && is_array($this->keyMetrics['dashboardSections'])) {
            return $this->keyMetrics['dashboardSections'];
        }

        return HrmsAdPortalAccess::dashboardSections();
    }

    /**
     * Date bounds for dashboard Blade (ESS + admin) after Apply.
     *
     * @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon}|null
     */
    public function getAppliedMasterFilterBounds(): ?array
    {
        return $this->masterFilterDateBounds();
    }

    protected function afterMasterFilterApplied(): void
    {
        if (Hrms::isEssOnlyUser(Auth::user())) {
            return;
        }

        $this->refreshLiveHrmsKpiMetrics();
    }

    /**
     * Refresh live KPIs after master-filter reset (trait hook).
     */
    protected function afterMasterFilterReset(): void
    {
        if (Hrms::isEssOnlyUser(Auth::user())) {
            return;
        }

        $this->refreshLiveHrmsKpiMetrics();
    }

    /**
     * Notify in-place dashboard JS (HRMS filter module listens for this event).
     *
     * @param  array<string, mixed>  $payload
     */
    protected function afterMasterFilterPayloadBuilt(array $payload): void
    {
        $this->dispatch('hrms-dashboard-filter-updated', payload: $payload);
    }

    /**
     * HRMS payload for in-place KPI updates (suitable filterable cards only).
     *
     * @return array<string, mixed>
     */
    public function buildMasterFilterDashboardPayload(): array
    {
        if (Hrms::isEssOnlyUser(Auth::user())) {
            return $this->buildEssMasterFilterPayload();
        }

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
        $visitStatus = $keyMetrics['visitStatus'] ?? [];

        // Institutes widget slots reused by Employees card: govt → Admin Pool, private → Posted.
        $widgetInstGovt = (int) ($employeesOverview['adminPool'] ?? $employeesOverview['active'] ?? 0);
        $widgetInstPrivate = (int) ($employeesOverview['posted'] ?? $employeesOverview['inactive'] ?? 0);
        $widgetInstTotal = (int) ($employeesOverview['total'] ?? ($widgetInstGovt + $widgetInstPrivate));
        $widgetCertReg = (int) ($genderOverview['male'] ?? 0);
        $widgetCertAff = (int) ($genderOverview['female'] ?? 0);
        $widgetCertPending = (int) ($genderOverview['others'] ?? 0);
        $widgetCertTotal = (int) ($genderOverview['total'] ?? ($widgetCertReg + $widgetCertAff + $widgetCertPending));
        $widgetFeePaid = (int) ($sanctionedOverview['filled'] ?? 0);
        $widgetFeePending = (int) ($sanctionedOverview['vacant'] ?? 0);
        $widgetFeeTotal = (int) ($sanctionedOverview['total'] ?? ($widgetFeePaid + $widgetFeePending));

        return [
            'summary' => $this->getMasterFilterSummary(),
            'isDefault' => $this->isMasterFilterAtDefault(),
            'draft' => $this->getMasterFilterDraftPayload(),
            'newEmployeesLabel' => $filtered
                ? 'New Employees In Selected Range'
                : 'New Employees In Last 30 Days',
            'kpiValues' => [
                'carousel-card-applications' => (int) ($adminKpis['applications'] ?? 0),
                // Slot reused: Pending Leave (admin) / Vacant Seats (AD) — was Jobs / Admin Pool.
                'carousel-card-visit-pending' => (int) ($adminKpis['visit_pending'] ?? 0),
                'carousel-card-on-deputation' => (int) ($adminKpis['on_deputation'] ?? 0),
                // Slot reused: On Leave Today (admin) / Pending Leave (AD) — was Open Vacancy Slots.
                'carousel-card-open-positions' => (int) ($adminKpis['open_positions'] ?? 0),
            ],
            'jobsSubline' => '',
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
     * Employee self-service dashboard charts for the master date filter.
     *
     * @return array<string, mixed>
     */
    private function buildEssMasterFilterPayload(): array
    {
        $employee = \App\Support\HrmsEss::employeeForUser(Auth::user());
        $bounds = $this->masterFilterDateBounds();
        $from = $bounds[0] ?? null;
        $to = $bounds[1] ?? null;
        $ess = $employee
            ? \App\Support\HrmsEss::dashboardFilterPayload((int) $employee->id, $from, $to)
            : [
                'mix' => ['labels' => [], 'series' => [], 'colors' => [], 'total' => 0],
                'trend' => ['labels' => [], 'series' => [], 'binary' => true],
                'leave' => ['labels' => [], 'fullNames' => [], 'remaining' => [], 'used' => [], 'totals' => ['remaining' => 0, 'used' => 0]],
                'recentLeave' => [],
                'mixEmpty' => __('No attendance records in the selected period.'),
                'trendEmpty' => __('No attendance trend data for the selected period.'),
                'filtered' => $from !== null && $to !== null,
            ];

        return [
            'summary' => $this->getMasterFilterSummary(),
            'isDefault' => $this->isMasterFilterAtDefault(),
            'draft' => $this->getMasterFilterDraftPayload(),
            'ess' => $ess,
        ];
    }

    /**
     * Replace demo KPIs with live HRMS counts, scoped to the portal role.
     * Date range from master filter applies only to suitable cards.
     * Loads the full dashboard payload in one pass (no deferred / chunked Livewire load).
     */
    private function applyLiveHrmsKpiMetrics(): void
    {
        if (Hrms::isEssOnlyUser(Auth::user())) {
            $this->keyMetrics['dashboardSections'] = HrmsAdPortalAccess::dashboardSections();

            return;
        }

        $sections = HrmsAdPortalAccess::dashboardSections();
        $this->keyMetrics['dashboardSections'] = $sections;

        // Same admin layout flags previously supplied by demo JSON (getUserRole() forces INST_REG_ADMIN).
        $this->keyMetrics['regDashboardUserRole'] = RegistrationRoleCode::INST_REG_ADMIN->value;
        $this->keyMetrics['regDashboardIsAdmin'] = true;
        $this->keyMetrics['isInstituteUser'] = false;
        $this->keyMetrics['coreMetrics'] = [
            'total_revenue' => 0,
            'total_applications' => 0,
            'completed_applications' => 0,
            'new_registrations' => 0,
            'renewals' => 0,
            'qab_verification_pending' => 0,
            'qab_verification_verified' => 0,
        ];
        $this->keyMetrics['revenueChange'] = 0;
        $this->keyMetrics['totalAppChange'] = 0;
        $this->keyMetrics['completedChange'] = 0;
        $this->keyMetrics['carouselMomTrendPct'] = [];
        $this->keyMetrics['registrationAdminKeyMetrics'] = [];
        $this->keyMetrics['qabFeeSubmittedMetrics'] = ['pending' => 0, 'paid' => 0];
        $this->keyMetrics['qabInstituteStatusMetrics'] = ['recommended' => 0, 'not_recommended' => 0];

        $bounds = $this->masterFilterDateBounds();
        $from = $bounds[0] ?? null;
        $to = $bounds[1] ?? null;
        $asOf = $to?->copy()->startOfDay() ?? Carbon::today();

        $load = function () use ($from, $to, $asOf, $sections): void {
            $employeeIds = null;
            $overview = HrmsDashboardMetrics::overviewSummary($asOf, $employeeIds, $from, $to);
            $extras = HrmsDashboardMetrics::carouselExtraKpis($employeeIds, $asOf, $from, $to);
            $carouselMode = (string) ($sections['carouselMode'] ?? 'admin');
            $budgetMode = (string) ($sections['budgetColumnMode'] ?? 'house_medical');

            if (! isset($this->keyMetrics['registrationAdminKeyMetrics']) || ! is_array($this->keyMetrics['registrationAdminKeyMetrics'])) {
                $this->keyMetrics['registrationAdminKeyMetrics'] = [];
            }

            $this->keyMetrics['registrationAdminKeyMetrics']['applications'] = (int) ($overview['newEmployees30'] ?? 0);

            // Overview + Blade table share one request-scoped sanctioned-strength dataset.
            $this->keyMetrics['hrmsSanctionedStrengthOverview'] = HrmsDashboardMetrics::sanctionedStrengthOverviewTotals();
            $this->keyMetrics['hrmsSanctionedStrengthByType'] = HrmsDashboardMetrics::sanctionedStrengthByEmploymentType();
            $this->keyMetrics['hrmsEmployeesByOfficeOverview'] = HrmsDashboardMetrics::employeesByOfficeOverview(
                $employeeIds,
                $from,
                $to,
            );
            $sanctionedVacant = (int) ($this->keyMetrics['hrmsSanctionedStrengthOverview']['vacant'] ?? 0);

            if ($carouselMode === 'ad') {
                // AD: Vacant Seats (not Admin Pool — that lives on Employees card), Pending Leave, On Leave Today.
                $this->keyMetrics['registrationAdminKeyMetrics']['visit_pending'] = $sanctionedVacant;
                $this->keyMetrics['registrationAdminKeyMetrics']['on_deputation'] = (int) ($extras['onLeaveToday'] ?? 0);
                $this->keyMetrics['registrationAdminKeyMetrics']['open_positions'] = (int) ($extras['pendingLeave'] ?? 0);
            } else {
                // Admin: Pending Leave Approvals, On Leave Today, On Deputation (Admin Pool stays on Employees card only).
                $this->keyMetrics['registrationAdminKeyMetrics']['visit_pending'] = (int) ($extras['pendingLeave'] ?? 0);
                $this->keyMetrics['registrationAdminKeyMetrics']['on_deputation'] = (int) ($extras['onDeputation'] ?? 0);
                $this->keyMetrics['registrationAdminKeyMetrics']['open_positions'] = (int) ($extras['onLeaveToday'] ?? 0);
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
                'adminPool' => (int) ($overview['employeesAdminPool'] ?? 0),
                'posted' => (int) ($overview['employeesPosted'] ?? 0),
                // Legacy keys retained for any stale payloads / caches during deploy.
                'active' => (int) ($overview['employeesAdminPool'] ?? 0),
                'inactive' => (int) ($overview['employeesPosted'] ?? 0),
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
            // Organogram "Employees By Office" bar chart removed from the dashboard shell;
            // office headcount now lives in the Certificate Overview–style donut pair.
            $this->keyMetrics['feeCollectionTrends'] = [
                'organizationChart' => true,
                'labels' => [],
                'series' => [
                    'head' => [],
                    'head_office' => [],
                    'regional_office' => [],
                    'sub_office' => [],
                ],
            ];
            $this->keyMetrics['qabPerformanceOverview'] = HrmsDashboardMetrics::leaveTrendsCalendarYear($asOf, $employeeIds, $from, $to);
            $this->keyMetrics['hrmsCarouselPack'] = [
                'mode' => $carouselMode,
                'tile2Label' => $carouselMode === 'ad' ? 'Vacant Seats' : 'Pending Leave Approvals',
                'tile3Label' => $carouselMode === 'ad' ? 'On Leave Today' : 'On Deputation',
                'tile4Label' => $carouselMode === 'ad' ? 'Pending Leave Approvals' : 'On Leave Today',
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
        };

        if (HrmsAdPortalAccess::dashboardUsesPortalEmployeeScope()) {
            HrmsDashboardMetrics::usingPortalEmployeeScope($load);
        } else {
            $load();
        }

        $this->pruneDashboardKeyMetricsForMemory();
    }

    /**
     * Drop leftover non-HRMS bags if present. Keeps Livewire dehydrate under a 128M memory_limit.
     */
    private function pruneDashboardKeyMetricsForMemory(): void
    {
        foreach ([
            'recentApplications',
            'usersWaitingForApproval',
            'applicationsWaitingForVerification',
            'districtWiseApplications',
            'registrationAdminApplicationData',
            'institutesAssessorsConvenorsByProvince',
            'instituteDistrictWiseFromDb',
            'prevPeriodStart',
            'prevPeriodEnd',
            'prevNewRegistrations',
            'prevRenewals',
            'prevTotalApplications',
            'prevTotalRevenue',
            'prevCompletedApps',
            'qabs',
            'institutes',
            'enrollment',
            'assessors',
            'convenors',
            'qualifications',
            'competencies',
            'instituteTypePrivate',
            'instituteTypeGovernment',
            'gradeDistribution',
            'nvqfLevelWise',
            'topTradesByInstituteCount',
            'appTypeDistribution',
            'regionalDistribution',
            'carouselMomTrendPct',
        ] as $heavyKey) {
            unset($this->keyMetrics[$heavyKey]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getRegistrationGeoData(): array
    {
        return $this->getRegistrationGeoShellData();
    }

    /**
     * @return Collection<int, object>
     */
    public function getLiveDashboardActivities(int $limit = 25): Collection
    {
        return collect();
    }

    /**
     * @return array{active_visits: int, completed_visits: int}
     */
    public function getVisitStats(): array
    {
        return ['active_visits' => 0, 'completed_visits' => 0];
    }

    /**
     * @return array{active_visits: int, completed_visits: int}
     */
    public function getAssessorVisitStats(): array
    {
        return ['active_visits' => 0, 'completed_visits' => 0];
    }

    public function getConvenorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return 0.0;
    }

    public function getAssessorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return 0.0;
    }
}
