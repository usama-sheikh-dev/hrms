<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Support\HrmsEss;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyHrmsAttendance extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My attendance';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_ATTENDANCE;

    protected static ?string $slug = HrmsRouting::PAGE_MY_ATTENDANCE;

    protected string $view = 'filament.pages.my-hrms-attendance';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $statusFilter = '';

    public string $tableSearch = '';

    /** @var list<array<string, mixed>> */
    public array $logRows = [];

    public static function canAccess(): bool
    {
        return HrmsLeaveAccess::authEmployeeId(Auth::user()) !== null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->loadData();
    }

    public function updatedDateFrom(): void
    {
        $this->loadData();
    }

    public function updatedDateTo(): void
    {
        $this->loadData();
    }

    public function updatedStatusFilter(): void
    {
        $this->loadData();
    }

    public function updatedTableSearch(): void
    {
        $this->loadData();
    }

    public function resetFilters(): void
    {
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->statusFilter = '';
        $this->tableSearch = '';
        $this->loadData();
    }

    protected function loadData(): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        $this->logRows = HrmsEss::attendanceLogRows(
            $empId,
            filled($this->dateFrom) ? $this->dateFrom : null,
            filled($this->dateTo) ? $this->dateTo : null,
            $this->statusFilter,
            $this->tableSearch,
        );
    }
}
