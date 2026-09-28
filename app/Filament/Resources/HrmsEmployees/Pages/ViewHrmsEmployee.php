<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsEmployeeViewData;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class ViewHrmsEmployee extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.view-hrms-employee';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load(HrmsEmployeeViewData::relations());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
                ->successNotification(
                    fn (\Filament\Actions\DeleteAction $action): \Filament\Notifications\Notification => HrmsEmployeeResource::disableSuccessNotification($action->getRecord())
                )
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var \App\Models\HrmsEmployee $employee */
        $employee = $this->record;
        $employee->loadMissing(HrmsEmployeeViewData::relations());
        $resource = static::getResource();

        return [
            'employee' => $employee,
            'breadcrumbLabel' => __('View Employee'),
            'headingName' => HrmsEmployeeViewData::headingName($employee),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Employee',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($employee)
                ? $resource::getUrl('edit', ['record' => $employee])
                : null,
            'roleLabel' => HrmsEmployeeViewData::roleLabel($employee, includeOrderPrefix: false, includeBps: false),
            'placementSteps' => HrmsEmployeeViewData::placementSteps($employee),
            'wingLabel' => HrmsEmployeeViewData::wingLabel($employee),
            'upperHierarchyPath' => HrmsEmployeeViewData::upperHierarchyPath($employee),
            'upperHierarchySteps' => HrmsEmployeeViewData::upperHierarchySteps($employee),
            'placementPath' => HrmsEmployeeViewData::placementPath($employee),
        ];
    }
}
