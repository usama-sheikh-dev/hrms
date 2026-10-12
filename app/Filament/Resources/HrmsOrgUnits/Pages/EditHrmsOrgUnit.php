<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Actions\HrmsDeleteAction;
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
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPageAlert;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsOrgUnit extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsOrgAssistantDirectorDesignation;
    use InteractsWithHrmsOrgDeputyDirectorDesignation;
    use InteractsWithHrmsOrgDirectorDesignation;
    use InteractsWithHrmsOrgHeadDesignation;
    use InteractsWithHrmsOrgWingDesignation;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsOrgUnit $unit */
        $unit = $this->getRecord();
        /** @var class-string<HrmsOrgUnitResource> $resourceClass */
        $resourceClass = static::getResource();

        if ($unit->level !== $resourceClass::organogramLevel()) {
            abort(404);
        }

        if (HrmsOrganogram::isNestedLevel($unit->level)) {
            HrmsOrganogram::assertRecordMatchesNestedRoute($unit);
        }

        $this->data['status'] = in_array($unit->status ?? '', ['active', 'inactive'], true)
            ? $unit->status
            : 'active';
        if (in_array($unit->level, [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            $storedScope = $this->normalizeOrganogramOfficeScope($unit->officeScope);
            $this->data['officeScope'] = in_array($unit->level, [
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
            ], true)
                ? HrmsOfficeScope::wingUiScopeFromStored($storedScope)
                : $storedScope;
        } else {
            $this->data['officeScope'] = $unit->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;
        }
        $this->data['branchParentId'] = null;
        if ($unit->level === HrmsOrganogram::LEVEL_SECTION && $unit->parentId) {
            $wing = HrmsOrgUnit::query()->find($unit->parentId);
            if ($wing && in_array($wing->officeScope, [
                HrmsOfficeScope::REGIONAL_OFFICE,
                HrmsOfficeScope::SUB_OFFICE,
            ], true)) {
                $this->data['branchParentId'] = $wing->parentId;
            }
        }
        if ($unit->level === HrmsOrganogram::LEVEL_SUB_OFFICE && $unit->parentId) {
            $this->data['branchRegionalOfficeId'] = $unit->parentId;
        }
        if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_1 && $unit->parentId) {
            $section = HrmsOrgUnit::query()->find($unit->parentId);
            $this->data['cascadeWingId'] = $section?->parentId;
            if ($section?->parentId) {
                $wing = HrmsOrgUnit::query()->find($section->parentId);
                if ($wing && in_array($wing->officeScope, [
                    HrmsOfficeScope::REGIONAL_OFFICE,
                    HrmsOfficeScope::SUB_OFFICE,
                ], true)) {
                    $this->data['branchParentId'] = $wing->parentId;
                }
            }
        }
        if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_2 && $unit->parentId) {
            $deputyDirector = HrmsOrgUnit::query()->find($unit->parentId);
            $this->data['cascadeSectionId'] = $deputyDirector?->parentId;
            $section = filled($deputyDirector?->parentId)
                ? HrmsOrgUnit::query()->find($deputyDirector->parentId)
                : null;
            $this->data['cascadeWingId'] = $section?->parentId;
            if ($section?->parentId) {
                $wing = HrmsOrgUnit::query()->find($section->parentId);
                if ($wing && in_array($wing->officeScope, [
                    HrmsOfficeScope::REGIONAL_OFFICE,
                    HrmsOfficeScope::SUB_OFFICE,
                ], true)) {
                    $this->data['branchParentId'] = $wing->parentId;
                }
            }
        }

        $this->hydrateHeadDesignationFormData();
        $this->hydrateWingDesignationFormData();
        $this->hydrateDirectorDesignationFormData();
        $this->hydrateDeputyDirectorDesignationFormData();
        $this->hydrateAssistantDirectorDesignationFormData();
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

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.orgunits.edit-hrms-org-unit';

    public function form(Schema $schema): Schema
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        return HrmsOrgUnitForm::configure($schema, $record->level);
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
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        $level = $record->level;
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

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalDescription('This marks the unit as inactive. Units with active children cannot be removed.')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    HrmsOrgUnitResource::flashDeleteSuccess($this->getRecord());
                })
                ->visible(fn (): bool => HrmsOrgUnitResource::canDelete($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        $data['name'] = $this->data['name'] ?? $data['name'] ?? '';

        if ($record->level === HrmsOrganogram::LEVEL_WING) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $parentId = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : (filled($record->parentId) ? (int) $record->parentId : null);
            $scope = HrmsOfficeScope::resolveWingStoredScope($uiScope, $parentId);
            $data['officeScope'] = $scope;
            $data['parentId'] = $this->resolveWingParentId($scope, $record->parentId);
        } elseif ($record->level === HrmsOrganogram::LEVEL_SECTION) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            $branchId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
            $data['officeScope'] = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchId);
        } elseif ($record->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $data['parentId'] = HrmsOrganogram::headUnit()?->id;
            $data['officeScope'] = null;
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
            $data['officeScope'] = null;
        } elseif ($record->level !== HrmsOrganogram::LEVEL_WING && HrmsOrganogram::parentLevelFor($record->level)) {
            $data['parentId'] = filled($this->data['parentId'] ?? null)
                ? (int) $this->data['parentId']
                : $record->parentId;
            if (HrmsOrganogram::usesOfficeScope($record->level)) {
                $data['officeScope'] = $this->data['officeScope'] ?? $record->officeScope;
            }
        }

        $data['status'] = in_array($this->data['status'] ?? '', ['active', 'inactive'], true)
            ? $this->data['status']
            : ($record->status ?? 'active');

        return HrmsOfficeScope::syncOfficeIdOnPayload($data);
    }

    protected function afterSave(): void
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        app(HrmsOrganogramTierSync::class)->syncOrgUnit($record->fresh());
        $this->syncHeadDesignationIdToTier();
        $this->syncWingDesignationIdToTier();
        $this->syncDirectorDesignationIdToTier();
        $this->syncDeputyDirectorDesignationIdToTier();
        $this->syncAssistantDirectorDesignationIdToTier();

        $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$record->level] ?? 'Unit';
        HrmsPageAlert::success(__($label.' updated successfully.'));
    }

    protected function beforeValidate(): void
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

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

        if ($record->level === HrmsOrganogram::LEVEL_WING) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $wingScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($wingScope)) {
                $rules['data.parentId'] = $this->wingBranchParentValidationRules($wingScope);
            }
        } elseif ($record->level === HrmsOrganogram::LEVEL_SECTION) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $sectionScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($sectionScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($sectionScope);
            }
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $ddScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($ddScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($ddScope);
            }
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.cascadeSectionId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
            $adScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($adScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($adScope);
            }
        } elseif (HrmsOrganogram::usesOfficeScope($record->level)) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::values())];
        }

        if ($record->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_units,id'];
        }

        if (HrmsOrganogram::parentLevelFor($record->level)
            && ! in_array($record->level, [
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

        if (($this->data['status'] ?? '') === 'inactive' && $record->hasActiveChildren()) {
            $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$record->level] ?? 'Unit';

            throw \Illuminate\Validation\ValidationException::withMessages([
                'data.status' => [__("This :unit has mappings under it, so its status cannot be changed to Inactive.", ['unit' => $label])],
            ]);
        }
    }

    protected function getRedirectUrl(): ?string
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();

        return HrmsOrgUnitResource::listUrlForLevel(
            $record->level,
            HrmsOrganogram::routeParametersForRecord($record)
        );
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        // Actions are rendered in the custom Blade (Cancel / Update + Missing:).
        return View::make('filament.resources.hrms.orgunits.partials.org-unit-edit-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-org-unit-form-footer w-full hidden']);
    }

    private function normalizeOrganogramOfficeScope(?string $scope): string
    {
        $scope = (string) ($scope ?? HrmsOfficeScope::HEAD_OFFICE);

        return in_array($scope, HrmsOfficeScope::organogramScopeValues(), true)
            ? $scope
            : HrmsOfficeScope::HEAD_OFFICE;
    }

    private function resolveWingParentId(string $scope, mixed $fallbackParentId = null): ?int
    {
        if ($scope === HrmsOfficeScope::HEAD_OFFICE || $scope === HrmsOfficeScope::ADMIN_POOL) {
            return HrmsOrganogram::headUnit()?->id;
        }

        if (filled($this->data['parentId'] ?? null)) {
            return (int) $this->data['parentId'];
        }

        return filled($fallbackParentId) ? (int) $fallbackParentId : null;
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

    protected function getViewData(): array
    {
        /** @var HrmsOrgUnit $record */
        $record = $this->getRecord();
        $levelLabel = HrmsOrganogram::LEVEL_LABELS[$record->level] ?? 'Organogram';
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$record->level] ?? 'Unit';
        $listUrl = HrmsOrgUnitResource::listUrlForLevel(
            $record->level,
            HrmsOrganogram::routeParametersForRecord($record)
        );
        return [
            'pageMode' => 'edit',
            'sectionLabel' => $levelLabel,
            'pageLabel' => __('Edit'),
            'listUrl' => $listUrl,
            'boxTitle' => 'Edit '.$singular,
        ];
    }
}
