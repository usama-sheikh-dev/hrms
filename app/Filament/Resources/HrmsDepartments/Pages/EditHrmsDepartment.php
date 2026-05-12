<?php

namespace App\Filament\Resources\HrmsDepartments\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDepartments\HrmsDepartmentResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsDepartment extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDepartmentResource::class;

    /** Bottom-right action row (same as User Management). */
    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

        return [
            HrmsDeleteAction::make()
                ->label('Delete')
                ->modalHeading('Delete department')
                ->modalSubmitActionLabel('Delete')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsDepartmentResource::deleteSuccessNotification($action->getRecord())
                )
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
     * Single-column root schema so the department section spans full width (like UM Convener card).
     */
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * Status is not on the form; keep the stored value when saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status ?? 'active';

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
            ->title(__('Department updated successfully.'))
            ->seconds(6);
    }

    /**
     * Same order as User Management: Cancel, then primary Save.
     *
     * @return array<Action | \Filament\Actions\ActionGroup>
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
        $plural = $resource::getPluralModelLabel() ?? 'Departments';
        $recordTitle = (string) ($this->getRecord()->name ?? $this->getRecord()->getKey());

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Edit: '.$recordTitle,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Department'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
