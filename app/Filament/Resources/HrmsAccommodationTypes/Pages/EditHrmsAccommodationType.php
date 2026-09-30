<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource;
use App\Models\HrmsAccommodationType;
use Filament\Actions\DeleteAction;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsAccommodationType extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsAccommodationTypeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.accommodation-types.edit-hrms-accommodation-type';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalDescription('The accommodation type will be hidden from selection lists. Existing records keep their stored type.')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    HrmsAccommodationTypeResource::flashDeleteSuccess($this->getRecord());
                })
                ->visible(fn (): bool => static::getResource()::canDisable($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.accommodation-types.accommodation-type-form-fields'),
            ])
            ->columns(1);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-accommodation-type-form']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Custom Blade binds to $this->data; Filament getState() has no field components.
        $data = array_merge($this->data ?? [], $data);

        $data['code'] = trim((string) ($data['code'] ?? ''));
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['sortOrder'] = (int) ($this->record instanceof HrmsAccommodationType ? ($this->record->sortOrder ?? 0) : 0);
        $data['status'] = $this->record instanceof HrmsAccommodationType
            ? ($data['status'] ?? $this->record->status ?? 'active')
            : ($data['status'] ?? 'active');

        return $data;
    }

    protected function beforeValidate(): void
    {
        $recordId = $this->record instanceof HrmsAccommodationType ? (int) $this->record->getKey() : null;

        $this->validate([
            'data.code' => ['required', 'string', 'max:50', Rule::unique('hrms_accommodation_types', 'code')->ignore($recordId)],
            'data.name' => ['required', 'string', 'max:100'],
            'data.status' => ['required', 'string', Rule::in(['active', 'inactive'])],
        ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (employee create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'name' => 'Name',
            'code' => 'Code',
            'status' => 'Status',
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function afterSave(): void
    {
        HrmsPageAlert::success(__('Accommodation type updated successfully.'));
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
        return View::make('filament.resources.hrms.accommodation-types.partials.accommodation-type-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-accommodation-type-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Accommodation types';

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Accommodation type'),
        ];
    }
}
