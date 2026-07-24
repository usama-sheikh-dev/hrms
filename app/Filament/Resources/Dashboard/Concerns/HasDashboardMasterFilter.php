<?php

namespace App\Filament\Resources\Dashboard\Concerns;

use App\Enums\RegistrationRoleCode;
use Carbon\Carbon;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;

trait HasDashboardMasterFilter
{
    #[Url]
    public ?string $masterFilterActiveMode = null;

    #[Url]
    public ?string $masterFilterQuickRange = null;

    #[Url]
    public ?string $masterFilterMonthYear = null;

    #[Url]
    public ?string $masterFilterCustomFrom = null;

    #[Url]
    public ?string $masterFilterCustomTo = null;

    public ?string $draftMasterFilterMode = null;

    public ?string $draftMasterFilterQuickRange = null;

    public ?string $draftMasterFilterMonthYear = null;

    public ?string $draftMasterFilterCustomFrom = null;

    public ?string $draftMasterFilterCustomTo = null;

    public function canShowMasterFilter(): bool
    {
        if (! request()->routeIs('filament.admin.pages.dashboard') || request()->has('v2')) {
            return false;
        }

        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasAnyRole([
            RegistrationRoleCode::INST_REG_ADMIN->value,
            RegistrationRoleCode::INST_REG_SUPER_ADMIN->value,
        ]);
    }

    protected function hydrateMasterFilterDraft(): void
    {
        $this->draftMasterFilterMode = $this->masterFilterActiveMode;
        $this->draftMasterFilterQuickRange = $this->masterFilterQuickRange;
        $this->draftMasterFilterMonthYear = $this->masterFilterMonthYear;
        $this->draftMasterFilterCustomFrom = $this->masterFilterCustomFrom;
        $this->draftMasterFilterCustomTo = $this->masterFilterCustomTo;
    }

    /**
     * @return array{quickRange: ?string, monthYear: ?string, customFrom: ?string, customTo: ?string}
     */
    protected function getMasterFilterDraftPayload(): array
    {
        return [
            'quickRange' => $this->masterFilterQuickRange ?? '',
            'monthYear' => $this->masterFilterMonthYear ?? '',
            'customFrom' => $this->masterFilterCustomFrom ?? '',
            'customTo' => $this->masterFilterCustomTo ?? '',
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function isMasterFilterDateScoped(): bool
    {
        return filled($this->masterFilterActiveMode);
    }

    /**
     * Whether dashboard queries should apply {@see $fromDate}/{@see $toDate}.
     * Registration admin master filter uses dates only after Apply; "All values" = no date slice.
     */
    protected function shouldApplyDashboardDateFilter(): bool
    {
        if ($this->canShowMasterFilter()) {
            return $this->isMasterFilterDateScoped();
        }

        return filled($this->fromDate) && filled($this->toDate);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}|null
     */
    protected function masterFilterDateBounds(): ?array
    {
        if (! $this->shouldApplyDashboardDateFilter()) {
            return null;
        }

        if (empty($this->fromDate) || empty($this->toDate)) {
            return null;
        }

        return [
            Carbon::parse($this->fromDate)->startOfDay(),
            Carbon::parse($this->toDate)->endOfDay(),
        ];
    }

    protected function applyDashboardDateRange(\Illuminate\Database\Eloquent\Builder $query, string $column = 'createdAt'): \Illuminate\Database\Eloquent\Builder
    {
        $bounds = $this->masterFilterDateBounds();
        if (! $bounds) {
            return $query;
        }

        return $query->whereBetween($column, $bounds);
    }

    protected function applyDashboardDateRangeToDbQuery(\Illuminate\Database\Query\Builder $query, string $column = 'createdAt'): \Illuminate\Database\Query\Builder
    {
        $bounds = $this->masterFilterDateBounds();
        if (! $bounds) {
            return $query;
        }

        return $query->whereBetween($column, $bounds);
    }

    /**
     * Narrow an institute query to those with an OTP-verified application created in the active date window.
     * No-op when the master filter is inactive — preserves the base query unchanged.
     */
    protected function applyDashboardInstituteApplicationDateScope(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        if (! $this->isMasterFilterDateScoped()) {
            return $query;
        }

        $bounds = $this->masterFilterDateBounds();
        if (! $bounds) {
            return $query;
        }

        $instituteTable = $query->getModel()->getTable();

        return $query->whereExists(function ($sub) use ($bounds, $instituteTable) {
            $sub->selectRaw('1')
                ->from('reg_institute_applications as ia')
                ->whereColumn('ia.instituteId', $instituteTable.'.instituteId')
                ->whereBetween('ia.createdAt', $bounds);
            \App\Models\Institute::applyOtpVerifiedApplicationConstraint($sub);
        });
    }

    public function getMasterFilterQuickRangeOptions(): array
    {
        return [
            ['id' => 'today', 'name' => 'Today'],
            ['id' => 'last_7_days', 'name' => 'Last 7 Days'],
            ['id' => 'last_30_days', 'name' => 'Last 30 Days'],
            ['id' => 'this_month', 'name' => 'This Month'],
            ['id' => 'last_month', 'name' => 'Last Month'],
            ['id' => 'this_quarter', 'name' => 'This Quarter'],
            ['id' => 'last_quarter', 'name' => 'Last Quarter'],
            ['id' => 'this_year', 'name' => 'This Year'],
            ['id' => 'last_year', 'name' => 'Last Year'],
        ];
    }

    public function isMasterFilterAtDefault(): bool
    {
        if ($this->canShowMasterFilter()) {
            return empty($this->masterFilterActiveMode);
        }

        return ($this->masterFilterActiveMode === null || $this->masterFilterActiveMode === '')
            && $this->isDashboardDateFilterAtDefault();
    }

    public function getMasterFilterSummary(): string
    {
        if ($this->masterFilterActiveMode === null || $this->masterFilterActiveMode === '') {
            return 'All values';
        }

        $from = $this->fromDate ? Carbon::parse($this->fromDate)->format('d M Y') : '—';
        $to = $this->toDate ? Carbon::parse($this->toDate)->format('d M Y') : '—';

        return 'Range: ' . $from . ' – ' . $to;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function resolveMasterFilterDateRange(): array
    {
        $mode = $this->masterFilterActiveMode;

        if ($mode === 'quick' && $this->masterFilterQuickRange) {
            return $this->computeQuickRangeDates($this->masterFilterQuickRange);
        }

        if ($mode === 'month_year' && $this->masterFilterMonthYear) {
            $month = Carbon::parse($this->masterFilterMonthYear . '-01');

            return [
                $month->copy()->startOfMonth()->format('Y-m-d'),
                $month->copy()->endOfMonth()->format('Y-m-d'),
            ];
        }

        if ($mode === 'custom' && $this->masterFilterCustomFrom && $this->masterFilterCustomTo) {
            $from = $this->masterFilterCustomFrom;
            $to = $this->masterFilterCustomTo;

            if (strtotime($from) > strtotime($to)) {
                [$from, $to] = [$to, $from];
            }

            return [$from, $to];
        }

        return [
            $this->getDefaultDashboardFromDate(),
            $this->getDefaultDashboardToDate(),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function computeQuickRangeDates(string $range): array
    {
        $now = now();

        return match ($range) {
            'today' => [
                $now->copy()->startOfDay()->format('Y-m-d'),
                $now->copy()->endOfDay()->format('Y-m-d'),
            ],
            'last_7_days' => [
                $now->copy()->subDays(6)->startOfDay()->format('Y-m-d'),
                $now->copy()->endOfDay()->format('Y-m-d'),
            ],
            'last_30_days' => [
                $now->copy()->subDays(29)->startOfDay()->format('Y-m-d'),
                $now->copy()->endOfDay()->format('Y-m-d'),
            ],
            'this_month' => [
                $now->copy()->startOfMonth()->format('Y-m-d'),
                $now->copy()->endOfMonth()->format('Y-m-d'),
            ],
            'last_month' => [
                $now->copy()->subMonth()->startOfMonth()->format('Y-m-d'),
                $now->copy()->subMonth()->endOfMonth()->format('Y-m-d'),
            ],
            'this_quarter' => [
                $now->copy()->startOfQuarter()->format('Y-m-d'),
                $now->copy()->endOfQuarter()->format('Y-m-d'),
            ],
            'last_quarter' => [
                $now->copy()->subQuarter()->startOfQuarter()->format('Y-m-d'),
                $now->copy()->subQuarter()->endOfQuarter()->format('Y-m-d'),
            ],
            'this_year' => [
                $now->copy()->startOfYear()->format('Y-m-d'),
                $now->copy()->endOfYear()->format('Y-m-d'),
            ],
            'last_year' => [
                $now->copy()->subYear()->startOfYear()->format('Y-m-d'),
                $now->copy()->subYear()->endOfYear()->format('Y-m-d'),
            ],
            default => [
                $this->getDefaultDashboardFromDate(),
                $this->getDefaultDashboardToDate(),
            ],
        };
    }

    protected function getDefaultDashboardFromDate(): string
    {
        return now()->subMonths(11)->startOfMonth()->format('Y-m-d');
    }

    protected function getDefaultDashboardToDate(): string
    {
        return now()->endOfMonth()->format('Y-m-d');
    }

    protected function resolveMasterFilterModeFromDraft(
        ?string $quickRange,
        ?string $monthYear,
        ?string $customFrom,
        ?string $customTo,
    ): ?string {
        if (filled($quickRange)) {
            return 'quick';
        }

        if (filled($monthYear)) {
            return 'month_year';
        }

        if (filled($customFrom) || filled($customTo)) {
            return 'custom';
        }

        return null;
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

        $this->draftMasterFilterMode = $mode;
        $this->draftMasterFilterQuickRange = $this->masterFilterQuickRange;
        $this->draftMasterFilterMonthYear = $this->masterFilterMonthYear;
        $this->draftMasterFilterCustomFrom = $this->masterFilterCustomFrom;
        $this->draftMasterFilterCustomTo = $this->masterFilterCustomTo;

        if ($mode === null) {
            $this->fromDate = null;
            $this->toDate = null;
        } else {
            [$from, $to] = $this->resolveMasterFilterDateRange();
            $this->fromDate = $from;
            $this->toDate = $to;
        }

        return $this->buildMasterFilterDashboardPayload();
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

        return $this->buildMasterFilterDashboardPayload();
    }

    /**
     * Filtered dashboard metrics for in-place JS updates (no full Livewire re-render).
     */
    public function buildMasterFilterDashboardPayload(): array
    {
        $keyMetrics = $this->getKeyMetrics();
        $adminKpis = $keyMetrics['registrationAdminKeyMetrics'] ?? [];
        $instituteKpis = $keyMetrics['instituteKeyMetrics'] ?? [];
        $coreMetrics = $keyMetrics['coreMetrics'] ?? [];
        $appData = $keyMetrics['registrationAdminApplicationData'] ?? [];

        $kpiValues = [
            'carousel-card-qabs' => (int) ($keyMetrics['qabs'] ?? 0),
            'carousel-card-institutes' => (int) ($keyMetrics['institutes'] ?? 0),
            'carousel-card-enrollment' => (int) ($keyMetrics['enrollment'] ?? 0),
            'carousel-card-assessors' => (int) ($keyMetrics['assessors'] ?? 0),
            'carousel-card-convenors' => (int) ($keyMetrics['convenors'] ?? 0),
            'carousel-card-qualifications' => (int) ($keyMetrics['qualifications'] ?? 0),
            'carousel-card-competencies' => (int) ($keyMetrics['competencies'] ?? 0),
            'carousel-card-government' => (int) ($keyMetrics['instituteTypeGovernment'] ?? 0),
            'carousel-card-private' => (int) ($keyMetrics['instituteTypePrivate'] ?? 0),
            'carousel-card-applications' => (int) ($adminKpis['applications'] ?? 0),
            'carousel-card-visit-pending' => (int) ($adminKpis['visit_pending'] ?? 0),
            'carousel-card-visit-visited' => (int) ($adminKpis['visit_visited'] ?? 0),
            'carousel-card-visit-recommended' => (int) ($adminKpis['visit_recommended'] ?? 0),
            'carousel-card-visit-not-recommended' => (int) ($adminKpis['visit_not_recommended'] ?? 0),
        ];

        if (! empty($instituteKpis)) {
            foreach (['qualifications', 'competencies', 'enrollment', 'institutes'] as $instituteMetricKey) {
                if (isset($instituteKpis[$instituteMetricKey])) {
                    $kpiValues['carousel-card-'.$instituteMetricKey] = (int) $instituteKpis[$instituteMetricKey];
                }
            }
        }

        $widgetInstGovt = (int) ($appData['govt_institutes'] ?? 0);
        $widgetInstPrivate = (int) ($appData['private_institutes'] ?? 0);
        $widgetInstTotal = (int) ($appData['total_institutes'] ?? 0);
        $widgetCertReg = (int) ($appData['registration_certificates'] ?? 0);
        $widgetCertAff = (int) ($appData['affiliation_certificates'] ?? 0);
        $widgetCertPending = (int) (($appData['registration_pending'] ?? 0) + ($appData['affiliation_pending'] ?? 0));
        $widgetCertTotal = $widgetCertReg + $widgetCertAff + $widgetCertPending;
        $widgetFeePaid = (int) ($appData['fee_paid'] ?? 0);
        $widgetFeePending = (int) ($appData['fee_pending'] ?? 0);
        $widgetFeeTotal = (int) ($appData['total_fees'] ?? 0);
        $visitStatus = $keyMetrics['visitStatus'] ?? [];
        $appTypeItems = $this->buildApplicationTypeDistributionPayload();
        $appTypeTotal = array_sum(array_column($appTypeItems, 'count'));
        $waitingQueueRows = $this->isQabManagerUser()
            ? ($keyMetrics['applicationsWaitingForVerification'] ?? collect())
            : ($keyMetrics['usersWaitingForApproval'] ?? collect());
        if ($waitingQueueRows instanceof \Illuminate\Support\Collection) {
            $waitingQueueRows = $waitingQueueRows->values()->all();
        }
        $districtWiseApplications = array_values(array_slice($keyMetrics['districtWiseApplications'] ?? [], 0, 7));
        $districtDetailsParams = array_filter([
            'type' => 'district-wise',
            'from_date' => $this->isMasterFilterDateScoped() ? $this->fromDate : null,
            'to_date' => $this->isMasterFilterDateScoped() ? $this->toDate : null,
        ], fn ($value) => filled($value));

        return [
            'summary' => $this->getMasterFilterSummary(),
            'isDefault' => $this->isMasterFilterAtDefault(),
            'draft' => $this->getMasterFilterDraftPayload(),
            'kpiValues' => $kpiValues,
            'mom' => $keyMetrics['carouselMomTrendPct'] ?? [],
            'coreMetrics' => $coreMetrics,
            'applicationsTotal' => (int) ($adminKpis['applications'] ?? 0),
            'revenueChange' => (float) ($keyMetrics['revenueChange'] ?? 0),
            'feesCollectedBalance' => 'RS. '.number_format((float) ($coreMetrics['total_revenue'] ?? 0)),
            'appTypeDistribution' => [
                'total' => $appTypeTotal,
                'items' => $appTypeItems,
            ],
            'visitStatusSummary' => [
                'total' => (int) array_sum($visitStatus),
                'recommended' => (int) ($visitStatus['Recommended'] ?? 0),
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
                'visitStatus' => $visitStatus,
                'gradeDistribution' => $keyMetrics['gradeDistribution'] ?? [],
                'nvqfLevelWise' => $keyMetrics['nvqfLevelWise'] ?? [],
                'feeCollectionTrends' => $keyMetrics['feeCollectionTrends'] ?? [],
            ],
            'usersWaitingQueue' => [
                'isQabManager' => $this->isQabManagerUser(),
                'rows' => $waitingQueueRows,
            ],
            'districtWiseApplications' => $districtWiseApplications,
            'districtDetailsUrl' => route('filament.admin.pages.dashboard-details', $districtDetailsParams),
        ];
    }
}
