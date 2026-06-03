<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsNavttcRoleLevels;
use Filament\Actions\EditAction;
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
        $this->record->load([
            'department',
            'designation',
            'employeeType',
            'orgHead',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'manager',
            'project',
            'domicileProvince',
            'hrQualification',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    protected function getHeaderActions(): array
    {
        $btnPrimary = 'ti-btn ti-btn-primary !border-0 btn-wave waves-effect waves-light inline-flex items-center justify-center';
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            EditAction::make()
                ->button()
                ->color('primary')
                ->extraAttributes(['class' => $btnPrimary]),
            HrmsDeleteAction::make()
                ->label('Delete')
                ->modalHeading('Delete employee')
                ->modalSubmitActionLabel('Delete')
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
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
        $resource = static::getResource();
        $recordTitle = $employee->full_name;

        return [
            'employee' => $employee,
            'breadcrumbLabel' => $recordTitle,
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Employees',
            'listUrl' => $resource::getUrl('index'),
            'roleLabel' => filled($employee->roleLevelCode)
                ? HrmsNavttcRoleLevels::label($employee->roleLevelCode)
                : '—',
        ];
    }
}
