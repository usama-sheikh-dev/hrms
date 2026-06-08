<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsOrganogram;
use Livewire\WithFileUploads;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsEmployee extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsEmployeeResource::disableSuccessNotification($action->getRecord())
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

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-employee-form']);
    }

    /**
     * Status, active flag, and login link are not on the form; keep stored values on save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['designationPick'] = HrmsEmployeeDesignationOptions::pickValueForRecord(
            $data['roleLevelCode'] ?? null,
            isset($data['designationId']) ? (int) $data['designationId'] : null,
            [
                'orgHeadId' => $data['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                'orgWingId' => $data['orgWingId'] ?? null,
                'orgSectionId' => $data['orgSectionId'] ?? null,
                'orgSubSection1Id' => $data['orgSubSection1Id'] ?? null,
                'orgSubSection2Id' => $data['orgSubSection2Id'] ?? null,
            ],
        );

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status ?? 'active';
        $data['isActive'] = (bool) $this->record->isActive;
        $data['userId'] = $this->record->userId;
        unset($data['pendingDocuments'], $data['projectId']);
        $data['projectId'] = null;

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto(
            $data['profilePhoto'] ?? null,
            $this->record->profilePhoto,
        );

        HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);

        $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);

        return $data;
    }

    protected function beforeValidate(): void
    {
        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];
        $message = HrmsEmployeeRoleOrgPlacement::validatePlacement(
            $placement,
            $this->data['roleLevelCode'] ?? null,
        );
        if ($message) {
            $this->addError('orgWingId', $message);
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
            ->title(__('Employee updated successfully.'))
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
        return View::make('filament.resources.hrms.employees.partials.employee-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-employee-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employees';
        $recordTitle = $this->getRecord()->full_name;

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Edit: '.$recordTitle,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
