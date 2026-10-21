<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\InteractsWithHrmsOrgAssistantDirectorDesignation;
use App\Filament\Resources\HrmsOrgUnits\Concerns\InteractsWithHrmsOrgDeputyDirectorDesignation;
use App\Filament\Resources\HrmsOrgUnits\Concerns\InteractsWithHrmsOrgDirectorDesignation;
use App\Filament\Resources\HrmsOrgUnits\Concerns\InteractsWithHrmsOrgHeadDesignation;
use App\Filament\Resources\HrmsOrgUnits\Concerns\InteractsWithHrmsOrgWingDesignation;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Filament\Resources\HrmsOrgUnits\Schemas\HrmsOrgUnitForm;
use App\Models\HrmsOrgUnit;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\HrmsAssistantDirectorSeatCapacity;
use App\Support\HrmsDeputyDirectorSeatCapacity;
use App\Support\HrmsDirectorSeatCapacity;
use App\Support\HrmsHeadSeatCapacity;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPageAlert;
use App\Support\HrmsWingSeatCapacity;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsOrgUnit extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsOrgAssistantDirectorDesignation;
    use InteractsWithHrmsOrgDeputyDirectorDesignation;
    use InteractsWithHrmsOrgDirectorDesignation;
    use InteractsWithHrmsOrgHeadDesignation;
    use InteractsWithHrmsOrgWingDesignation;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.orgunits.create-hrms-org-unit';

    public string $orgLevel = HrmsOrganogram::LEVEL_WING;

    public function mount(): void
    {
        /** @var class-string<HrmsOrgUnitResource> $resourceClass */
        $resourceClass = static::getResource();
        $this->orgLevel = $resourceClass::organogramLevel();

        if (HrmsOrganogram::isNestedLevel($this->orgLevel)) {
            HrmsOrganogram::assertNestedParentScope($this->orgLevel);
        }

        if (! HrmsOrganogram::canCreateAtLevel($this->orgLevel)) {
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(
                $this->orgLevel,
                HrmsOrganogram::routeParametersFromRequest()
            ));

            return;
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_HEAD
            && ! HrmsHeadSeatCapacity::hasAnyCreatableSeat()) {
            HrmsPageAlert::error(__(
                'No Head seats available. Add Sanctioned Strength for a Regular designation with org type Head first.'
            ));
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_HEAD));

            return;
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING
            && ! HrmsWingSeatCapacity::hasAnyCreatableSeat()) {
            HrmsPageAlert::error(__(
                'No Wing seats available. Add Sanctioned Strength for a Regular designation with org type Director General (Wing) first.'
            ));
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_WING));

            return;
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SECTION
            && ! HrmsDirectorSeatCapacity::hasAnyCreatableSeat()) {
            HrmsPageAlert::error(__(
                'No Director seats available. Add Sanctioned Strength for a Regular designation with org type Director first.'
            ));
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_SECTION));

            return;
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1
            && ! HrmsDeputyDirectorSeatCapacity::hasAnyCreatableSeat()) {
            HrmsPageAlert::error(__(
                'No Deputy Director seats available. Add Sanctioned Strength for a Regular designation with org type Deputy Director first.'
            ));
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1));

            return;
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2
            && ! HrmsAssistantDirectorSeatCapacity::hasAnyCreatableSeat()) {
            HrmsPageAlert::error(__(
                'No Assistant Director seats available. Add Sanctioned Strength for a Regular designation with org type Assistant Director first.'
            ));
            $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2));

            return;
        }

        parent::mount();

        // Ensure Head exists (and regional/sub mirrors) before wing-style create forms.
        if (in_array($this->orgLevel, [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            $this->redirectIfMissingHead();
            $this->ensureRegionalSubMirrorForWingPicker();
        }

        $this->data['parentId'] = $this->data['parentId'] ?? null;
        $this->data['branchParentId'] = $this->data['branchParentId'] ?? null;
        $this->data['branchRegionalOfficeId'] = $this->data['branchRegionalOfficeId'] ?? null;
        $this->data['cascadeWingId'] = $this->data['cascadeWingId'] ?? null;
        $this->data['cascadeSectionId'] = $this->data['cascadeSectionId'] ?? null;
        $this->data['designationId'] = $this->data['designationId'] ?? null;
        $this->data['departmentId'] = $this->data['departmentId'] ?? null;

        // Wings / Directors / DD / AD / Sub Office create: leave Status empty so placeholder shows ("Select Status").
        // Wings / Directors / DD / AD also leave Office type empty ("Select Office type").
        if (in_array($this->orgLevel, [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            $this->data['officeScope'] = null;
            $this->data['status'] = null;
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $this->data['officeScope'] = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
            $this->data['status'] = null;
        } else {
            $this->data['officeScope'] = $this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
            $this->data['status'] = $this->data['status'] ?? 'active';
        }
    }

    public function updatedDataOfficeScope(?string $value): void
    {
        $this->data['parentId'] = null;
        $this->data['branchParentId'] = null;
        $this->data['branchRegionalOfficeId'] = null;
        $this->data['cascadeWingId'] = null;
        $this->data['cascadeSectionId'] = null;
    }

    public function updatedDataBranchParentId(): void
    {
        $this->data['parentId'] = null;
        $this->data['cascadeWingId'] = null;
        $this->data['cascadeSectionId'] = null;
    }

    public function updatedDataBranchRegionalOfficeId(): void
    {
        $this->data['parentId'] = null;
    }

    public function updatedDataCascadeWingId(): void
    {
        $this->data['parentId'] = null;
        $this->data['cascadeSectionId'] = null;
    }

    public function updatedDataCascadeSectionId(): void
    {
        $this->data['parentId'] = null;
    }

    public function form(Schema $schema): Schema
    {
        return HrmsOrgUnitForm::configure($schema, $this->orgLevel);
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * Required fields for Alpine "Missing:" line (registration_sys form-action-row pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        $level = $this->orgLevel;
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? 'Unit';

        $fields = [
            'name' => $singular.' name',
            'status' => 'Status',
        ];

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            return [
                'designationId' => 'Designation',
                'departmentId' => 'Department',
                'status' => 'Status',
            ];
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $fields = [
                'designationId' => 'Designation',
                'departmentId' => 'Department',
                'officeScope' => 'Office type',
                'status' => 'Status',
            ];
            if (HrmsOfficeScope::isRegionalAndSubUi((string) ($this->data['officeScope'] ?? ''))) {
                $fields['parentId'] = HrmsOfficeScope::wingBranchParentLabelForUiScope(
                    (string) ($this->data['officeScope'] ?? '')
                );
            }

            return $fields;
        }

        if ($level === HrmsOrganogram::LEVEL_SECTION) {
            $fields = [
                'designationId' => 'Designation',
                'departmentId' => 'Department',
                'officeScope' => 'Office type',
                'status' => 'Status',
            ];
            if (HrmsOfficeScope::isRegionalAndSubUi((string) ($this->data['officeScope'] ?? ''))) {
                $fields['branchParentId'] = HrmsOfficeScope::wingBranchParentLabelForUiScope(
                    (string) ($this->data['officeScope'] ?? '')
                );
            }
            $fields['parentId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] ?? 'Wing';

            return $fields;
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $fields = [
                'designationId' => 'Designation',
                'departmentId' => 'Department',
                'officeScope' => 'Office type',
                'status' => 'Status',
            ];
            if (HrmsOfficeScope::isRegionalAndSubUi((string) ($this->data['officeScope'] ?? ''))) {
                $fields['branchParentId'] = HrmsOfficeScope::wingBranchParentLabelForUiScope(
                    (string) ($this->data['officeScope'] ?? '')
                );
            }
            $fields['cascadeWingId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] ?? 'Wing';
            $fields['parentId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION] ?? 'Director';

            return $fields;
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $fields = [
                'designationId' => 'Designation',
                'departmentId' => 'Department',
                'officeScope' => 'Office type',
                'status' => 'Status',
            ];
            if (HrmsOfficeScope::isRegionalAndSubUi((string) ($this->data['officeScope'] ?? ''))) {
                $fields['branchParentId'] = HrmsOfficeScope::wingBranchParentLabelForUiScope(
                    (string) ($this->data['officeScope'] ?? '')
                );
            }
            $fields['cascadeWingId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] ?? 'Wing';
            $fields['cascadeSectionId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION] ?? 'Director';
            $fields['parentId'] = HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? 'Deputy Director';

            return $fields;
        }

        if (HrmsOrganogram::usesOfficeScope($level)) {
            $fields['officeScope'] = 'Office type';
        }

        if (HrmsOrganogram::requiresParentPicker($level)
            && ! in_array($level, [
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
            ], true)) {
            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            $fields['parentId'] = $parentLevel
                ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? 'Parent')
                : 'Parent';
        }

        return $fields;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public function updatedDataName(?string $value): void
    {
        // Name is the display key; externalId is assigned on save from the name.
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['level'] = $this->orgLevel;
        $data['status'] = in_array($this->data['status'] ?? '', ['active', 'inactive'], true)
            ? $this->data['status']
            : 'active';
        $data['isFixed'] = false;
        $data['name'] = trim((string) ($this->data['name'] ?? $data['name'] ?? ''));
        $data['externalId'] = HrmsOrganogram::uniqueExternalIdForLevel($this->orgLevel, (string) $data['name']);

        if ($this->orgLevel === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $data['parentId'] = HrmsOrganogram::headUnit()?->id;
            $data['officeScope'] = null;
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
            $data['officeScope'] = null;
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $parentId = filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : null;
            $scope = HrmsOfficeScope::resolveWingStoredScope($uiScope, $parentId);
            $data['officeScope'] = $scope;
            $data['parentId'] = $this->resolveWingParentId($scope, $parentId);
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SECTION) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
        } else {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : null;
            $data['officeScope'] = $this->resolveInheritedOfficeScope($data['parentId']);
        }

        $data['sortOrder'] = (int) (HrmsOrgUnit::query()
            ->where('level', $this->orgLevel)
            ->max('sortOrder') ?? 0) + 1;

        return HrmsOfficeScope::syncOfficeIdOnPayload($data);
    }

    protected function afterCreate(): void
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        app(HrmsOrganogramTierSync::class)->syncOrgUnit($record);
        $this->syncHeadDesignationIdToTier();
        $this->syncWingDesignationIdToTier();
        $this->syncDirectorDesignationIdToTier();
        $this->syncDeputyDirectorDesignationIdToTier();
        $this->syncAssistantDirectorDesignationIdToTier();

        $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->orgLevel] ?? 'Unit';
        HrmsPageAlert::success(__($label.' created successfully.'));
    }

    protected function beforeValidate(): void
    {
        $this->applyHeadDepartmentNameFromForm();
        $this->applyWingDepartmentNameFromForm();
        $this->applyDirectorDepartmentNameFromForm();
        $this->applyDeputyDirectorDepartmentNameFromForm();
        $this->applyAssistantDirectorDepartmentNameFromForm();

        $rules = [
            'data.name' => ['required', 'string', 'max:150'],
            'data.status' => ['required', Rule::in(['active', 'inactive'])],
        ];

        $rules = array_merge(
            $rules,
            $this->headDesignationValidationRules(),
            $this->wingDesignationValidationRules(),
            $this->directorDesignationValidationRules(),
            $this->deputyDirectorDesignationValidationRules(),
            $this->assistantDirectorDesignationValidationRules(),
        );

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $wingScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($wingScope)) {
                $rules['data.parentId'] = $this->wingBranchParentValidationRules($wingScope);
            }
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SECTION) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $sectionScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($sectionScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($sectionScope);
            }
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $ddScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($ddScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($ddScope);
            }
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.cascadeSectionId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $adScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($adScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($adScope);
            }
        } elseif (HrmsOrganogram::usesOfficeScope($this->orgLevel)) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::values())];
        }

        if ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
        }

        if (HrmsOrganogram::parentLevelFor($this->orgLevel)
            && ! in_array($this->orgLevel, [
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                HrmsOrganogram::LEVEL_SUB_OFFICE,
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
            ], true)) {
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
        }

        $this->validate($rules);
        $this->assertHeadDesignationWithinSanctionedStrength();
        $this->assertWingDesignationWithinSanctionedStrength();
        $this->assertDirectorDesignationWithinSanctionedStrength();
        $this->assertDeputyDirectorDesignationWithinSanctionedStrength();
        $this->assertAssistantDirectorDesignationWithinSanctionedStrength();
    }

    protected function getRedirectUrl(): string
    {
        return HrmsOrgUnitResource::listUrlForLevel(
            $this->orgLevel,
            HrmsOrganogram::routeParametersFromRequest()
        );
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        // Actions are rendered in the custom Blade (Cancel / Save + Missing:).
        return View::make('filament.resources.hrms.orgunits.partials.org-unit-create-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-org-unit-form-footer w-full hidden']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $levelLabel = HrmsOrganogram::LEVEL_LABELS[$this->orgLevel] ?? 'Organogram';
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->orgLevel] ?? 'Unit';
        $listUrl = HrmsOrgUnitResource::listUrlForLevel(
            $this->orgLevel,
            HrmsOrganogram::routeParametersFromRequest()
        );

        return [
            'pageMode' => 'create',
            'sectionLabel' => $levelLabel,
            'pageLabel' => __('Create'),
            'listUrl' => $listUrl,
            'boxTitle' => 'Create '.$singular,
        ];
    }

    private function redirectIfMissingHead(): void
    {
        if (HrmsOrganogram::headUnit()) {
            return;
        }

        HrmsPageAlert::error(__('Seed the organogram before adding wings.'));

        $this->redirect(HrmsOrgUnitResource::listUrlForLevel(HrmsOrganogram::LEVEL_HEAD));
    }

    /**
     * Settings RO/SO CRUD writes tier tables; wing picker needs matching hrms_org_units rows.
     */
    private function ensureRegionalSubMirrorForWingPicker(): void
    {
        if (! HrmsOrganogram::usesTierTables()) {
            return;
        }

        if (! \App\Models\HrmsOrgRegionalOffice::query()->exists()) {
            return;
        }

        $hasMirrorRo = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
            ->exists();

        if ($hasMirrorRo) {
            return;
        }

        app(HrmsOrganogramTierSync::class)->rebuildUnifiedOrgUnits();
    }

    private function normalizeOrganogramOfficeScope(?string $scope): string
    {
        $scope = (string) ($scope ?? HrmsOfficeScope::HEAD_OFFICE);

        return in_array($scope, HrmsOfficeScope::organogramScopeValues(), true)
            ? $scope
            : HrmsOfficeScope::HEAD_OFFICE;
    }

    private function resolveWingParentId(string $scope, ?int $selectedParentId = null): ?int
    {
        if ($scope === HrmsOfficeScope::HEAD_OFFICE || $scope === HrmsOfficeScope::ADMIN_POOL) {
            return HrmsOrganogram::headUnit()?->id;
        }

        return $selectedParentId
            ?? (filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : null);
    }

    /**
     * @return list<string|\Illuminate\Validation\Rules\Exists>
     */
    private function wingBranchParentValidationRules(string $uiScope): array
    {
        $exists = Rule::exists('hrms_org_units', 'id');
        $expectedLevel = HrmsOfficeScope::expectedBranchParentLevel($uiScope);
        if ($expectedLevel) {
            $exists = $exists->where('level', $expectedLevel);
        }

        return ['required', 'integer', $exists];
    }

    private function resolveInheritedOfficeScope(?int $parentId): string
    {
        if (HrmsOrganogram::usesOfficeScope($this->orgLevel)) {
            $scope = $this->data['officeScope'] ?? null;
            if (filled($scope)) {
                return (string) $scope;
            }
        }

        if (! $parentId) {
            return HrmsOfficeScope::HEAD_OFFICE;
        }

        $parent = HrmsOrgUnit::query()->find($parentId);

        return $parent?->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;
    }
}
