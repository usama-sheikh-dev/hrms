<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Pages\Reports\Concerns\InteractsWithAccessBiometricSyncModal;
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
    use InteractsWithAccessBiometricSyncModal;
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

    /**
     * After the first paint, filter dropdowns are wire:ignore'd — skip rebuilding
     * huge option arrays on every filter click (that payload + CPU was queuing the next click).
     */
    public bool $filterOptionsReady = false;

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
        // Keep date fields empty — do not inherit InteractsWithHrmsReportPage month defaults.
        $this->reportDate = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->calendarMonth = '';
        $this->tableRecordsPerPage = 10;
        $this->filterOptionsReady = false;

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, $this->attendanceReportTabIds(), true)) {
            $this->setActiveTab($tab);
        } else {
            $this->applyAttendanceReportTabDefaults();
        }
    }

    /**
     * Override report-page trait: attendance dates must start blank (no auto month range).
     */
    public function mountInteractsWithHrmsReportPage(): void
    {
        $this->reportDate = '';
        $this->dateFrom = '';
        $this->dateTo = '';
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
        $this->filterOptionsReady = false;
        $this->filtersUiKey++;
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
        $this->dispatchFiltersReset();
    }

    public function updatedDateFrom(): void
    {
        if (in_array($this->attendanceViewTab, [self::TAB_DAILY, self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateFrom();
        }
    }

    public function updatedDateTo(): void
    {
        if (in_array($this->attendanceViewTab, [self::TAB_DAILY, self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateTo();
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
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
        $isEmployeeWise = $this->attendanceViewTab === self::TAB_EMPLOYEE_WISE;
        $loadFilterOptions = ! $this->filterOptionsReady;

        $data = [
            'activeTab' => $this->attendanceViewTab,
            'filtersUiKey' => $this->filtersUiKey,
            'listBoxTitle' => $this->getListBoxTitle(),
            // Only hydrate dropdown catalogs when the filter shell remounts (tab / reset).
            'statusOptions' => $loadFilterOptions ? $this->dailyAttendanceStatusFilterOptionsForList() : [],
            'employeeOptions' => ($loadFilterOptions && $isEmployeeWise) ? $this->employeeFilterOptionsForList() : [],
            'designationOptions' => $loadFilterOptions ? $this->designationFilterOptionsForList() : [],
            'wingOptions' => $loadFilterOptions ? $this->wingFilterOptionsForList() : [],
            'showFiltersReset' => $this->hasAttendanceReportFiltersActive(),
            'reportPeriod' => in_array($this->attendanceViewTab, [self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];

        if ($loadFilterOptions) {
            $this->filterOptionsReady = true;
        }

        return $data;
    }
}
