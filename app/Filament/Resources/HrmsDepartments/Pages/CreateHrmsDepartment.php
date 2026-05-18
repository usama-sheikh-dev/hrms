<?php

namespace App\Filament\Resources\HrmsDepartments\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDepartments\HrmsDepartmentResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class CreateHrmsDepartment extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDepartmentResource::class;

    protected static bool $canCreateAnother = false;

    /** Bottom-right action row (same as User Management). */
    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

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
     * Schema `View` fields bind to `$this->data` via Livewire; merge here so create payload is complete.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = $this->data['name'] ?? $data['name'] ?? '';
        $data['code'] = $this->data['code'] ?? $data['code'] ?? null;
        $data['status'] = 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.code' => ['nullable', 'string', 'max:50'],
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Department created successfully.'))
            ->seconds(6);
    }

    /**
     * Footer uses Blade partial with `<x-reusable-form-cancel-link>` and
     * `<x-reusable-livewire-save-button>` (Filament `create` submit).
     *
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.departments.partials.department-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-department-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Departments';
        $singular = $resource::getModelLabel() ?? 'Department';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Create '.$singular,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
