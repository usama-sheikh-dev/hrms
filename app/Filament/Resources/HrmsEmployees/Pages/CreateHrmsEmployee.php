<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeAppointmentTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Livewire\WithFileUploads;

class CreateHrmsEmployee extends CreateRecord
{
    use AppliesHrmsEmployeeAppointmentTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeePendingDocuments;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected static bool $canCreateAnother = false;

    /** @var list<array<string, mixed>> */
    protected array $pendingDocuments = [];

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingDocuments = $this->buildPendingDocumentsFromUploads();
        unset($data['pendingDocuments'], $data['projectId']);

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto($data['profilePhoto'] ?? null);

        $data['status'] = 'active';
        $data['projectId'] = null;
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);

        $data = HrmsEmployeeForm::applyReportingManagerToFormData($data);

        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
        } else {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        return $this->applyAppointmentTerms(HrmsEmployeeForm::stripVirtualFormFields($data));
    }

    protected function afterCreate(): void
    {
        HrmsEmployeeDocumentStorage::storePendingForEmployee($this->record, $this->pendingDocuments);
        $this->pendingDocuments = [];
        $this->clearPendingDocumentUploads();

        parent::afterCreate();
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

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Employee created successfully.'))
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
        return View::make('filament.resources.hrms.employees.partials.employee-create-form-footer')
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
        $singular = $resource::getModelLabel() ?? 'Employee';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
