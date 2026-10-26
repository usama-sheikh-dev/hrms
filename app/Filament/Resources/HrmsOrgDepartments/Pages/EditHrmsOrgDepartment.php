<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgDepartments\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgDepartments\HrmsOrgDepartmentResource;
use App\Models\HrmsOrgDepartment;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsOrgDepartment extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsOrgDepartmentResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.org-departments.edit-hrms-org-department';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalDescription('The Section/Portfolio will be hidden from selection lists. Existing records keep their stored Section/Portfolio.')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    HrmsOrgDepartmentResource::flashDeleteSuccess($this->getRecord());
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Custom Blade binds to $this->data; Filament getState() has no field components.
        $data = array_merge($this->data ?? [], $data);

        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['sortOrder'] = (int) ($this->record instanceof HrmsOrgDepartment ? ($this->record->sortOrder ?? 0) : 0);
        $data['status'] = $this->record instanceof HrmsOrgDepartment
            ? ($data['status'] ?? $this->record->status ?? 'active')
            : ($data['status'] ?? 'active');

        return $data;
    }

    protected function beforeValidate(): void
    {
        $recordId = $this->record instanceof HrmsOrgDepartment ? (int) $this->record->getKey() : null;

        $this->validate([
            'data.name' => ['required', 'string', 'max:100', Rule::unique('hrms_org_departements', 'name')->ignore($recordId)],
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
        HrmsPageAlert::success(__('Section/Portfolio updated successfully.'));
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
        return View::make('filament.resources.hrms.org-departments.partials.org-department-edit-form-footer')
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

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Section/Portfolio'),
        ];
    }
}
