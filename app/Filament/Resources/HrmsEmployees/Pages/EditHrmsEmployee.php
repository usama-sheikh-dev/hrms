<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeAppointmentTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDocument;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use App\Support\Hrms;
use App\Support\HrmsEmployeeAppointmentTerms;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
    use AppliesHrmsEmployeeAppointmentTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeePendingDocuments;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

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
    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record instanceof HrmsEmployee) {
            $this->record->load('documents');
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);

        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = array_merge(
                $data,
                NavttcHqHierarchyMapper::hierarchyKeysFromEmployee(
                    $data['roleLevelCode'] ?? null,
                    isset($data['orgWingId']) ? (int) $data['orgWingId'] : null,
                    isset($data['orgSectionId']) ? (int) $data['orgSectionId'] : null,
                    isset($data['orgSubSection1Id']) ? (int) $data['orgSubSection1Id'] : null,
                    isset($data['orgSubSection2Id']) ? (int) $data['orgSubSection2Id'] : null,
                ),
            );
        } else {
            $placement = [
                'orgHeadId' => $data['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                'orgWingId' => $data['orgWingId'] ?? null,
                'orgSectionId' => $data['orgSectionId'] ?? null,
                'orgSubSection1Id' => $data['orgSubSection1Id'] ?? null,
                'orgSubSection2Id' => $data['orgSubSection2Id'] ?? null,
            ];

            $data['designationPick'] = HrmsEmployeeDesignationOptions::pickValueForRecord(
                $data['roleLevelCode'] ?? null,
                isset($data['designationId']) ? (int) $data['designationId'] : null,
                $placement,
            );
        }

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        if ($this->record instanceof HrmsEmployee) {
            $terms = HrmsEmployeeAppointmentTerms::resolveForEmployee($this->record);
            if (filled($terms['duration'])) {
                $data['duration'] = $terms['duration'];
            }
            if (filled($terms['dateOfRetirement'])) {
                $data['dateOfRetirement'] = $terms['dateOfRetirement'];
            }
        }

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

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
        } else {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        return $this->applyAppointmentTerms(HrmsEmployeeForm::stripVirtualFormFields($data));
    }

    protected function afterSave(): void
    {
        $pendingDocuments = $this->buildPendingDocumentsFromUploads();

        if ($pendingDocuments !== []) {
            HrmsEmployeeDocumentStorage::storePendingForEmployee($this->record, $pendingDocuments);
            $this->clearPendingDocumentUploads();
            $this->record->load('documents');
        }

        parent::afterSave();
    }

    public function deleteEmployeeDocument(int $documentId): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_EMPLOYEES', 'update')) {
            return;
        }

        $document = HrmsEmployeeDocument::query()
            ->whereKey($documentId)
            ->where('employeeId', $this->record->getKey())
            ->first();

        if (! $document) {
            return;
        }

        if ($document->filePath && Storage::disk('public')->exists($document->filePath)) {
            Storage::disk('public')->delete($document->filePath);
        }

        $document->delete();

        if ($this->record instanceof HrmsEmployee) {
            $this->record->load('documents');
        }
    }

    protected function beforeValidate(): void
    {
        $this->validatePendingDocuments();

        $roleCode = $this->data['roleLevelCode'] ?? null;

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            $message = NavttcHqHierarchy::validateSelection(
                $roleCode,
                $this->data['navttcWing'] ?? null,
                $this->data['navttcDirector'] ?? null,
                $this->data['navttcDd'] ?? null,
                $this->data['navttcAdPost'] ?? null,
            );

            if ($message) {
                $this->addError('navttcWing', $message);

                return;
            }

            $mapped = NavttcHqHierarchyMapper::applyToEmployeeData($this->data);

            if (! filled($mapped['designationId'] ?? null)) {
                $this->addError(
                    'navttcWing',
                    'Could not resolve the designation for the selected post. Sync the organogram and designation catalog.',
                );
            }

            return;
        }

        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];

        $message = HrmsEmployeeRoleOrgPlacement::validatePlacement($placement, $roleCode);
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

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
