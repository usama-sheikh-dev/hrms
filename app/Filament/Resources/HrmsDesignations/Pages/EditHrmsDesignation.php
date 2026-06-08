<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsNavttcRoleLevels;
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
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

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

        /** @var HrmsDesignation $designation */
        $designation = $this->record;

        $data = [
            'name' => (string) $designation->name,
            'level' => $designation->level !== null && $designation->level !== ''
                ? (string) $designation->level
                : null,
            'roleLevelCode' => $designation->roleLevelCode
                ?? HrmsDesignationPlacement::inferRoleCodeFromName((string) $designation->name),
            ...HrmsDesignationPlacement::fromRecord($designation),
            'status' => in_array($designation->status ?? '', ['active', 'inactive'], true)
                ? $designation->status
                : 'active',
        ];

        $data = HrmsDesignationPlacement::hydrateHierarchyFormData($data);

        foreach ($data as $key => $value) {
            $this->data[$key] = $value;
        }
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
        $data['name'] = trim((string) ($this->data['name'] ?? $data['name'] ?? ''));
        $level = $this->data['level'] ?? $data['level'] ?? null;
        $data['level'] = $level !== null && $level !== '' ? (string) $level : null;

        if (($this->record->status ?? '') === 'inactive') {
            $data['status'] = 'inactive';
        } else {
            $data['status'] = $this->record->status ?? 'active';
        }

        return HrmsDesignationPlacement::prepareFormDataForSave($data);
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.level' => ['nullable', 'string', 'max:50'],
            'data.roleLevelCode' => ['required', 'string', 'max:20'],
        ]);

        $hierarchyError = HrmsDesignationPlacement::validateHierarchy($this->data);
        if ($hierarchyError) {
            $this->addError('data.'.$hierarchyError['field'], $hierarchyError['message']);

            return;
        }

        $roleCode = $this->data['roleLevelCode'] ?? null;
        $name = trim((string) ($this->data['name'] ?? ''));
        if ($name !== '' && is_string($roleCode)
            && ! HrmsNavttcRoleLevels::designationTitleMatchesRole($name, $roleCode)) {
            $this->addError(
                'data.name',
                'Designation name should match the selected NAVTTC role (e.g. Assistant Director for AD).',
            );
        }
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
        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Designation'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
