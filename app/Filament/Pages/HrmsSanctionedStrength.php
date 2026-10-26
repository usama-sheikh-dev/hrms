<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\InteractsWithHrmsSanctionedStrengthListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsEmployeeType;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class HrmsSanctionedStrength extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;
    use InteractsWithHrmsSanctionedStrengthListFilters;

    protected static ?string $title = 'Sanctioned Strength';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_SANCTIONED_STRENGTH;

    protected static ?string $slug = HrmsRouting::PAGE_SANCTIONED_STRENGTH;

    protected string $view = 'filament.pages.sanctioned-strength';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_SANCTIONED_STRENGTH;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::mayLoginToPanel($user)
            || Hrms::can($user, 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        $this->tableRecordsPerPage = 10;

        if ($this->occupancyFilter === 'partial') {
            $this->occupancyFilter = 'all';
        }

        if ($this->strengthTypeFilter !== '' && $this->strengthTypeFilter !== 'all') {
            $exists = HrmsEmployeeType::query()
                ->where('code', $this->strengthTypeFilter)
                ->exists();
            if (! $exists) {
                $this->strengthTypeFilter = '';
            }
        } else {
            $this->strengthTypeFilter = '';
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        return [
            'breadcrumbLabel' => __('Sanctioned Strength'),
            'boxTitle' => __('Sanctioned Strength'),
            'dashboardUrl' => Dashboard::getUrl(),
        ];
    }

    public function resetFilters(): void
    {
        $this->resetSanctionedStrengthListFilters();
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        return $this->paginateCollection(collect($this->getFilteredRows()));
    }
}
