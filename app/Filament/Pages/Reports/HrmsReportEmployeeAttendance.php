<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Concerns\ManagesHrmsEmployeeAttendanceDetail;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Support\Hrms;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;

class HrmsReportEmployeeAttendance extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsAttendanceReportTabs;
    use ManagesHrmsEmployeeAttendanceDetail;

    protected static ?string $title = 'Attendance Reports';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.resources.hrms.attendances.view-hrms-employee-attendance';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_ATTENDANCE.'/employee/{employee}';
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<int, string>
     */
    public function getPageClasses(): array
    {
        return ['fi-resource-view-record-page', 'hrms-report-page'];
    }

    public function mount(int|string $employee): void
    {
        abort_unless(static::canAccess(), 403);
        $this->bootEmployeeAttendanceDetail($employee);
    }

    public function employeeWiseIndexUrl(): string
    {
        return HrmsReportAttendance::getUrl().'?tab='.urlencode(self::ATTENDANCE_TAB_EMPLOYEE_WISE);
    }

    protected function employeeAttendanceBreadcrumbLabel(): string
    {
        return __('Attendance Reports');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return $this->employeeAttendanceViewData();
    }
}
