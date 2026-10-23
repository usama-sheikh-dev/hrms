<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgDepartments\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgDepartments\HrmsOrgDepartmentResource;
use App\Models\HrmsOrgDepartment;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsOrgDepartment extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsOrgDepartmentResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.org-departments.create-hrms-org-department';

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
                View::make('filament.resources.hrms.org-departments.org-department-form-fields'),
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
        return array_merge(parent::getPageClasses(), ['hrms-org-department-form']);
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
        $data['sortOrder'] = (int) (HrmsOrgDepartment::query()->max('sortOrder') ?? 0) + 1;
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : 'active';

        $this->data['status'] = $data['status'];

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:100', Rule::unique('hrms_org_departements', 'name')],
            'data.status' => ['required', 'in:active,inactive'],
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
        HrmsPageAlert::success(__('Section/Portfolio saved successfully.'));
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
        return View::make('filament.resources.hrms.org-departments.partials.org-department-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-org-department-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Sections/Portfolios';
        $singular = $resource::getModelLabel() ?? 'Section/Portfolio';

        return [
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
        ];
    }
}
