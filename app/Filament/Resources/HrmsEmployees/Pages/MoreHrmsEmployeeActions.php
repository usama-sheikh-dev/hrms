<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeViewData;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Full-page “More actions” hub — card grid (Sanctioned Strengths style).
 * Each card opens the dedicated module page for that employee.
 */
class MoreHrmsEmployeeActions extends Page
{
    use InteractsWithHrmsFilamentTheme, InteractsWithRecord {
        InteractsWithHrmsFilamentTheme::getBreadcrumbs insteadof InteractsWithRecord;
    }

    protected static string $resource = HrmsEmployeeResource::class;

    protected string $view = 'filament.resources.hrms.employees.more-hrms-employee-actions';

    protected static bool $shouldRegisterNavigation = false;

    /**
     * Module cards for the hub grid (kept on the Livewire component for the Blade view).
     *
     * @var list<array{key: string, title: string, description: string, icon: string, variant: string, url: string}>
     */
    public array $cards = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        /** @var HrmsEmployee $employee */
        $employee = $this->getRecord();
        $employee->loadMissing(['employeeType', ...HrmsEmployeeViewData::headerRelations()]);

        abort_unless(HrmsEmployeeResource::canEdit($employee), 403);

        $this->cards = HrmsEmployeeModuleCatalog::actionCardsForEmployee($employee);
    }

    public function getTitle(): string|Htmlable
    {
        return __('More actions');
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

    public static function canAccess(array $parameters = []): bool
    {
        if (! HrmsEmployeeResource::canViewAny()) {
            return false;
        }

        $record = $parameters['record'] ?? null;
        if ($record instanceof HrmsEmployee) {
            return HrmsEmployeeResource::canEdit($record);
        }

        return HrmsEmployeeResource::canViewAny();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsEmployee $employee */
        $employee = $this->getRecord();
        $resource = static::getResource();

        if ($this->cards === []) {
            $this->cards = HrmsEmployeeModuleCatalog::actionCardsForEmployee($employee);
        }

        $viewUrl = $resource::canView($employee)
            ? $resource::getUrl('view', ['record' => $employee])
            : null;
        $editUrl = $resource::canEdit($employee)
            ? $resource::getUrl('edit', ['record' => $employee])
            : null;

        return [
            'employee' => $employee,
            'cards' => $this->cards,
            'breadcrumbLabel' => __('More actions'),
            'sectionLabel' => $resource::getNavigationLabel() ?? __('Employee'),
            'listUrl' => $resource::getUrl('index'),
            'viewUrl' => $viewUrl,
            'editUrl' => $editUrl,
            'headingName' => HrmsEmployeeViewData::headingName($employee),
            'placementSteps' => HrmsEmployeeViewData::placementSteps($employee),
            'placementPath' => HrmsEmployeeViewData::placementPath($employee),
            'wingLabel' => HrmsEmployeeViewData::wingLabel($employee),
            'upperHierarchyPath' => HrmsEmployeeViewData::upperHierarchyPath($employee),
        ];
    }
}
