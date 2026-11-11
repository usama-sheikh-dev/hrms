<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Concerns\ManagesHrmsEmployeeAttendanceDetail;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\HrmsReportEmployeeAttendance;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Support\HrmsLeaveAccess;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;

class ViewHrmsEmployeeAttendance extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsAttendanceReportTabs;
    use ManagesHrmsEmployeeAttendanceDetail;

    protected static string $resource = HrmsAttendanceResource::class;

    protected string $view = 'filament.resources.hrms.attendances.view-hrms-employee-attendance';

    public function mount(int|string $employee): mixed
    {
        // Legacy ?from=reports → clean reports URL.
        if (request()->query('from') === 'reports') {
            return redirect()->to(HrmsReportEmployeeAttendance::getUrl(['employee' => (int) $employee]));
        }

        abort_unless(static::canAccess(), 403);
        $this->bootEmployeeAttendanceDetail($employee);

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function getPageClasses(): array
    {
        return ['fi-resource-view-record-page'];
    }

    public static function canAccess(array $parameters = []): bool
    {
        if (! HrmsAttendanceResource::canViewAny()) {
            return false;
        }

        // ESS may only open their own employee attendance detail.
        $ownId = HrmsLeaveAccess::authEmployeeId(Auth::user());
        $employeeId = isset($parameters['employee']) ? (int) $parameters['employee'] : 0;

        return $ownId !== null && $employeeId > 0 && $ownId === $employeeId;
    }

    public function employeeWiseIndexUrl(): string
    {
        return HrmsAttendanceResource::getUrl('index').'?tab='.urlencode(self::ATTENDANCE_TAB_EMPLOYEE_WISE);
    }

    protected function employeeAttendanceBreadcrumbLabel(): string
    {
        return HrmsAttendanceResource::getNavigationLabel() ?? 'Attendance';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return $this->employeeAttendanceViewData();
    }
}
