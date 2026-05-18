<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsDesignation extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

        return [
            HrmsDeleteAction::make()
                ->label('Delete')
                ->modalHeading('Delete designation')
                ->modalSubmitActionLabel('Delete')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsDesignationResource::deleteSuccessNotification($action->getRecord())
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

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->data['name'] = (string) ($this->record->name ?? '');
        $this->data['departmentId'] = (int) ($this->record->departmentId ?? 0);
        $this->data['level'] = $this->record->level !== null && $this->record->level !== ''
            ? (string) $this->record->level
            : '';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = $this->data['name'] ?? $data['name'] ?? '';
        $data['departmentId'] = (int) ($this->data['departmentId'] ?? $data['departmentId'] ?? 0);
        $level = $this->data['level'] ?? $data['level'] ?? null;
        $data['level'] = $level !== null && $level !== '' ? (string) $level : null;

        if (($this->record->status ?? '') === 'inactive') {
            $data['status'] = 'inactive';
        } else {
            $data['status'] = $this->record->status ?? 'active';
        }

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.departmentId' => ['required', 'integer', 'exists:hrms_departments,id'],
            'data.level' => ['nullable', 'string', 'max:50'],
        ]);
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Designation updated successfully.'))
            ->seconds(6);
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.designations.partials.designation-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-designation-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Designations';
        $recordTitle = (string) ($this->getRecord()->name ?? $this->getRecord()->getKey());

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Edit: '.$recordTitle,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Designation'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
