<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsQuotas\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsQuotas\HrmsQuotaResource;
use App\Models\HrmsQuota;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsQuota extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsQuotaResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Mark as inactive')
                ->modalHeading('Mark Quota as inactive')
                ->modalDescription('The quota will be hidden from selection lists. Existing records keep their stored quota.')
                ->modalSubmitActionLabel('Mark as inactive')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsQuotaResource::deleteSuccessNotification($action->getRecord())
                )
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
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['sortOrder'] = (int) ($this->record instanceof HrmsQuota ? ($this->record->sortOrder ?? 0) : 0);
        $data['status'] = $this->record instanceof HrmsQuota
            ? ($data['status'] ?? $this->record->status ?? 'active')
            : ($data['status'] ?? 'active');

        return $data;
    }

    protected function beforeValidate(): void
    {
        $recordId = $this->record instanceof HrmsQuota ? (int) $this->record->getKey() : null;

        $this->validate([
            'data.name' => ['required', 'string', 'max:100', Rule::unique('hrms_quotas', 'name')->ignore($recordId)],
            'data.status' => ['required', 'string', Rule::in(['active', 'inactive'])],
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
            ->title(__('Quota updated successfully.'))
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
        return View::make('filament.resources.hrms.quotas.partials.quota-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-quota-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Quotas';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Quota'),
        ];
    }
}
