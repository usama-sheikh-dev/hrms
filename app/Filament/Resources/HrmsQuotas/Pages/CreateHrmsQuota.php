<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsQuotas\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsQuotas\HrmsQuotaResource;
use App\Models\HrmsQuota;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsQuota extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsQuotaResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.quotas.create-hrms-quota';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['name'] = $this->data['name'] ?? '';
        $this->data['status'] = null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.quotas.quota-form-fields'),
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
        return array_merge(parent::getPageClasses(), ['hrms-quota-form']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Custom Blade binds to $this->data; Filament getState() has no field components.
        $data = array_merge($this->data ?? [], $data);

        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['sortOrder'] = (int) (HrmsQuota::query()->max('sortOrder') ?? 0) + 1;
        $data['status'] = in_array(($data['status'] ?? null), ['active', 'inactive'], true)
            ? (string) $data['status']
            : null;

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:100', Rule::unique('hrms_quotas', 'name')],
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
            'status' => 'Status',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        HrmsPageAlert::success(__('Quota saved successfully.'));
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
        return View::make('filament.resources.hrms.quotas.partials.quota-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-quota-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Quotas';
        $singular = $resource::getModelLabel() ?? 'Quota';

        return [
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
        ];
    }
}
