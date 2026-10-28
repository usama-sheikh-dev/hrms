<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEss;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsNavttcRoleLevels;
use Carbon\Carbon;
use Livewire\Attributes\Url;

trait ManagesEssAttendanceTabs
{
    public const ESS_ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ESS_ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    /** Synced to ?tab= for deep links (registration_sys applications pattern). */
    #[Url(as: 'tab', history: true, except: HrmsAttendanceTabs::DAILY)]
    public string $attendanceViewTab = HrmsAttendanceTabs::DAILY;

    /** Daily tab legacy single day (kept for deep links; UI uses Date From/To like admin). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m) — unused in UI now; range is Date From/To. */
    public string $calendarMonth = '';

    /** Bumped on tab change / reset so filter Alpine dropdowns remount. */
    public int $filtersUiKey = 0;

    /**
     * After the first paint, filter dropdowns are wire:ignore'd — skip rebuilding
     * option arrays on every filter click (same as admin Attendance).
     */
    public bool $filterOptionsReady = false;

    /** '' = all designations. */
    public string $designationFilter = '';

    /** '' = all wings. */
    public string $wingFilter = '';

    /** @var array<int, array{id: string, name: string}>|null */
    protected ?array $attendanceDesignationOptionsCache = null;

    /** @var array<int, array{id: string, name: string}>|null */
    protected ?array $attendanceWingOptionsCache = null;

    protected function authEmployeeId(): int
    {
        return (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
    }

    /**
     * @return list<string>
     */
    protected function essAttendanceTabIds(): array
    {
        return [self::ESS_ATTENDANCE_TAB_DAILY, self::ESS_ATTENDANCE_TAB_MONTHLY];
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, $this->essAttendanceTabIds(), true)) {
            return;
        }

        if ($this->attendanceViewTab === $tab) {
            return;
        }

        $this->attendanceViewTab = $tab;
        $this->filterOptionsReady = false;
        $this->filtersUiKey++;
        $this->attendanceDesignationOptionsCache = null;
        $this->attendanceWingOptionsCache = null;
        $this->resetEssAttendanceTabFilters();
    }

    public function resetFilters(): void
    {
        $this->filterOptionsReady = false;
        $this->filtersUiKey++;
        $this->attendanceDesignationOptionsCache = null;
        $this->attendanceWingOptionsCache = null;
        $this->resetEssAttendanceTabFilters();
    }

    protected function resetEssAttendanceTabFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->designationFilter = '';
        $this->wingFilter = '';
        $this->reportDay = '';
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->page = 1;

        $this->applyEssAttendanceTabDefaults();
    }

    protected function applyEssAttendanceTabDefaults(): void
    {
        // Match admin /admin/attendances: Date From / To start empty — no invented day/month.
        $this->reportDay = '';
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    protected function hasEssAttendanceFiltersActive(): bool
    {
        return filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->reportDay)
            || filled($this->statusFilter)
            || filled($this->designationFilter)
            || filled($this->wingFilter)
            || filled($this->tableSearch);
    }

    /**
     * @return array{from: string, to: string, effectiveFrom: string, effectiveTo: string, workingDays: int}|null
     */
    public function resolvedMonthlyReportPeriod(): ?array
    {
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);

        if ($from === null && $to === null) {
            return null;
        }

        $service = app(HrmsAttendanceReportService::class);
        $today = now()->format('Y-m-d');

        if ($from !== null && $to === null) {
            $to = $today;
        }
        if ($to !== null && $from === null) {
            $from = $to;
        }

        if ($from > $today) {
            $from = $today;
        }
        if ($to > $today) {
            $to = $today;
        }
        if ($from > $to) {
            $from = $to;
        }

        $bounds = $this->effectivePeriodBounds($from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'effectiveFrom' => $bounds['from'],
            'effectiveTo' => $bounds['to'],
            'workingDays' => $service->countWeekdaysInRange($bounds['from'], $bounds['to']),
        ];
    }

    public function monthlyReportPeriodLabel(): string
    {
        $period = $this->resolvedMonthlyReportPeriod();
        if ($period === null) {
            return __('All dates');
        }

        try {
            $from = Carbon::parse($period['effectiveFrom'])->format('M j, Y');
            $to = Carbon::parse($period['effectiveTo'])->format('M j, Y');

            return $from === $to ? $from : "{$from} — {$to}";
        } catch (\Throwable) {
            return $period['effectiveFrom'].' — '.$period['effectiveTo'];
        }
    }

    /**
     * @return array{workingDays: int, presentDays: int, absentDays: int}|null
     */
    public function getEssMonthlySummary(): ?array
    {
        $period = $this->resolvedMonthlyReportPeriod();
        if ($period === null) {
            return null;
        }

        return HrmsEss::employeeMonthlyAttendanceSummary(
            $this->authEmployeeId(),
            $period['effectiveFrom'],
            $period['effectiveTo'],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEssDailyRows(): array
    {
        return $this->essAttendanceRowsForCurrentFilters();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEssMonthlyLogRows(): array
    {
        return $this->essAttendanceRowsForCurrentFilters();
    }

    /**
     * Same date / status / designation / wing / search filters as admin attendance list,
     * always scoped to the signed-in employee.
     *
     * @return list<array<string, mixed>>
     */
    protected function essAttendanceRowsForCurrentFilters(): array
    {
        $today = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);

        if ($from === null && $to === null) {
            $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
            if ($day !== null) {
                if ($day > $today) {
                    $day = $today;
                }
                $from = $day;
                $to = $day;
            }
        } else {
            if ($from !== null && $from > $today) {
                $from = $today;
            }
            if ($to !== null && $to > $today) {
                $to = $today;
            }
            if ($from !== null && $to === null) {
                $to = $today;
            }
            if ($to !== null && $from === null) {
                $from = $to;
            }
            if ($from !== null && $to !== null && $from > $to) {
                $from = $to;
            }
        }

        return HrmsEss::attendanceLogRows(
            $this->authEmployeeId(),
            $from,
            $to,
            $this->statusFilter,
            $this->tableSearch,
            $this->designationFilter,
            $this->wingFilter,
        );
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function essAttendanceStatusFilterOptions(): array
    {
        return HrmsAttendanceStatuses::filterOptions(includeAll: true);
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function essDesignationFilterOptions(): array
    {
        if ($this->attendanceDesignationOptionsCache !== null) {
            return $this->attendanceDesignationOptionsCache;
        }

        $options = [['id' => '', 'name' => __('All Designations')]];

        foreach (HrmsEmployeeReportFilterCatalog::designationOptions() as $option) {
            $name = trim((string) ($option['name'] ?? ''));
            if ($name === '' || HrmsNavttcRoleLevels::excludeFromDesignationFilter($name)) {
                continue;
            }
            $options[] = [
                'id' => (string) ($option['id'] ?? ''),
                'name' => $name,
            ];
        }

        return $this->attendanceDesignationOptionsCache = $options;
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function essWingFilterOptions(): array
    {
        if ($this->attendanceWingOptionsCache !== null) {
            return $this->attendanceWingOptionsCache;
        }

        $options = [['id' => '', 'name' => __('All Wings')]];

        foreach (HrmsEmployeeReportFilterCatalog::orgWingOptions() as $option) {
            $options[] = [
                'id' => (string) ($option['id'] ?? ''),
                'name' => (string) ($option['name'] ?? ''),
            ];
        }

        return $this->attendanceWingOptionsCache = $options;
    }

    public function updatedDesignationFilter(): void
    {
        $this->page = 1;
    }

    public function updatedWingFilter(): void
    {
        $this->page = 1;
    }

    public function updatedAttendanceDateFrom(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $from > $todayYmd) {
            $this->dateFrom = now()->format('d-m-Y');
            $from = $todayYmd;
        }

        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateTo = $this->dateFrom;
        }

        $this->page = 1;
    }

    public function updatedAttendanceDateTo(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($to !== null && $to > $todayYmd) {
            $this->dateTo = now()->format('d-m-Y');
            $to = $todayYmd;
        }

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateFrom = $this->dateTo;
        }

        $this->page = 1;
    }

    /**
     * @return array{from: string, to: string}
     */
    protected function effectivePeriodBounds(string $from, string $to): array
    {
        $today = now()->format('Y-m-d');
        $effectiveTo = $to > $today ? $today : $to;
        $effectiveFrom = $from > $effectiveTo ? $effectiveTo : $from;

        return [
            'from' => $effectiveFrom,
            'to' => $effectiveTo,
        ];
    }

    protected function resolveAttendanceFilterDateYmd(string $date): ?string
    {
        if ($date === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            $parts = explode('-', $date);

            return $parts[2].'-'.$parts[1].'-'.$parts[0];
        }

        return $date;
    }
}
