<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class ViewHrmsEmployee extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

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
        $btnPrimary = 'ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5';
        $btnOutline = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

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
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employees';
        $recordTitle = $this->getRecord()->full_name;

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'View: '.$recordTitle,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'View '.($resource::getModelLabel() ?? 'Employee'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
