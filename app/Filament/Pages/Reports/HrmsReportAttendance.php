<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Support\Hrms;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;

class HrmsReportAttendance extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;
    use ManagesHrmsAttendanceReportTabs;

    public const TAB_DAILY = self::ATTENDANCE_TAB_DAILY;

    public const TAB_MONTHLY = self::ATTENDANCE_TAB_MONTHLY;

    public const TAB_EMPLOYEE_WISE = self::ATTENDANCE_TAB_EMPLOYEE_WISE;

    protected static ?string $title = 'Attendance Reports';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.attendance-report';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_ATTENDANCE;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, $this->attendanceReportTabIds(), true)) {
            $this->setActiveTab($tab);
        } else {
            $this->applyAttendanceReportTabDefaults();
        }
    }

    public function getListBoxTitle(): string
    {
        return match ($this->attendanceViewTab) {
            self::TAB_DAILY => __('Daily Attendance'),
            self::TAB_EMPLOYEE_WISE => __('Employee Wise Attendance'),
            default => __('Monthly Attendance'),
        };
    }

    public function resetFilters(): void
    {
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
        $this->dispatchFiltersReset();
    }

    public function updatedDateFrom(): void
    {
        if (in_array($this->attendanceViewTab, [self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateFrom();
        }
    }

    public function updatedDateTo(): void
    {
        if (in_array($this->attendanceViewTab, [self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateTo();
        }
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'activeTab' => $this->attendanceViewTab,
            'listBoxTitle' => $this->getListBoxTitle(),
            'statusOptions' => $this->dailyAttendanceStatusFilterOptionsForList(),
            'showFiltersReset' => $this->hasAttendanceReportFiltersActive(),
            'reportPeriod' => in_array($this->attendanceViewTab, [self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];
    }
}
