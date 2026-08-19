<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Concerns;

use Carbon\Carbon;
use Livewire\Attributes\Renderless;

/**
 * Shared dashboard master-filter state + date helpers (registration_sys pattern).
 *
 * Pages override {@see buildMasterFilterDashboardPayload()} and optional hooks:
 * {@see afterMasterFilterApplied()}, {@see afterMasterFilterReset()},
 * {@see afterMasterFilterPayloadBuilt()}.
 */
trait HasDashboardMasterFilter
{
    // Keep filter state on the Livewire component only.
    // #[Url] sync was remorphing the dashboard after Apply and resetting charts/selects.
    public ?string $masterFilterActiveMode = null;

    public ?string $masterFilterQuickRange = null;

    public ?string $masterFilterMonthYear = null;

    public ?string $masterFilterCustomFrom = null;

    public ?string $masterFilterCustomTo = null;

    public ?string $draftMasterFilterMode = null;

    public ?string $draftMasterFilterQuickRange = null;

    public ?string $draftMasterFilterMonthYear = null;

    public ?string $draftMasterFilterCustomFrom = null;

    public ?string $draftMasterFilterCustomTo = null;

    public function canShowMasterFilter(): bool
    {
        // Overridden by HRMS Dashboard page for all portal roles.
        return false;
    }

    protected function isDashboardDateFilterAtDefault(): bool
    {
        return empty($this->masterFilterActiveMode)
            && empty($this->fromDate)
            && empty($this->toDate);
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
     * @return array{quickRange: string, monthYear: string, customFrom: string, customTo: string}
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

    public function isMasterFilterDateScoped(): bool
    {
        return filled($this->masterFilterActiveMode);
    }

    /**
     * Whether dashboard queries should apply {@see $fromDate}/{@see $toDate}.
     * Master filter uses dates only after Apply; "All values" = no date slice.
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
     * @return list<array{id: string, name: string}>
     */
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

        return 'Range: '.$from.' – '.$to;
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
            $month = Carbon::parse($this->masterFilterMonthYear.'-01');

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
        ?string $preferredMode = null,
    ): ?string {
        $preferredMode = is_string($preferredMode) ? trim($preferredMode) : '';

        if ($preferredMode === 'custom' && (filled($customFrom) || filled($customTo))) {
            return 'custom';
        }
        if ($preferredMode === 'month_year' && filled($monthYear)) {
            return 'month_year';
        }
        if ($preferredMode === 'quick' && filled($quickRange)) {
            return 'quick';
        }

        if (filled($customFrom) && filled($customTo)) {
            return 'custom';
        }
        if (filled($monthYear)) {
            return 'month_year';
        }
        if (filled($quickRange)) {
            return 'quick';
        }
        if (filled($customFrom) || filled($customTo)) {
            return 'custom';
        }

        return null;
    }

    /**
     * Hook after filter dates are committed (before payload build). Override on the Page.
     */
    protected function afterMasterFilterApplied(): void
    {
    }

    /**
     * Hook after filter is reset (before payload build). Override on the Page.
     */
    protected function afterMasterFilterReset(): void
    {
    }

    /**
     * Hook after the filter payload is built (e.g. Livewire browser events).
     *
     * @param  array<string, mixed>  $payload
     */
    protected function afterMasterFilterPayloadBuilt(array $payload): void
    {
    }

    #[Renderless]
    public function applyMasterFilterFromDraft(
        ?string $quickRange = null,
        ?string $monthYear = null,
        ?string $customFrom = null,
        ?string $customTo = null,
        ?string $activeMode = null,
    ): ?array {
        $mode = $this->resolveMasterFilterModeFromDraft($quickRange, $monthYear, $customFrom, $customTo, $activeMode);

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
        $this->masterFilterQuickRange = filled($quickRange) ? $quickRange : null;
        $this->masterFilterMonthYear = filled($monthYear) ? $monthYear : null;
        $this->masterFilterCustomFrom = filled($customFrom) ? $customFrom : null;
        $this->masterFilterCustomTo = filled($customTo) ? $customTo : null;

        $this->hydrateMasterFilterDraft();

        if ($mode === null) {
            $this->fromDate = null;
            $this->toDate = null;
        } else {
            [$from, $to] = $this->resolveMasterFilterDateRange();
            $this->fromDate = $from;
            $this->toDate = $to;
        }

        $this->afterMasterFilterApplied();

        $payload = $this->buildMasterFilterDashboardPayload();
        $this->afterMasterFilterPayloadBuilt($payload);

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

        $this->afterMasterFilterReset();

        $payload = $this->buildMasterFilterDashboardPayload();
        $this->afterMasterFilterPayloadBuilt($payload);

        return $payload;
    }

    /**
     * Minimal filter payload — Pages override with role-specific KPI/chart data.
     *
     * @return array<string, mixed>
     */
    public function buildMasterFilterDashboardPayload(): array
    {
        return [
            'summary' => $this->getMasterFilterSummary(),
            'isDefault' => $this->isMasterFilterAtDefault(),
            'draft' => $this->getMasterFilterDraftPayload(),
        ];
    }
}
