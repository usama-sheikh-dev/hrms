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

    /**
     * Report page keeps Daily / Monthly only (Employee Wise lives on the Attendance resource list).
     *
     * @return list<string>
     */
    protected function attendanceReportTabIds(): array
    {
        return [
            self::ATTENDANCE_TAB_DAILY,
            self::ATTENDANCE_TAB_MONTHLY,
        ];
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
        return $this->attendanceViewTab === self::TAB_DAILY
            ? __('Daily Attendance')
            : __('Monthly Attendance');
    }

    public function resetFilters(): void
    {
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
        $this->dispatchFiltersReset();
    }

    public function updatedDateFrom(): void
    {
        if ($this->attendanceViewTab === self::TAB_MONTHLY) {
            $this->updatedAttendanceDateFrom();
        }
    }

    public function updatedDateTo(): void
    {
        if ($this->attendanceViewTab === self::TAB_MONTHLY) {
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
            'reportPeriod' => $this->attendanceViewTab === self::TAB_MONTHLY
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];
    }
}
