<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource;
use App\Filament\Resources\HrmsAccommodationTypes\Schemas\HrmsAccommodationTypeForm;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsAccommodationType extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsAccommodationTypeResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    public function form(Schema $schema): Schema
    {
        return HrmsAccommodationTypeForm::configure($schema, isCreate: true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = trim((string) ($data['code'] ?? ''));
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['sortOrder'] = (int) (\App\Models\HrmsAccommodationType::query()->max('sortOrder') ?? 0) + 1;
        $data['status'] = 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.code' => ['required', 'string', 'max:50', Rule::unique('hrms_accommodation_types', 'code')],
            'data.name' => ['required', 'string', 'max:100'],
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
            ->title(__('Accommodation type saved successfully.'))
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
        return View::make('filament.resources.hrms.accommodation-types.partials.accommodation-type-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-accommodation-type-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Accommodation types';
        $singular = $resource::getModelLabel() ?? 'Accommodation type';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
        ];
    }
}
