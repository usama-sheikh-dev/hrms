<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesEssAttendanceTabs;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyHrmsAttendance extends Page
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesEssAttendanceTabs;

    public const TAB_DAILY = self::ESS_ATTENDANCE_TAB_DAILY;

    public const TAB_MONTHLY = self::ESS_ATTENDANCE_TAB_MONTHLY;

    protected static ?string $title = 'My attendance';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_ATTENDANCE;

    protected static ?string $slug = HrmsRouting::PAGE_MY_ATTENDANCE;

    protected string $view = 'filament.pages.my-hrms-attendance';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $statusFilter = '';

    public string $tableSearch = '';

    public int $page = 1;

    public static function canAccess(): bool
    {
        return HrmsLeaveAccess::authEmployeeId(Auth::user()) !== null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->filterOptionsReady = false;

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, [self::TAB_DAILY, self::TAB_MONTHLY], true)) {
            $this->attendanceViewTab = $tab;
            $this->applyEssAttendanceTabDefaults();
        } else {
            $this->attendanceViewTab = self::TAB_DAILY;
            $this->applyEssAttendanceTabDefaults();
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
    }

    public function updatedDateFrom(): void
    {
        $this->updatedAttendanceDateFrom();
    }

    public function updatedDateTo(): void
    {
        $this->updatedAttendanceDateTo();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $loadFilterOptions = ! $this->filterOptionsReady;

        $data = [
            'filtersUiKey' => $this->filtersUiKey,
            'statusOptions' => $loadFilterOptions ? $this->essAttendanceStatusFilterOptions() : [],
            'employeeOptions' => [],
            'designationOptions' => $loadFilterOptions ? $this->essDesignationFilterOptions() : [],
            'wingOptions' => $loadFilterOptions ? $this->essWingFilterOptions() : [],
            'showFiltersReset' => $this->hasEssAttendanceFiltersActive(),
        ];

        if ($loadFilterOptions) {
            $this->filterOptionsReady = true;
        }

        return $data;
    }
}
