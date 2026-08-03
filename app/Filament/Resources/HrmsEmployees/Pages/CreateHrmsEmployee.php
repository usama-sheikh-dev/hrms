<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Services\Hrms\HrmsEmployeeLoginProvisioner;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeAppointmentPeriodWriter;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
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
    use AppliesHrmsEmployeeTypeTerms;
    use InteractsWithHrmsFilamentTheme;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(
                collect(HrmsEmployeeForm::configure($schema)->getComponents())
                    ->map(function (Component $component): Component {
                        return $component->columnSpanFull();
                    })
                    ->all()
            )
            ->columns(1);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data['pendingDocuments']);

        if (! HrmsAdPortalAccess::canManageEmployeeTypeId($data['employeeTypeId'] ?? null)) {
            abort(403, __('You cannot create employees of this employment type.'));
        }

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto($data['profilePhoto'] ?? null);

        if (($data['maritalStatus'] ?? null) !== 'married') {
            $data['spouseInService'] = null;
            $data['spouseDepartment'] = null;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['governmentServiceEntryDate'] = null;
            $data['quotaId'] = null;
            $data['previousDepartmentName'] = null;
            $data['previousDesignationWithBps'] = null;
        }

        if (! HrmsEmployeeForm::isDeputationEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['initialDeputationPeriodYears'] = null;
            $data['deputationCompletionDate'] = null;
            $data['firstTimePostingInNavttc'] = null;
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        } elseif (($data['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        }

        // Extension is handled via employee Actions → Extension card (appointment_periods).
        if (! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            $data['projectId'] = null;
        } elseif (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            // Keep selected Short Term project (PMYSDP and future projects).
        } elseif (($data['contractScheme'] ?? null) === 'spps') {
            $data['projectId'] = null;
        } elseif (($data['contractScheme'] ?? null) === 'psdp') {
            // keep project
        } else {
            $data['contractScheme'] = null;
            $data['projectId'] = null;
        }

        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)
            || HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
        ) {
            if (! filled($data['resourcePersonTermDays'] ?? null)) {
                $data['resourcePersonTermDays'] = 89;
            }

            if (HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)) {
                $data['payScaleGrade'] = null;
            }
        }

        if (
            ! HrmsEmployeeForm::isRegularEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
        ) {
            $data['payScaleGrade'] = null;
        }

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);

        $data = HrmsEmployeeForm::applyReportingManagerToFormData($data);

        if (filled($data['roleLevelCode'] ?? null) && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
        } elseif (filled($data['roleLevelCode'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        return HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));
    }

    protected function afterCreate(): void
    {
        if (! $this->record) {
            return;
        }

        HrmsEmployeeAppointmentPeriodWriter::recordInitialTerm($this->record);

        $credentials = HrmsEmployeeLoginProvisioner::pullLastCredentials();
        if ($credentials === null && ! filled($this->record->uid)) {
            try {
                $credentials = app(HrmsEmployeeLoginProvisioner::class)
                    ->provisionIfNeeded($this->record);
            } catch (\Throwable) {
                $credentials = null;
            }
        }

        app(HrmsEmployeeNotificationService::class)->notifyEmployeeCreated(
            $this->record,
            $credentials !== null
                ? [
                    'username' => $credentials['username'],
                    'password' => $credentials['password'],
                ]
                : null,
        );
    }

    protected function beforeValidate(): void
    {
        $roleCode = $this->data['roleLevelCode'] ?? null;

        // Employment information (role / organogram) is temporarily commented out.
        if (! filled($roleCode)) {
            return;
        }

        $officeScope = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
                $message = NavttcHqHierarchy::validateSelection(
                    $roleCode,
                    $this->data['navttcWing'] ?? null,
                    $this->data['navttcDirector'] ?? null,
                    $this->data['navttcDd'] ?? null,
                    $this->data['navttcAdPost'] ?? null,
                );

                if ($message) {
                    $this->addError('data.navttcAdPost', $message);
                    $this->halt();
                }
            }

            return;
        }

        if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
            $message = HrmsEmployeeRoleOrgPlacement::validateSelection(
                $roleCode,
                $this->data['orgWingId'] ?? null,
                $this->data['orgSectionId'] ?? null,
                $this->data['orgSubSection1Id'] ?? null,
                $this->data['orgSubSection2Id'] ?? null,
            );

            if ($message) {
                $this->addError('data.orgSubSection2Id', $message);
                $this->halt();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        session()->flash('success', 'Employee created successfully.');

        return HrmsEmployeeResource::getUrl('index');
    }

    protected function getCreateFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateFormAction()
            ->label('Create')
            ->extraAttributes([
                'class' => 'ti-btn ti-btn-primary-full !border-0 btn-wave',
            ]);
    }

    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()
            ->label('Cancel')
            ->extraAttributes([
                'class' => 'ti-btn ti-btn-secondary btn-wave',
            ]);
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
        $plural = $resource::getPluralModelLabel() ?? 'Employee';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.($resource::getModelLabel() ?? 'Employee'),
        ];
    }
}
