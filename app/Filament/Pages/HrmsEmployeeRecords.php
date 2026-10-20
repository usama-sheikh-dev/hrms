<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Org-wide Employee Records hub — card grid for modules that list employees
 * who already have posting, deputation, disciplinary, and related records.
 */
class HrmsEmployeeRecords extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Employee Records';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_EMPLOYEE_RECORDS;

    protected static ?string $slug = HrmsRouting::PAGE_EMPLOYEE_RECORDS;

    protected string $view = 'filament.pages.hrms-employee-records.index';

    /**
     * @var list<array{key: string, title: string, description: string, icon: string, variant: string, url: string}>
     */
    public array $cards = [];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_EMPLOYEE_RECORDS;
    }

    public static function canAccess(): bool
    {
        return HrmsEmployeeResource::canViewAny();
    }

    public function mount(): void
    {
        $this->cards = HrmsEmployeeModuleCatalog::orgWideActionCards();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Employee Records');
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
        return ['fi-resource-view-record-page'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        if ($this->cards === []) {
            $this->cards = HrmsEmployeeModuleCatalog::orgWideActionCards();
        }

        return [
            'cards' => $this->cards,
            'breadcrumbLabel' => __('Employee Records'),
        ];
    }
}
