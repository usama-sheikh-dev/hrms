<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsEss;
use App\Support\HrmsLeaveAccess;
use Carbon\Carbon;
use Livewire\Attributes\Url;

trait ManagesEssAttendanceTabs
{
    public const ESS_ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ESS_ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    /** Synced to ?tab= for deep links (registration_sys applications pattern). */
    #[Url(as: 'tab', history: true, except: HrmsAttendanceTabs::DAILY)]
    public string $attendanceViewTab = HrmsAttendanceTabs::DAILY;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m). */
    public string $calendarMonth = '';

    protected function authEmployeeId(): int
    {
        return (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
    }

    /**
     * @return list<string>
     */
    protected function essAttendanceTabIds(): array
    {
        return HrmsAttendanceTabs::reportTabIds();
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, $this->essAttendanceTabIds(), true)) {
            return;
        }

        $this->attendanceViewTab = $tab;
        $this->resetEssAttendanceTabFilters();
    }

    public function resetFilters(): void
    {
        $this->resetEssAttendanceTabFilters();
    }

    protected function resetEssAttendanceTabFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->reportDay = '';
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->page = 1;

        $this->applyEssAttendanceTabDefaults();
    }

    protected function applyEssAttendanceTabDefaults(): void
    {
        $today = now()->format('d-m-Y');

        if ($this->attendanceViewTab === self::ESS_ATTENDANCE_TAB_DAILY) {
            $this->reportDay = $today;
        } elseif ($this->attendanceViewTab === self::ESS_ATTENDANCE_TAB_MONTHLY) {
            $this->calendarMonth = now()->format('Y-m');
            $this->dateFrom = now()->startOfMonth()->format('d-m-Y');
            $this->dateTo = $today;
        }
    }

    protected function hasEssAttendanceFiltersActive(): bool
    {
        return match ($this->attendanceViewTab) {
            self::ESS_ATTENDANCE_TAB_DAILY => $this->hasEssDailyFiltersActive(),
            self::ESS_ATTENDANCE_TAB_MONTHLY => $this->hasEssMonthlyFiltersActive(),
            default => false,
        };
    }

    protected function hasEssDailyFiltersActive(): bool
    {
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay) ?? $today;

        return $day !== $today
            || filled($this->statusFilter)
            || filled($this->tableSearch);
    }

    protected function hasEssMonthlyFiltersActive(): bool
    {
        $today = now()->format('Y-m-d');
        $defaultFrom = now()->startOfMonth()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom) ?? $defaultFrom;
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo) ?? $today;

        return $this->calendarMonth !== now()->format('Y-m')
            || $from !== $defaultFrom
            || $to !== $today
            || filled($this->statusFilter)
            || filled($this->tableSearch);
    }

    /**
     * @return array{from: string, to: string, effectiveFrom: string, effectiveTo: string, workingDays: int}
     */
    public function resolvedMonthlyReportPeriod(): array
    {
        $service = app(HrmsAttendanceReportService::class);
        $today = now()->format('Y-m-d');

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);

        if ($from === null || $to === null) {
            $monthYm = preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)
                ? $this->calendarMonth
                : now()->format('Y-m');
            $month = Carbon::createFromFormat('Y-m', $monthYm);
            $from ??= $month->copy()->startOfMonth()->format('Y-m-d');
            $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
            $to ??= ($monthEnd > $today ? $today : $monthEnd);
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

        try {
            $from = Carbon::parse($period['effectiveFrom'])->format('M j, Y');
            $to = Carbon::parse($period['effectiveTo'])->format('M j, Y');

            return $from === $to ? $from : "{$from} — {$to}";
        } catch (\Throwable) {
            return $period['effectiveFrom'].' — '.$period['effectiveTo'];
        }
    }

    /**
     * @return array{workingDays: int, presentDays: int, absentDays: int}
     */
    public function getEssMonthlySummary(): array
    {
        $period = $this->resolvedMonthlyReportPeriod();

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
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay) ?? $today;
        if ($day > $today) {
            $day = $today;
        }

        return HrmsEss::attendanceLogRows(
            $this->authEmployeeId(),
            $day,
            $day,
            $this->statusFilter,
            $this->tableSearch,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEssMonthlyLogRows(): array
    {
        $period = $this->resolvedMonthlyReportPeriod();

        return HrmsEss::attendanceLogRows(
            $this->authEmployeeId(),
            $period['effectiveFrom'],
            $period['effectiveTo'],
            $this->statusFilter,
            $this->tableSearch,
        );
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function essAttendanceStatusFilterOptions(): array
    {
        return HrmsAttendanceStatuses::filterOptions(includeAll: true);
    }

    public function updatedReportDay(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null && $day > $todayYmd) {
            $this->reportDay = now()->format('d-m-Y');
        }

        $this->page = 1;
    }

    public function updatedCalendarMonth(): void
    {
        $current = now()->format('Y-m');
        $todayYmd = now()->format('Y-m-d');

        if ($this->calendarMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            $this->calendarMonth = $current;
        } elseif ($this->calendarMonth > $current) {
            $this->calendarMonth = $current;
        }

        $month = Carbon::createFromFormat('Y-m', $this->calendarMonth);
        $this->dateFrom = $month->copy()->startOfMonth()->format('d-m-Y');
        $monthEndYmd = $month->copy()->endOfMonth()->format('Y-m-d');
        $toYmd = $monthEndYmd > $todayYmd ? $todayYmd : $monthEndYmd;
        $this->dateTo = Carbon::createFromFormat('Y-m-d', $toYmd)->format('d-m-Y');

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

        $this->syncCalendarMonthFromDateFrom();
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

        $this->syncCalendarMonthFromDateFrom();
        $this->page = 1;
    }

    protected function syncCalendarMonthFromDateFrom(): void
    {
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $this->calendarMonth = substr($from, 0, 7);
        }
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
