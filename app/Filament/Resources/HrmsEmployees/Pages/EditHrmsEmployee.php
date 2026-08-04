<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Actions\HrmsDisableAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\AppliesHrmsEmployeeTypeTerms;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeActionModals;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeFamilyMembers;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use App\Support\HrmsEmployeeTypeTerms;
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
    use AppliesHrmsEmployeeTypeTerms;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeActionModals;
    use ManagesHrmsEmployeeFamilyMembers;
    use ManagesHrmsEmployeePendingDocuments;
    use ManagesHrmsEmployeeServiceRecords;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.edit-hrms-employee';

    public string $alertType = '';

    public string $alertMessage = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->getRecord()->loadMissing(HrmsEmployeeViewData::relations());

        $this->employeeModulesInline = true;
        $employeeId = (int) $this->getRecord()->getKey();

        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $this->hydrateFamilyMembersFromEmployee($record);
        }

        if ($this->prepareEmployeeActionModal($employeeId)) {
            $this->initializePostingForm();
            $this->initializeServiceRecordsForm();
            $this->initializeExtensionForm();
            $this->initializeTransferForm();
            $this->initializeDeathCaseForm();
            $this->initializeDisciplinaryForm();
            $this->initializeDeputationForm();
            $this->initializeEducationForm();
            $this->initializeTrainingForm();
            $this->initializeDocumentsForm();
            $this->initializeHouseRequisitionForm();
            $this->initializeMedicalReimbursementForm();

            // Keep forms hydrated but do not open the list-style action modal overlay.
            $this->activeEmployeeActionModal = null;
        }
    }

    public function openEmployeeModuleAction(string $action): void
    {
        $employeeId = (int) $this->getRecord()->getKey();

        if (! $this->prepareEmployeeActionModal($employeeId)) {
            if (filled($this->alertMessage)) {
                Notification::make()
                    ->danger()
                    ->title($this->alertMessage)
                    ->send();
            }

            return;
        }

        $this->selectEmployeeMoreAction($action);
    }

    public function refreshEmployeeModulesAfterAction(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        $record->unsetRelations();
        $record->load(HrmsEmployeeViewData::relations());
    }

    public function clearAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDisableAction::make()
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsEmployeeResource::disableSuccessNotification($action->getRecord())
                )
                ->after(function (HrmsEmployee $record): void {
                    app(HrmsEmployeeNotificationService::class)->notifyActivity(
                        $record,
                        HrmsEmailActivityType::STATUS_CHANGED,
                        [['label' => 'Status', 'value' => 'Inactive']],
                        'Your HRMS employee profile has been marked as <strong>inactive</strong>.',
                    );
                })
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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['maritalStatus'] = match ($data['maritalStatus'] ?? null) {
            'yes' => 'married',
            'no' => 'single',
            default => $data['maritalStatus'] ?? null,
        };

        if (filled($data['spouseDepartment'] ?? null) && filled($data['spouseCity'] ?? null)) {
            $data['spouseDepartment'] = trim((string) $data['spouseDepartment']).', '.trim((string) $data['spouseCity']);
        }

        // Keep dropdown state types aligned with option keys so create-time selections stay selected.
        foreach ([
            'employeeTypeId',
            'quotaId',
            'domicileProvinceId',
            'domicileDistrictId',
            'initialDeputationPeriodYears',
            'initialContractPeriodMonths',
            'resourcePersonTermDays',
        ] as $intKey) {
            if (array_key_exists($intKey, $data) && filled($data[$intKey])) {
                $data[$intKey] = (int) $data[$intKey];
            }
        }

        foreach (['designationId', 'projectId'] as $stringIdKey) {
            if (array_key_exists($stringIdKey, $data) && filled($data[$stringIdKey])) {
                $data[$stringIdKey] = (string) $data[$stringIdKey];
            }
        }

        foreach ([
            'maritalStatus',
            'spouseInService',
            'dualNationality',
            'gender',
            'bloodGroup',
            'contractScheme',
            'firstTimePostingInNavttc',
            'deputationTermNumber',
        ] as $stringKey) {
            if (array_key_exists($stringKey, $data) && $data[$stringKey] !== null && $data[$stringKey] !== '') {
                $data[$stringKey] = (string) $data[$stringKey];
            }
        }

        $data['roleLevelCode'] = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);
        $data = NavttcHqHierarchyMapper::fillOfficeScopeKeys($data);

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
            $terms = HrmsEmployeeTypeTerms::resolveForEmployee($this->record);
            if (filled($terms['duration'])) {
                $data['duration'] = $terms['duration'];
            }
            if (filled($terms['dateOfRetirement'])) {
                $data['dateOfRetirement'] = $terms['dateOfRetirement'];
            }
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
            && ! filled($data['projectId'] ?? null)) {
            $data['projectId'] = HrmsEmployeeForm::shortTermProjectId();
        }

        // Hydrate form-only term inputs from joining + current end date.
        if (
            HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && filled($data['joiningDate'] ?? null)
            && filled($data['dateOfRetirement'] ?? null)
        ) {
            try {
                $joining = \Carbon\Carbon::parse((string) $data['joiningDate'])->startOfDay();
                $end = \Carbon\Carbon::parse((string) $data['dateOfRetirement'])->startOfDay();
                $months = (int) $joining->diffInMonths($end);
                if ($months > 0) {
                    $data['initialContractPeriodMonths'] = $months;
                }
                $data['contractInitialExpiryDate'] = $end->toDateString();
            } catch (\Throwable) {
                // leave empty
            }
        }

        if (
            (
                HrmsEmployeeForm::isResourcePersonEmploymentType($data['employeeTypeId'] ?? null)
                || HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)
            )
            && filled($data['joiningDate'] ?? null)
            && filled($data['dateOfRetirement'] ?? null)
        ) {
            try {
                $joining = \Carbon\Carbon::parse((string) $data['joiningDate'])->startOfDay();
                $end = \Carbon\Carbon::parse((string) $data['dateOfRetirement'])->startOfDay();
                $days = (int) $joining->diffInDays($end);
                if ($days > 0) {
                    $data['resourcePersonTermDays'] = $days;
                }
                $data['resourcePersonExpiryDate'] = $end->toDateString();
            } catch (\Throwable) {
                // leave empty
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status ?? 'active';
        $data['isActive'] = (bool) $this->record->isActive;
        $data['uid'] = $this->record->uid;
        unset($data['pendingDocuments']);

        if (! HrmsAdPortalAccess::canManageEmployeeTypeId($data['employeeTypeId'] ?? null)) {
            abort(403, __('You cannot assign this employment type.'));
        }

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto(
            $data['profilePhoto'] ?? null,
            $this->record->profilePhoto,
        );

        $data['spouseCity'] = null;

        unset($data['typeOfEmployment']);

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

        if (! HrmsEmployeeForm::isContractEmploymentType($data['employeeTypeId'] ?? null)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            $data['projectId'] = null;
        } elseif (HrmsEmployeeForm::isShortTermEmploymentType($data['employeeTypeId'] ?? null)) {
            $data['contractScheme'] = null;
            // Keep selected Short Term project.
        } elseif (($data['contractScheme'] ?? null) === 'spps') {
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
                $data['designationId'] = HrmsEmployeeForm::resourcePersonDesignationId();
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

        $data = HrmsEmployeeForm::applyReportingManagerToFormData(
            $data,
            $this->record instanceof HrmsEmployee ? (int) $this->record->getKey() : null,
        );

        if (filled($data['roleLevelCode'] ?? null) && NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
        } elseif (filled($data['roleLevelCode'] ?? null)) {
            HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);
            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);
            $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        // Preserve current end date on edit (extensions update it via Actions → Extension).
        $existingEnd = $this->record instanceof HrmsEmployee
            ? $this->record->dateOfRetirement?->toDateString()
            : null;

        $data = HrmsEmployeeForm::stripVirtualFormFields($this->applyEmployeeTypeTerms($data));

        if (filled($existingEnd)) {
            $data['dateOfRetirement'] = $existingEnd;
        }

        return $data;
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
                    $this->addError('navttcWing', $message);

                    return;
                }
            } else {
                $placement = [
                    'orgHeadId' => $this->data['orgHeadId'] ?? null,
                    'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                    'orgWingId' => $this->data['orgWingId'] ?? null,
                    'orgSectionId' => $this->data['orgSectionId'] ?? null,
                    'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
                    'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
                ];

                $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                    $placement,
                    $roleCode,
                    $officeScope,
                );

                if ($message) {
                    $this->addError('orgWingId', $message);

                    return;
                }
            }

            $mapped = NavttcHqHierarchyMapper::applyToEmployeeData($this->data);

            if (! filled($mapped['designationId'] ?? null)) {
                $this->addError(
                    HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null) ? 'navttcWing' : 'orgWingId',
                    'Could not resolve the designation for the selected post. Sync the organogram and designation catalog.',
                );
            }

            return;
        }

        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
            'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];

        $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
            $placement,
            $roleCode,
            $officeScope,
        );
        if ($message) {
            $this->addError('orgWingId', $message);
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        $this->resetErrorBag();
        $this->validateFamilyMembers();
        if ($this->getErrorBag()->isNotEmpty()) {
            Notification::make()
                ->warning()
                ->title(__('Employee saved, but family members need correction. Please review Family Tree.'))
                ->send();

            return;
        }

        $this->syncFamilyMembersForEmployee($record);
        $this->hydrateFamilyMembersFromEmployee($record->load('familyMembers'));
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
        $plural = $resource::getPluralModelLabel() ?? 'Employee';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee'),
        ];
    }
}
