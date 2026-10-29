<?php

declare(strict_types=1);

namespace App\Livewire\Hrms;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsProject;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPostingOps;
use App\Support\HrmsReportingOrgPlacement;
use App\Support\HrmsSeatCapacityService;
use App\Support\HrmsSelectOptions;
use Carbon\Carbon;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/**
 * Isolated posting cascade form — same shape as Organization unit forms:
 * small Livewire surface, light updated* hooks, options for ready parents only.
 * Keeps designation/org selects off the heavy EditHrmsEmployee snapshot.
 */
#[Isolate]
class EmployeePostingForm extends Component
{
    /** @var array<string, mixed> */
    #[Modelable]
    public array $postingForm = [];

    public ?int $actionEmployeeId = null;

    /** Always true here so cascade uses skipRender + JS (no full Edit page remorph). */
    public bool $employeeModulesInline = true;

    /** @var array<string, array<int|string, string>> */
    protected array $postingOrgOptionsRequestCache = [];

    /** @var array{id: int|null, code: string|null}|null */
    protected ?array $postingRoleLevelCodeMemo = null;

    /** @var array{id: int|null, model: ?HrmsDesignation}|null */
    protected ?array $postingDesignationMemo = null;

    /** @var array{id: int|null, model: ?HrmsDesignation}|null */
    protected ?array $postingPlacementDesignationMemo = null;

    /** @var array<int|string, string>|null */
    protected ?array $postingDesignationOptionsMemo = null;

    public function updatedPostingFormProjectId(): void
    {
        // Designation is locked to Employment Detail — do not clear on project change.
        $this->forgetPostingDesignationMemo();
        $this->postingDesignationOptionsMemo = null;
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormDesignationId(): void
    {
        $this->forgetPostingDesignationMemo();
        $this->resetPostingOpsFields(keepEnabled: false);
        $this->syncPostingOpsFields();

        // Designation change: reset Place of Posting so placeholder shows (not leftover Head Office).
        $this->postingForm['officeScope'] = '';
        $this->postingForm['orgRegionalOfficeId'] = '';
        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->refreshPostingEmploymentTypeLabel();
        // Office cleared → no org option lists to load; only visibility + labels.
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: [],
        );
    }

    public function updatedPostingFormOpsEnabled(): void
    {
        if (! ($this->postingForm['opsEnabled'] ?? false)) {
            $this->postingForm['opsDesignationId'] = '';
            // Turning OPS off restores NAVTTC designation as placement driver.
            $this->refreshPostingPlacementAfterOpsChange();

            return;
        }

        // OPS on but no OPS designation yet — hierarchy still follows NAVTTC; only sync labels.
        $this->syncPostingOpsFields();
        $this->pushPostingCascadeDomUpdate(
            includeOptions: false,
            includeDesignations: false,
            optionLevels: [],
        );
    }

    public function updatedPostingFormOpsDesignationId(): void
    {
        // OPS Designation drives Place of Posting hierarchy when Own Pay Scale is on.
        $this->refreshPostingPlacementAfterOpsChange();
    }

    public function updatedPostingFormOfficeScope(): void
    {
        $this->postingForm['orgRegionalOfficeId'] = '';
        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgRegionalOfficeId(): void
    {
        $this->postingForm['orgSubOfficeId'] = '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormOrgSubOfficeId(): void
    {
        $subOfficeId = filled($this->postingForm['orgSubOfficeId'] ?? null)
            ? (int) $this->postingForm['orgSubOfficeId']
            : null;
        $this->postingForm['orgRegionalOfficeId'] = $subOfficeId
            ? (string) (HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId) ?? '')
            : '';
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormReportingOrgTypeId(): void
    {
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    public function updatedPostingFormReportingSeatId(): void
    {
        $level = HrmsReportingOrgPlacement::levelForOrgTypeId($this->postingForm['reportingOrgTypeId'] ?? null);
        $seatId = filled($this->postingForm['reportingSeatId'] ?? null)
            ? (int) $this->postingForm['reportingSeatId']
            : null;

        if (! $level || ! $seatId) {
            $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
            $this->skipRender();

            return;
        }

        $applied = HrmsReportingOrgPlacement::applyReportingSeatToData($this->postingForm, $level, $seatId);
        foreach ([
            'roleLevelCode',
            'orgHeadId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
        ] as $key) {
            if (array_key_exists($key, $applied)) {
                $this->postingForm[$key] = filled($applied[$key] ?? null) ? (string) $applied[$key] : '';
            }
        }

        $this->skipRender();
    }

    public function updatedPostingFormOrgWingId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    /**
     * Field is postingForm.directorId (section seat) — must match Livewire updated* naming.
     */
    public function updatedPostingFormDirectorId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    /**
     * Field is postingForm.deputyDirectorId — must match Livewire updated* naming.
     */
    public function updatedPostingFormDeputyDirectorId(): void
    {
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    /**
     * Field is postingForm.assistantDirectorId — must match Livewire updated* naming.
     */
    public function updatedPostingFormAssistantDirectorId(): void
    {
        $this->skipRender();
    }

    public function updatedPostingFormDateFrom(): void
    {
        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(includeOptions: false);
    }

    public function updatedPostingFormDateTo(): void
    {
        $this->recalculatePostingDuration();
        $this->pushPostingCascadeDomUpdate(includeOptions: false);
    }

    public function postingUsesPeriodFields(): bool
    {
        return true;
    }

    public function postingIsAdminPool(): bool
    {
        return HrmsOfficeScope::isAdminPool($this->postingForm['officeScope'] ?? null);
    }

    /**
     * @return list<string>
     */
    protected function postingReadyOptionLevels(): array
    {
        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        if (HrmsOfficeScope::isAdminPool($scope)) {
            return [];
        }

        $ready = [];

        if ($scope === HrmsOfficeScope::REGIONAL_OFFICE) {
            $ready[] = HrmsOrganogram::LEVEL_REGIONAL_OFFICE;
        }

        if ($scope === HrmsOfficeScope::SUB_OFFICE) {
            $ready[] = HrmsOrganogram::LEVEL_SUB_OFFICE;
        }

        if ($this->postingUsesReportingPlacement()) {
            if ($this->postingReportingOfficeReady()) {
                $ready[] = 'reporting_org_type';
                if (filled($this->postingForm['reportingOrgTypeId'] ?? null)) {
                    $ready[] = 'reporting_seat';
                }
            }

            return array_values(array_unique($ready));
        }

        foreach (HrmsEmployeeRoleOrgPlacement::postingCascadeLevelsForRole($this->postingRoleLevelCode()) as $level) {
            if ($this->postingOrgLevelParentReady($level)) {
                $ready[] = $level;
            }
        }

        return array_values(array_unique($ready));
    }

    protected function postingOrgLevelParentReady(string $level): bool
    {
        if ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return true;
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            return $this->postingWingParentId() !== null;
        }

        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentField = $parentLevel
            ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null)
            : null;

        return $parentField !== null && filled($this->postingForm[$parentField] ?? null);
    }

    /**
     * @param  list<string>|null  $optionLevels
     */
    protected function pushPostingCascadeDomUpdate(
        bool $includeOptions = true,
        bool $includeDesignations = false,
        ?array $optionLevels = null,
    ): void {
        $this->postingOrgOptionsRequestCache = [];
        $payload = $this->buildPostingCascadeDomPayload($includeOptions, $includeDesignations, $optionLevels);
        $this->skipRender();
        $this->js(
            'window.hrmsApplyPostingCascade && window.hrmsApplyPostingCascade('
            .json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
            .')'
        );
    }

    /**
     * @param  list<string>|null  $optionLevels
     * @return array<string, mixed>
     */
    protected function buildPostingCascadeDomPayload(
        bool $includeOptions = true,
        bool $includeDesignations = false,
        ?array $optionLevels = null,
    ): array {
        // Empty Place of Posting must stay empty — never default to Head Office or reporting
        // slots stay visible while the dropdown shows "Select Place of Posting".
        $scope = filled($this->postingForm['officeScope'] ?? null)
            ? (string) $this->postingForm['officeScope']
            : '';
        $isAdminPool = $scope !== '' && HrmsOfficeScope::isAdminPool($scope);

        $payload = [
            'employeeTypeName' => (string) ($this->postingForm['employeeTypeName'] ?? ''),
            'duration' => (string) ($this->postingForm['duration'] ?? ''),
            'adminPool' => $isAdminPool,
            'opsAllowed' => $this->postingAllowsOps(),
            'opsPayScaleName' => (string) ($this->postingForm['opsPayScaleName'] ?? ''),
            'opsDesignationId' => filled($this->postingForm['opsDesignationId'] ?? null)
                ? (string) $this->postingForm['opsDesignationId']
                : '',
            'opsDesignations' => HrmsSelectOptions::list($this->postingOpsDesignationOptions()),
        ];

        if (! $includeOptions) {
            return $payload;
        }

        $showRegional = ! $isAdminPool && $scope === HrmsOfficeScope::REGIONAL_OFFICE;
        $showSubOffice = ! $isAdminPool && $scope === HrmsOfficeScope::SUB_OFFICE;

        $shouldLoadOptions = static function (string $level, bool $visible) use ($includeOptions, $optionLevels): bool {
            if (! $includeOptions || ! $visible) {
                return false;
            }

            return $optionLevels === null || in_array($level, $optionLevels, true);
        };

        $levelMeta = function (string $wireModel, string $level, bool $visible, mixed $value) use ($shouldLoadOptions): array {
            $meta = [
                'wireModel' => $wireModel,
                'visible' => $visible,
                // Visible org levels are required (matches postingOrgLevelRequired / server rules).
                'required' => $visible,
                'value' => filled($value) ? (string) $value : '',
            ];

            if ($shouldLoadOptions($level, $visible)) {
                $meta['options'] = HrmsSelectOptions::list($this->postingOrgOptions($level));
            }

            return $meta;
        };

        $payload['designationId'] = filled($this->postingForm['designationId'] ?? null)
            ? (string) $this->postingForm['designationId']
            : '';

        if ($includeDesignations) {
            $payload['designations'] = HrmsSelectOptions::list($this->postingDesignationOptions());
        }

        $usesReporting = $this->postingUsesReportingPlacement();
        $reportingReady = $usesReporting && $this->postingReportingOfficeReady();
        $showReportingOrgType = $reportingReady;
        $showReportingSeat = $reportingReady && filled($this->postingForm['reportingOrgTypeId'] ?? null);

        $payload['reportingPlacement'] = $usesReporting;
        $payload['levels'] = [
            'regional' => $levelMeta(
                'postingForm.orgRegionalOfficeId',
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                $showRegional,
                $this->postingForm['orgRegionalOfficeId'] ?? '',
            ),
            'sub_office' => $levelMeta(
                'postingForm.orgSubOfficeId',
                HrmsOrganogram::LEVEL_SUB_OFFICE,
                $showSubOffice,
                $this->postingForm['orgSubOfficeId'] ?? '',
            ),
            'wing' => $levelMeta(
                'postingForm.orgWingId',
                HrmsOrganogram::LEVEL_WING,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING),
                $this->postingForm['orgWingId'] ?? '',
            ),
            'section' => $levelMeta(
                'postingForm.directorId',
                HrmsOrganogram::LEVEL_SECTION,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION),
                $this->postingForm['directorId'] ?? '',
            ),
            'sub_section_1' => $levelMeta(
                'postingForm.deputyDirectorId',
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1),
                $this->postingForm['deputyDirectorId'] ?? '',
            ),
            'sub_section_2' => $levelMeta(
                'postingForm.assistantDirectorId',
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                ! $isAdminPool && ! $usesReporting && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2),
                $this->postingForm['assistantDirectorId'] ?? '',
            ),
            'reporting_org_type' => [
                'wireModel' => 'postingForm.reportingOrgTypeId',
                'visible' => $showReportingOrgType,
                'required' => $showReportingOrgType,
                'value' => filled($this->postingForm['reportingOrgTypeId'] ?? null)
                    ? (string) $this->postingForm['reportingOrgTypeId']
                    : '',
                'options' => $showReportingOrgType && ($optionLevels === null || in_array('reporting_org_type', $optionLevels, true))
                    ? HrmsSelectOptions::list($this->postingReportingOrgTypeOptions())
                    : null,
            ],
            'reporting_seat' => [
                'wireModel' => 'postingForm.reportingSeatId',
                'visible' => $showReportingSeat,
                'required' => $showReportingSeat,
                'value' => filled($this->postingForm['reportingSeatId'] ?? null)
                    ? (string) $this->postingForm['reportingSeatId']
                    : '',
                'options' => $showReportingSeat && ($optionLevels === null || in_array('reporting_seat', $optionLevels, true))
                    ? HrmsSelectOptions::list($this->postingReportingSeatOptions())
                    : null,
            ],
        ];

        // Drop null options keys so JS treats them as value-only updates.
        foreach (['reporting_org_type', 'reporting_seat'] as $reportingLevel) {
            if (($payload['levels'][$reportingLevel]['options'] ?? null) === null) {
                unset($payload['levels'][$reportingLevel]['options']);
            }
        }

        return $payload;
    }

    /**
     * @return array<int|string, string>
     */
    public function postingOrgOptions(string $level): array
    {
        if (array_key_exists($level, $this->postingOrgOptionsRequestCache)) {
            return $this->postingOrgOptionsRequestCache[$level];
        }

        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->postingWingParentId();
        } elseif (
            $level === HrmsOrganogram::LEVEL_SUB_OFFICE
            && $officeScope === HrmsOfficeScope::SUB_OFFICE
        ) {
            $parentId = null;
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->postingForm[$parentField] ?? null))
                ? (int) $this->postingForm[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->postingRoleLevelCode()),
            $officeScope,
        );

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($this->postingRoleLevelCode());
        if ($targetLevel === $level) {
            // Count every occupant (including this employee) so an occupied seat is not
            // offered as "(1 available)" on Create. Keep the form's current selection
            // labeled "(current)" so a prefilled / same-seat save still displays.
            $retainField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            $retainUnitId = ($retainField && filled($this->postingForm[$retainField] ?? null))
                ? (int) $this->postingForm[$retainField]
                : null;
            $options = HrmsSeatCapacityService::filterVacantOptions(
                $level,
                $options,
                excludeEmployeeId: null,
                retainUnitId: $retainUnitId,
            );
        }

        return $this->postingOrgOptionsRequestCache[$level] = $options;
    }

    public function postingOrgOptionsKey(string $level): string
    {
        $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[HrmsOrganogram::parentLevelFor($level) ?? ''] ?? null;

        return implode(':', [
            $level,
            (string) ($this->postingRoleLevelCode() ?? ''),
            (string) ($this->postingForm['officeScope'] ?? ''),
            (string) ($this->postingForm['designationId'] ?? ''),
            (string) ($this->postingPlacementDesignationId() ?? ''),
            (string) (($this->postingForm['opsEnabled'] ?? false) ? '1' : '0'),
            (string) ($this->postingWingParentId() ?? ''),
            $parentField ? (string) ($this->postingForm[$parentField] ?? '') : '',
        ]);
    }

    protected function forgetPostingDesignationMemo(): void
    {
        $this->postingDesignationMemo = null;
        $this->postingRoleLevelCodeMemo = null;
        $this->postingPlacementDesignationMemo = null;
    }

    /**
     * Designation that drives Place of Posting hierarchy:
     * OPS Designation when Own Pay Scale is on and selected; otherwise Designation in NAVTTC.
     */
    public function postingPlacementDesignationId(): ?int
    {
        if (
            ($this->postingForm['opsEnabled'] ?? false)
            && filled($this->postingForm['opsDesignationId'] ?? null)
        ) {
            return (int) $this->postingForm['opsDesignationId'];
        }

        return filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;
    }

    protected function postingPlacementDesignationModel(): ?HrmsDesignation
    {
        $designationId = $this->postingPlacementDesignationId();

        if (
            $this->postingPlacementDesignationMemo !== null
            && ($this->postingPlacementDesignationMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingPlacementDesignationMemo['model'];
        }

        $model = $designationId
            ? HrmsDesignation::query()->with(['payScale:id,name', 'orgType'])->find($designationId)
            : null;

        $this->postingPlacementDesignationMemo = ['id' => $designationId, 'model' => $model];

        return $model;
    }

    protected function postingDesignationModel(): ?HrmsDesignation
    {
        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        if (
            $this->postingDesignationMemo !== null
            && ($this->postingDesignationMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingDesignationMemo['model'];
        }

        $model = $designationId
            ? HrmsDesignation::query()->with('payScale:id,name')->find($designationId)
            : null;

        $this->postingDesignationMemo = ['id' => $designationId, 'model' => $model];

        return $model;
    }

    public function postingRoleLevelCode(): ?string
    {
        $designationId = $this->postingPlacementDesignationId();

        if (
            $this->postingRoleLevelCodeMemo !== null
            && ($this->postingRoleLevelCodeMemo['id'] ?? null) === $designationId
        ) {
            return $this->postingRoleLevelCodeMemo['code'];
        }

        if ($designationId === null) {
            $this->postingRoleLevelCodeMemo = ['id' => null, 'code' => null];

            return null;
        }

        $code = $this->resolvePostingRoleLevelCode($this->postingPlacementDesignationModel());
        $this->postingRoleLevelCodeMemo = ['id' => $designationId, 'code' => $code];

        return $code;
    }

    public function postingOrgLevelVisible(string $level): bool
    {
        if (! filled($this->postingForm['officeScope'] ?? null)) {
            return false;
        }

        if ($this->postingIsAdminPool()) {
            return false;
        }

        if ($this->postingUsesReportingPlacement()) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->postingRoleLevelCode(), $level);
    }

    public function postingUsesReportingPlacement(): bool
    {
        return HrmsReportingOrgPlacement::usesReportingPlacement(
            $this->postingRoleLevelCode(),
            $this->postingPlacementDesignationId(),
        );
    }

    public function postingReportingOfficeReady(): bool
    {
        return HrmsReportingOrgPlacement::officeSelectionReady(
            is_string($this->postingForm['officeScope'] ?? null) ? $this->postingForm['officeScope'] : null,
            $this->postingForm['orgRegionalOfficeId'] ?? null,
            $this->postingForm['orgSubOfficeId'] ?? null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function postingReportingOrgTypeOptions(): array
    {
        if (! $this->postingUsesReportingPlacement() || ! $this->postingReportingOfficeReady()) {
            return [];
        }

        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::orgTypeOptionsWithOccupiedSeats(
            $scope,
            filled($this->postingForm['orgRegionalOfficeId'] ?? null) ? (int) $this->postingForm['orgRegionalOfficeId'] : null,
            filled($this->postingForm['orgSubOfficeId'] ?? null) ? (int) $this->postingForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function postingReportingSeatOptions(): array
    {
        if (! $this->postingUsesReportingPlacement() || ! $this->postingReportingOfficeReady()) {
            return [];
        }

        $level = HrmsReportingOrgPlacement::levelForOrgTypeId($this->postingForm['reportingOrgTypeId'] ?? null);
        if (! $level) {
            return [];
        }

        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::occupiedSeatOptions(
            $level,
            $scope,
            filled($this->postingForm['orgRegionalOfficeId'] ?? null) ? (int) $this->postingForm['orgRegionalOfficeId'] : null,
            filled($this->postingForm['orgSubOfficeId'] ?? null) ? (int) $this->postingForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    public function postingOrgLevelRequired(string $level): bool
    {
        return $this->postingOrgLevelVisible($level);
    }

    protected function resolvePostingRoleLevelCode(?HrmsDesignation $designation): ?string
    {
        return HrmsDesignationPlacement::roleLevelCodeForDesignation($designation);
    }

    protected function clearPostingOrgFromLevel(string $fromLevel): void
    {
        $clear = false;

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            if ($level === $fromLevel) {
                $clear = true;
            }

            if (! $clear) {
                continue;
            }

            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            if ($field) {
                $this->postingForm[$field] = '';
            }
        }
    }

    /**
     * @return array<int|string, string>
     */
    public function postingDesignationOptions(): array
    {
        if ($this->postingDesignationOptionsMemo !== null) {
            return $this->postingDesignationOptionsMemo;
        }

        $typeId = $this->postingForm['employeeTypeId'] ?? null;
        $usesProject = $this->postingUsesProjectPositions();
        $projectId = $usesProject ? ($this->postingForm['projectId'] ?? null) : null;

        $options = HrmsDesignation::selectOptionsForEmployeeType(
            $typeId,
            $projectId,
            withoutProject: ! $usesProject,
        );

        $selectedId = $this->postingForm['designationId'] ?? null;
        if (filled($selectedId) && ! array_key_exists((int) $selectedId, $options) && ! array_key_exists((string) $selectedId, $options)) {
            $selected = HrmsDesignation::query()->find((int) $selectedId);
            if ($selected) {
                $options[(string) $selected->id] = (string) $selected->name;
            }
        }

        return $this->postingDesignationOptionsMemo = $options;
    }

    public function postingDurationUsesMonths(): bool
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        return HrmsEmployeeForm::isRegularEmploymentType($typeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    }

    public function postingDurationUnitLabel(): string
    {
        return $this->postingDurationUsesMonths() ? __('Duration') : __('Duration (days)');
    }

    public function postingUsesProjectPositions(): bool
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        return HrmsEmployeeForm::usesProjectDesignations($typeId);
    }

    /**
     * @return array<int|string, string>
     */
    public function postingProjectOptions(): array
    {
        $typeId = $this->postingForm['employeeTypeId'] ?? null;

        return HrmsProject::selectOptionsForEmployeeType($typeId);
    }

    public function postingAllowsOps(): bool
    {
        return HrmsPostingOps::isAllowed(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function postingOpsDesignationOptions(): array
    {
        $options = HrmsPostingOps::designationOptions(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );

        $selectedId = $this->postingForm['opsDesignationId'] ?? null;
        if (filled($selectedId) && ! array_key_exists((string) $selectedId, $options) && ! array_key_exists((int) $selectedId, $options)) {
            $selected = HrmsDesignation::query()->find((int) $selectedId);
            if ($selected) {
                $options[(string) $selected->id] = (string) $selected->name;
            }
        }

        return $options;
    }

    public function postingOpsPayScaleLabel(): string
    {
        return HrmsPostingOps::nextPayScaleLabel(
            $this->postingForm['designationId'] ?? null,
            $this->postingForm['employeeTypeId'] ?? null,
        );
    }

    protected function syncPostingOpsFields(): void
    {
        $this->postingForm['opsPayScaleName'] = $this->postingOpsPayScaleLabel();

        if (! ($this->postingForm['opsEnabled'] ?? false)) {
            $this->postingForm['opsDesignationId'] = '';
        }
    }

    /**
     * Own Pay Scale / OPS Designation change: Place of Posting hierarchy follows
     * the OPS designation (when selected), so reset org cascade and remount options.
     */
    protected function refreshPostingPlacementAfterOpsChange(): void
    {
        $this->forgetPostingDesignationMemo();
        $this->syncPostingOpsFields();
        $this->postingForm['reportingOrgTypeId'] = '';
        $this->postingForm['reportingSeatId'] = '';
        $this->clearPostingOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->pushPostingCascadeDomUpdate(
            includeOptions: true,
            includeDesignations: false,
            optionLevels: $this->postingReadyOptionLevels(),
        );
    }

    protected function resetPostingOpsFields(bool $keepEnabled = false): void
    {
        if (! $keepEnabled) {
            $this->postingForm['opsEnabled'] = false;
        }
        $this->postingForm['opsDesignationId'] = '';
        $this->postingForm['opsPayScaleName'] = '';
    }

    protected function postingWingParentId(): ?int
    {
        $scope = (string) ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($this->postingForm['orgRegionalOfficeId'] ?? null)
                ? (int) $this->postingForm['orgRegionalOfficeId']
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($this->postingForm['orgSubOfficeId'] ?? null)
                ? (int) $this->postingForm['orgSubOfficeId']
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    protected function refreshPostingEmploymentTypeLabel(): void
    {
        $designationId = filled($this->postingForm['designationId'] ?? null)
            ? (int) $this->postingForm['designationId']
            : null;

        $current = trim((string) ($this->postingForm['employeeTypeName'] ?? ''));
        $typeName = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $current));

        if ($typeName === '' && $this->actionEmployeeId !== null) {
            $employee = HrmsEmployee::query()
                ->with(['employeeType'])
                ->find($this->actionEmployeeId);
            $typeName = trim((string) ($employee?->employeeType?->name ?? ''));
        }

        if ($typeName === '') {
            $this->postingForm['employeeTypeName'] = '';

            return;
        }

        $bps = $this->resolvePostingBpsLabel($designationId);
        $this->postingForm['employeeTypeName'] = filled($bps) ? $typeName.' ('.$bps.')' : $typeName;
    }

    protected function resolvePostingBpsLabel(?int $designationId = null): ?string
    {
        if (! $designationId) {
            return null;
        }

        $designation = $this->postingDesignationModel();
        if (! $designation || (int) $designation->getKey() !== $designationId) {
            $designation = HrmsDesignation::query()->with('payScale:id,name')->find($designationId);
        }

        if (! filled($designation?->payScaleLabel())) {
            return null;
        }

        return $this->normalizeBpsLabel((string) $designation->payScaleLabel());
    }

    protected function normalizeBpsLabel(string $label): ?string
    {
        $label = trim($label);
        if ($label === '') {
            return null;
        }

        if (preg_match('/bps\s*[-]?\s*(\d+)/i', $label, $m)) {
            return 'BPS-'.$m[1];
        }

        if (preg_match('/^\d+$/', $label)) {
            return 'BPS-'.$label;
        }

        return $label;
    }

    protected function recalculatePostingDuration(): void
    {
        $from = $this->parsePostingDateInput($this->postingForm['dateFrom'] ?? null);
        $to = $this->parsePostingDateInput($this->postingForm['dateTo'] ?? null);

        if (! filled($from) || ! filled($to)) {
            $this->postingForm['duration'] = '';

            return;
        }

        try {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->startOfDay();
            if ($end->lt($start)) {
                $this->postingForm['duration'] = '';

                return;
            }

            if ($this->postingDurationUsesMonths()) {
                $months = (int) $start->diffInMonths($end);
                $this->postingForm['duration'] = (string) max(0, $months);
            } else {
                $this->postingForm['duration'] = (string) ((int) $start->diffInDays($end) + 1);
            }
        } catch (\Throwable) {
            $this->postingForm['duration'] = '';
        }
    }

    protected function parsePostingDateInput(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return $value;
            }
        }
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function officeScopeOptionsForActionModals(): array
    {
        return HrmsOfficeScope::postingDropdownOptions();
    }

    protected function ensurePostingDesignationDisplay(): void
    {
        if (filled($this->postingForm['designationName'] ?? null)) {
            return;
        }

        $designation = $this->postingDesignationModel();
        if (! $designation) {
            return;
        }

        $employee = $this->actionEmployeeId !== null
            ? HrmsEmployee::query()->find($this->actionEmployeeId)
            : null;

        $this->postingForm['designationName'] = trim(
            HrmsNavttcRoleLevels::designationDisplayName($designation, $employee)
        );
    }

    public function render()
    {
        $this->ensurePostingDesignationDisplay();
        $this->syncPostingOpsFields();

        $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
        $postingUsesProject = $this->postingUsesProjectPositions();

        return view('livewire.hrms.employee-posting-form', [
            'twoCol' => $twoCol,
            'postingScope' => filled($this->postingForm['officeScope'] ?? null)
                ? (string) $this->postingForm['officeScope']
                : '',
            'postingDesignations' => [],
            'postingUsesProject' => $postingUsesProject,
            'postingProjectOptions' => $postingUsesProject ? $this->postingProjectOptions() : [],
            'postingAllowsOps' => $this->postingAllowsOps(),
            'postingOpsPayScaleLabel' => $this->postingOpsPayScaleLabel(),
            'postingOpsDesignationOptions' => $this->postingOpsDesignationOptions(),
            'officeScopeOptions' => $this->officeScopeOptionsForActionModals(),
        ]);
    }
}
