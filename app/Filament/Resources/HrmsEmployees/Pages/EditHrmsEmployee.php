<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsEmployee extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeResource::class;

    /** Bottom-right action row (same as Departments). */
    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

        return [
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

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * Single-column root schema so sections span full width (same as Departments).
     */
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * Status, active flag, and login link are not on the form; keep stored values on save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status ?? 'active';
        $data['is_active'] = (bool) $this->record->is_active;
        $data['user_id'] = $this->record->user_id;

        return $data;
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Employee updated successfully.'))
            ->seconds(6);
    }

    /**
     * Same order as Departments: Cancel, then primary Save.
     *
     * @return array<Action|\Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getCancelFormAction(),
            $this->getSaveFormAction(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Save changes')
            ->color('primary')
            ->extraAttributes([
                'class' => 'ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5',
            ]);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->extraAttributes([
                'class' => 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm',
            ]);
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
            'pageLabel' => 'Edit: '.$recordTitle,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
