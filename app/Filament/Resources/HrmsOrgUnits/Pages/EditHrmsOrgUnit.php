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
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrganogramSeatPlacement;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Filament\Resources\HrmsOrgUnits\Schemas\HrmsOrgUnitForm;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class EditHrmsOrgUnit extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsOrgAssistantDirectorDesignation;
    use InteractsWithHrmsOrgDeputyDirectorDesignation;
    use InteractsWithHrmsOrgDirectorDesignation;
    use InteractsWithHrmsOrgHeadDesignation;
    use InteractsWithHrmsOrgWingDesignation;
    use ResolvesHrmsOrganogramSeatPlacement;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Model $unit */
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
            $this->data['officeScope'] = HrmsOfficeScope::wingUiScopeFromStored($storedScope);
        } else {
            $this->data['officeScope'] = $unit->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;
        }
        $this->data['branchParentId'] = null;

        $this->hydrateTierCascadeFormData($unit);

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
        /** @var \Illuminate\Database\Eloquent\Model $record */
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
        /** @var \Illuminate\Database\Eloquent\Model $record */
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
                'departmentId' => 'Section/Portfolio',
                'status' => 'Status',
            ];
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $fields = [
                'designationId' => 'Designation',
                'departmentId' => 'Section/Portfolio',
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
                'departmentId' => 'Section/Portfolio',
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
                'departmentId' => 'Section/Portfolio',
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
                'departmentId' => 'Section/Portfolio',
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
        return $this->buildTierUpdatePayload();
    }

    /**
     * Payload for the tier model being edited (no hrms_org_units columns).
     *
     * @return array<string, mixed>
     */
    protected function buildTierUpdatePayload(): array
    {
        /** @var Model $record */
        $record = $this->getRecord();
        $level = (string) $record->level;
        $status = in_array($this->data['status'] ?? '', ['active', 'inactive'], true)
            ? $this->data['status']
            : ($record->status ?? 'active');
        $name = trim((string) ($this->data['name'] ?? $record->name ?? ''));

        return match ($level) {
            HrmsOrganogram::LEVEL_HEAD => [
                'designationId' => filled($this->data['designationId'] ?? null) ? (int) $this->data['designationId'] : $record->designationId,
                'departmentId' => filled($this->data['departmentId'] ?? null) ? (int) $this->data['departmentId'] : $record->departmentId,
                'status' => $status,
            ],
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => [
                'name' => $name,
                'status' => $status,
            ],
            HrmsOrganogram::LEVEL_SUB_OFFICE => [
                'regionalOfficeId' => filled($this->data['parentId'] ?? null)
                    ? (int) $this->data['parentId']
                    : $record->regionalOfficeId,
                'name' => $name,
                'status' => $status,
            ],
            HrmsOrganogram::LEVEL_WING => $this->buildWingUpdatePayload($status),
            HrmsOrganogram::LEVEL_SECTION => HrmsOfficeScope::syncOfficeIdOnPayload([
                'wingId' => filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : $record->wingId,
                'designationId' => filled($this->data['designationId'] ?? null) ? (int) $this->data['designationId'] : $record->designationId,
                'departmentId' => filled($this->data['departmentId'] ?? null) ? (int) $this->data['departmentId'] : $record->departmentId,
                'officeScope' => HrmsOfficeScope::resolveWingStoredScope(
                    (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE),
                    filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null,
                ),
                'status' => $status,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOfficeScope::syncOfficeIdOnPayload([
                'directorId' => filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : $record->directorId,
                'designationId' => filled($this->data['designationId'] ?? null) ? (int) $this->data['designationId'] : $record->designationId,
                'departmentId' => filled($this->data['departmentId'] ?? null) ? (int) $this->data['departmentId'] : $record->departmentId,
                'officeScope' => HrmsOfficeScope::resolveWingStoredScope(
                    (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE),
                    filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null,
                ),
                'status' => $status,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOfficeScope::syncOfficeIdOnPayload([
                'deputyDirectorId' => filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : $record->deputyDirectorId,
                'designationId' => filled($this->data['designationId'] ?? null) ? (int) $this->data['designationId'] : $record->designationId,
                'departmentId' => filled($this->data['departmentId'] ?? null) ? (int) $this->data['departmentId'] : $record->departmentId,
                'officeScope' => HrmsOfficeScope::resolveWingStoredScope(
                    (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE),
                    filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null,
                ),
                'status' => $status,
            ]),
            default => throw new \RuntimeException('Unsupported organogram level: '.$level),
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildWingUpdatePayload(string $status): array
    {
        /** @var Model $record */
        $record = $this->getRecord();
        $uiScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        $branchTierId = filled($this->data['parentId'] ?? null) ? (int) $this->data['parentId'] : null;
        $scope = HrmsOfficeScope::resolveWingStoredScope($uiScope, $branchTierId);

        $payload = [
            'headId' => null,
            'regionalOfficeId' => null,
            'subOfficeId' => null,
            'designationId' => filled($this->data['designationId'] ?? null) ? (int) $this->data['designationId'] : $record->designationId,
            'departmentId' => filled($this->data['departmentId'] ?? null) ? (int) $this->data['departmentId'] : $record->departmentId,
            'status' => $status,
            'officeScope' => $scope,
        ];

        if ($scope === HrmsOfficeScope::SUB_OFFICE) {
            $payload['subOfficeId'] = $branchTierId;
            $payload['regionalOfficeId'] = $branchTierId
                ? HrmsOrgSubOffice::query()->whereKey($branchTierId)->value('regionalOfficeId')
                : null;
        } elseif ($scope === HrmsOfficeScope::REGIONAL_OFFICE) {
            $payload['regionalOfficeId'] = $branchTierId;
        } else {
            $payload['headId'] = HrmsOrganogram::primaryHead()?->id ?? HrmsOrganogram::headUnitId();
        }

        return HrmsOfficeScope::syncOfficeIdOnPayload($payload);
    }

    protected function afterSave(): void
    {
        /** @var Model $record */
        $record = $this->getRecord();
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
        /** @var Model $record */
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
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_wings,id'];
            $sectionScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($sectionScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($sectionScope);
            }
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_wings,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_directors,id'];
            $ddScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($ddScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($ddScope);
            }
        } elseif ($record->level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::wingCreateScopeValues())];
            $rules['data.cascadeWingId'] = ['required', 'integer', 'exists:hrms_org_wings,id'];
            $rules['data.cascadeSectionId'] = ['required', 'integer', 'exists:hrms_org_directors,id'];
            $rules['data.parentId'] = ['required', 'integer', 'exists:hrms_org_deputy_directors,id'];
            $adScope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
            if (HrmsOfficeScope::isRegionalAndSubUi($adScope)) {
                $rules['data.branchParentId'] = $this->wingBranchParentValidationRules($adScope);
            }
        } elseif (HrmsOrganogram::usesOfficeScope($record->level)) {
            $rules['data.officeScope'] = ['required', Rule::in(HrmsOfficeScope::values())];
        }

        if ($record->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $rules['data.parentId'] = HrmsOfficeScope::wingBranchParentValidationRules(
                HrmsOfficeScope::REGIONAL_OFFICE
            );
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
        /** @var Model $record */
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

    /**
     * Prefill cascade / parent pickers from tier FKs (not hrms_org_units).
     */
    private function hydrateTierCascadeFormData(Model $unit): void
    {
        $level = (string) $unit->level;

        if ($level === HrmsOrganogram::LEVEL_WING
            && HrmsOfficeScope::isRegionalAndSubUi((string) ($this->data['officeScope'] ?? ''))
        ) {
            $this->data['parentId'] = filled($unit->subOfficeId)
                ? (int) $unit->subOfficeId
                : (filled($unit->regionalOfficeId) ? (int) $unit->regionalOfficeId : null);
        }

        if ($level === HrmsOrganogram::LEVEL_SECTION && filled($unit->wingId)) {
            $this->data['parentId'] = (int) $unit->wingId;
            $this->data['branchParentId'] = $this->branchParentIdFromWing(
                HrmsOrgWing::query()->find((int) $unit->wingId)
            );
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE && filled($unit->regionalOfficeId)) {
            $roTierId = (int) $unit->regionalOfficeId;
            $this->data['parentId'] = $roTierId;
            $this->data['branchRegionalOfficeId'] = $roTierId;
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_1 && filled($unit->directorId)) {
            $this->data['parentId'] = (int) $unit->directorId;
            $director = HrmsOrgDirector::query()->find((int) $unit->directorId);
            $this->data['cascadeWingId'] = $director?->wingId ? (int) $director->wingId : null;
            if ($director?->wingId) {
                $this->data['branchParentId'] = $this->branchParentIdFromWing(
                    HrmsOrgWing::query()->find((int) $director->wingId)
                );
            }
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_2 && filled($unit->deputyDirectorId)) {
            $this->data['parentId'] = (int) $unit->deputyDirectorId;
            $deputy = HrmsOrgDeputyDirector::query()->find((int) $unit->deputyDirectorId);
            $this->data['cascadeSectionId'] = $deputy?->directorId ? (int) $deputy->directorId : null;
            $director = filled($deputy?->directorId)
                ? HrmsOrgDirector::query()->find((int) $deputy->directorId)
                : null;
            $this->data['cascadeWingId'] = $director?->wingId ? (int) $director->wingId : null;
            if ($director?->wingId) {
                $this->data['branchParentId'] = $this->branchParentIdFromWing(
                    HrmsOrgWing::query()->find((int) $director->wingId)
                );
            }
        }
    }

    private function branchParentIdFromWing(?HrmsOrgWing $wing): ?int
    {
        if (! $wing) {
            return null;
        }

        if (filled($wing->subOfficeId)) {
            return (int) $wing->subOfficeId;
        }

        if (filled($wing->regionalOfficeId)) {
            return (int) $wing->regionalOfficeId;
        }

        return null;
    }

    /**
     * @return list<string|\Illuminate\Validation\Rules\Exists>
     */
    private function wingBranchParentValidationRules(string $uiScope): array
    {
        return HrmsOfficeScope::wingBranchParentValidationRules($uiScope);
    }

    protected function getViewData(): array
    {
        /** @var Model $record */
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
