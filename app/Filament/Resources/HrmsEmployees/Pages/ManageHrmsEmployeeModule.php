<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeActionModals;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeDeputationOuts;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeePendingDocuments;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeDisciplinaryRecords;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeMedicalReimbursements;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeTrainings;
use App\Filament\Resources\HrmsEmployees\Concerns\ProvidesHrmsEmployeeModuleRequiredFormFieldsForMissing;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsRouting;
use App\Support\HrmsValidationAttributes;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

/**
 * Dedicated full-page editor for one employee More-action module
 * (header + that section's form only — no accordion of siblings).
 */
class ManageHrmsEmployeeModule extends Page
{
    use InteractsWithHrmsFilamentTheme, InteractsWithRecord {
        // Custom Blade breadcrumb used; keep Filament header crumbs empty (theme).
        InteractsWithHrmsFilamentTheme::getBreadcrumbs insteadof InteractsWithRecord;
    }
    use ManagesHrmsEmployeeActionModals;
    use ManagesHrmsEmployeeDeputationOuts;
    use ManagesHrmsEmployeeDisciplinaryRecords;
    use ManagesHrmsEmployeeMedicalReimbursements;
    use ManagesHrmsEmployeePendingDocuments;
    use ManagesHrmsEmployeeServiceRecords;
    use ManagesHrmsEmployeeTrainings;
    use ProvidesHrmsEmployeeModuleRequiredFormFieldsForMissing;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected string $view = 'filament.resources.hrms.employees.manage-hrms-employee-module';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public string $module = '';

    public string $alertType = '';

    public string $alertMessage = '';

    /**
     * Touch-validation fallback when a module has no form array wire key.
     *
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * @var array<string, bool>
     */
    public array $readyModules = [];

    /**
     * @var array<string, int>
     */
    public array $moduleReloadEpoch = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $cachedModuleViewHeader = null;

    /** House/Medical Director (or other) read-only — show View Records, hide Add form. */
    public bool $employeeModuleViewOnly = false;

    public function mount(int|string $record, string $module): void
    {
        $this->record = $this->resolveRecord($record);
        $this->module = trim($module);

        abort_unless(HrmsEmployeeModuleCatalog::isRoutableModule($this->module), 404);

        /** @var HrmsEmployee $employee */
        $employee = $this->getRecord();
        $employee->loadMissing(['employeeType', ...HrmsEmployeeViewData::headerRelations()]);

        abort_unless(HrmsEmployeeModuleCatalog::isAvailable($this->module, $employee), 403);

        // Dedicated More page: inline UI. Most modules stay create-only (empty form; saves append).
        // Education mirrors Edit: prefill latest record + existingEducations for the same UX.
        $this->employeeModulesInline = true;
        $this->employeeModuleCreateOnly = $this->module !== 'education';
        $this->employeeModuleViewOnly = false;
        $employeeId = (int) $employee->getKey();
        $user = auth()->user();

        // Hospital form is view/print (canView); House/Medical allow view-only (Director) or ESS own.
        if (HrmsEmployeeModuleCatalog::isHospitalRegistration($this->module)) {
            abort_unless(
                HrmsEmployeeResource::canView($employee)
                    || HrmsEmployeeResource::canEdit($employee),
                403
            );
            $this->actionEmployeeId = $employeeId;
            $this->actionEmployeeLabel = trim($employee->full_name);
        } elseif (in_array($this->module, ['house_requisition', 'medical_reimbursement'], true)) {
            abort_unless(HrmsAdPortalAccess::canAccessHouseOrMedicalForEmployee($employee, $user), 403);

            $canManage = $this->module === 'house_requisition'
                ? HrmsAdPortalAccess::canManageHouseRequisition($user)
                : HrmsAdPortalAccess::canManageMedicalReimbursement($user);
            $canView = $this->module === 'house_requisition'
                ? HrmsAdPortalAccess::canViewHouseRequisition($user)
                : HrmsAdPortalAccess::canViewMedicalReimbursement($user);

            abort_unless($canView || $canManage, 403);

            $this->actionEmployeeId = $employeeId;
            $this->actionEmployeeLabel = trim($employee->full_name);
            $this->employeeModuleViewOnly = ! $canManage;
            $this->employeeModuleCreateOnly = true;
        } else {
            abort_unless(HrmsEmployeeResource::canEdit($employee), 403);
            if (! $this->prepareEmployeeActionModal($employeeId)) {
                abort(403);
            }
        }

        $this->hydrateModuleForm($this->module);
        $this->activeEmployeeActionModal = null;

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<int, string>
     */
    public function getPageClasses(): array
    {
        return ['fi-resource-edit-record-page'];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return HrmsValidationAttributes::all();
    }

    public function clearAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function closeAlert(): void
    {
        $this->clearAlert();
    }

    protected function notifyEditToast(string $status, string $title, ?string $body = null, ?int $seconds = null): void
    {
        $type = match ($status) {
            'danger', 'error' => 'error',
            'warning' => 'warning',
            'info' => 'info',
            default => 'success',
        };

        $this->alertType = $type;
        $this->alertMessage = filled($body) ? ($title.': '.$body) : $title;
    }

    public function refreshEmployeeModulesAfterAction(): void
    {
        // Cascade/field sync may have called skipRender earlier in this request.
        $this->ensureComponentWillRender();

        $record = $this->getRecord();
        if (! $record instanceof HrmsEmployee) {
            return;
        }

        $record->unsetRelations();
        $relations = [
            ...HrmsEmployeeViewData::headerRelations(),
            'employeeType',
        ];

        // Eager-load the active module’s records so the create-only View accordion stays fresh.
        $moduleRelations = match ($this->module) {
            'disciplinary' => [
                'disciplinaryActions' => fn ($q) => $q
                    ->with(['penaltyType', 'penalty'])
                    ->orderByDesc('actionDate')
                    ->orderByDesc('id'),
            ],
            'education_training' => [
                'trainings' => fn ($q) => $q->orderByDesc('dateFrom')->orderByDesc('id'),
            ],
            'documents' => [
                'documents' => fn ($q) => $q->orderByDesc('createdAt')->orderByDesc('id'),
            ],
            'service_records' => ['serviceRecords'],
            'posting' => [
                'postings' => fn ($q) => $q->with([
                    'orgHead',
                    'orgRegionalOffice',
                    'orgSubOffice',
                    'orgWing',
                    'orgSection',
                    'orgSubSection1',
                    'orgSubSection2',
                    'designation',
                    'opsDesignation.payScale',
                ]),
                'currentPosting',
            ],
            'deputation' => [
                'deputationOuts' => fn ($q) => $q->orderByDesc('startDate')->orderByDesc('id'),
            ],
            'charges' => [
                'charges' => fn ($q) => $q->with(['chargeType', 'designation']),
            ],
            'promotion' => [
                'promotions' => fn ($q) => $q->orderByDesc('promotionDate')->orderByDesc('id'),
                'designation.payScale',
                'currentPosting',
                'charges.chargeType',
                'extensions',
                'deathCases',
            ],
            'time_scale' => [
                'timeScales' => fn ($q) => $q->orderByDesc('effectiveDate')->orderByDesc('id'),
                'designation.payScale',
                'timeScalePayScale',
                'currentPosting',
                'deathCases',
            ],
            'death_case' => [
                'deathCases' => fn ($q) => $q->with('deathCause')->orderByDesc('dateOfDeath')->orderByDesc('id'),
            ],
            'medical_reimbursement' => [
                'medicalReimbursements' => fn ($q) => $q->orderByDesc('dateOfLatter')->orderByDesc('id'),
            ],
            'house_requisition' => [
                'houseRequisitions' => fn ($q) => $q->orderByDesc('id'),
            ],
            default => [],
        };

        $record->load(array_merge($relations, $moduleRelations));
        $this->cachedModuleViewHeader = null;

        if ($this->module !== '') {
            $this->hydrateModuleForm($this->module);
            $this->activeEmployeeActionModal = null;
        }
    }

    protected function hydrateModuleForm(string $moduleKey): void
    {
        $employeeId = (int) $this->getRecord()->getKey();
        $this->actionEmployeeId = $employeeId;

        $record = $this->getRecord();
        if ($record instanceof HrmsEmployee) {
            $record->refresh();
            $this->actionEmployeeLabel = trim($record->full_name);
        }

        match ($moduleKey) {
            'posting' => $this->initializePostingForm(),
            'service_records' => $this->initializeServiceRecordsForm(),
            'extension' => $this->initializeExtensionForm(),
            'death_case' => $this->initializeDeathCaseForm(),
            'disciplinary' => $this->initializeDisciplinaryForm(),
            'deputation' => $this->initializeDeputationForm(),
            'education' => $this->initializeEducationForm(),
            'education_training' => $this->initializeTrainingForm(),
            'documents' => $this->initializeDocumentsForm(),
            'house_requisition' => $this->initializeHouseRequisitionForm(),
            'medical_reimbursement' => $this->initializeMedicalReimbursementForm(),
            'hospital_registration' => $this->initializeHospitalRegistrationForm(),
            'charges' => $this->initializeChargeForm(),
            'promotion' => $this->initializePromotionForm(),
            'time_scale' => $this->initializeTimeScaleForm(),
            default => null,
        };

        $this->readyModules[$moduleKey] = true;
        $this->moduleReloadEpoch[$moduleKey] = (int) ($this->moduleReloadEpoch[$moduleKey] ?? 0) + 1;
        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;
        $module = (string) ($parameters['module'] ?? request()->route('module') ?? '');
        $user = auth()->user();

        if ($record instanceof HrmsEmployee
            && in_array($module, ['house_requisition', 'medical_reimbursement'], true)) {
            if (! HrmsAdPortalAccess::canAccessHouseOrMedicalForEmployee($record, $user)) {
                return false;
            }

            return $module === 'house_requisition'
                ? HrmsAdPortalAccess::canViewHouseRequisition($user)
                : HrmsAdPortalAccess::canViewMedicalReimbursement($user);
        }

        if (! HrmsEmployeeResource::canViewAny()) {
            return false;
        }

        if ($record instanceof HrmsEmployee) {
            if (HrmsEmployeeModuleCatalog::isHospitalRegistration($module)) {
                return HrmsEmployeeResource::canView($record)
                    || HrmsEmployeeResource::canEdit($record);
            }

            return HrmsEmployeeResource::canEdit($record);
        }

        return HrmsEmployeeResource::canViewAny();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsEmployee $employee */
        $employee = $this->getRecord();
        $resource = static::getResource();
        $moduleMeta = HrmsEmployeeModuleCatalog::definition($this->module) ?? [
            'key' => $this->module,
            'title' => $this->module,
            'description' => '',
            'icon' => 'ri-file-list-line',
            'iconClass' => 'text-slate-600 bg-slate-100',
        ];

        if ($this->cachedModuleViewHeader === null) {
            $employee->loadMissing(HrmsEmployeeViewData::headerRelations());

            $isEss = Hrms::isEssOnlyUser(auth()->user());
            $essHouseUrl = HrmsRouting::pageUrl(HrmsRouting::PAGE_MY_HOUSE_REQUISITION);
            $essMedicalUrl = HrmsRouting::pageUrl(HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT);

            if ($isEss && $this->module === 'house_requisition') {
                $listUrl = $essHouseUrl;
                $moreUrl = $essHouseUrl;
                $moreLabel = __('My house requisition');
            } elseif ($isEss && $this->module === 'medical_reimbursement') {
                $listUrl = $essMedicalUrl;
                $moreUrl = $essMedicalUrl;
                $moreLabel = __('My medical reimbursement');
            } else {
                $listUrl = $resource::getUrl('index');
                $moreUrl = $resource::getUrl('more', ['record' => $employee]);
                $moreLabel = __('More actions');
            }

            // Create-only More module page: Back to hub only (no View / Edit).
            $this->cachedModuleViewHeader = [
                'sectionLabel' => $isEss
                    ? __('Self-service')
                    : ($resource::getPluralModelLabel() ?? 'Employee'),
                'listUrl' => $listUrl,
                'moreUrl' => $moreUrl,
                'moreLabel' => $moreLabel,
                'viewUrl' => null,
                'editUrl' => null,
                'headingName' => HrmsEmployeeViewData::headingName($employee),
                'placementSteps' => HrmsEmployeeViewData::placementSteps($employee),
                'placementPath' => HrmsEmployeeViewData::placementPath($employee),
                'wingLabel' => HrmsEmployeeViewData::wingLabel($employee),
                'upperHierarchyPath' => HrmsEmployeeViewData::upperHierarchyPath($employee),
            ];
        }

        return array_merge($this->cachedModuleViewHeader, [
            'employee' => $employee,
            'moduleKey' => $this->module,
            'moduleTitle' => $moduleMeta['title'],
            'moduleDescription' => $moduleMeta['description'] ?? '',
            'moduleIcon' => $moduleMeta['icon'] ?? 'ri-file-list-line',
            'pageLabel' => $moduleMeta['title'],
            'moduleEpoch' => (int) ($this->moduleReloadEpoch[$this->module] ?? 0),
            'employeeModuleViewOnly' => $this->employeeModuleViewOnly,
        ]);
    }
}
