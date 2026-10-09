<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsDesignation;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsEmployeeSanctionedStrengthCapacity;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsSeatCapacityService;
use App\Support\NavttcHqHierarchy;

/**
 * Shared Create/Edit employment-form organogram cascade + vacant seat options (HQ posts).
 * Reporting Org Type (non-HQ) is handled only on Posting Details, not Employment Detail.
 */
trait ManagesHrmsEmployeeOrgPlacementForm
{
    /**
     * Org placement captured during beforeValidate so Filament form->getState()
     * cannot drop Blade/Livewire-bound seat IDs before mutateFormDataBeforeCreate.
     *
     * @var array<string, mixed>|null
     */
    protected ?array $orgPlacementSnapshot = null;

    /** @var list<string> */
    private const ORG_PLACEMENT_SNAPSHOT_KEYS = [
        'roleLevelCode',
        'officeScope',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'directorId',
        'deputyDirectorId',
        'assistantDirectorId',
        'designationId',
    ];

    public function createOrgPlacementVisible(): bool
    {
        $roleCode = $this->createOrgRoleLevelCode();

        return filled($roleCode) && NavttcHqHierarchy::isHqPostRole($roleCode);
    }

    /**
     * Capture org placement from Livewire $this->data (call from beforeValidate).
     */
    protected function snapshotOrgPlacementFromLivewire(): void
    {
        $snap = [];
        foreach (self::ORG_PLACEMENT_SNAPSHOT_KEYS as $key) {
            if (array_key_exists($key, $this->data ?? [])) {
                $snap[$key] = $this->data[$key];
            }
        }
        $this->orgPlacementSnapshot = $snap;
    }

    /**
     * Prefer Livewire/snapshot org fields over Filament-dehydrated state.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mergeOrgPlacementSnapshot(array $data): array
    {
        foreach (self::ORG_PLACEMENT_SNAPSHOT_KEYS as $key) {
            $fromLivewire = $this->data[$key] ?? null;
            $fromSnapshot = $this->orgPlacementSnapshot[$key] ?? null;

            if (filled($fromLivewire)) {
                $data[$key] = $fromLivewire;
            } elseif (filled($fromSnapshot) && ! filled($data[$key] ?? null)) {
                $data[$key] = $fromSnapshot;
            }
        }

        return $data;
    }

    /**
     * After normalize, ensure the role's target seat FK is still present.
     *
     * @param  array<string, mixed>  $data
     */
    protected function assertMutatedOrgPlacementHasTargetSeat(array $data): void
    {
        $roleCode = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null);
        if (! filled($roleCode) || ! NavttcHqHierarchy::isHqPostRole($roleCode)) {
            return;
        }

        $officeScope = $data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
        if (HrmsOfficeScope::isAdminPool(is_string($officeScope) ? $officeScope : null)) {
            return;
        }

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode);
        $targetField = $targetLevel
            ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? null)
            : null;

        if (! $targetField || filled($data[$targetField] ?? null)) {
            return;
        }

        $labels = [
            'orgWingId' => __('Wing'),
            'directorId' => __('Director'),
            'deputyDirectorId' => __('Deputy Director'),
            'assistantDirectorId' => __('Assistant Director seat'),
        ];

        throw \Illuminate\Validation\ValidationException::withMessages([
            'data.'.$targetField => __(
                'Organogram seat could not be saved. Please re-select :field and save again.',
                ['field' => $labels[$targetField] ?? __('placement')]
            ),
        ]);
    }

    /** @var array{id: int|null, code: string|null, fromData: string|null}|null */
    protected ?array $createOrgRoleLevelCodeMemo = null;

    public function createOrgRoleLevelCode(): ?string
    {
        $fromData = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($this->data['roleLevelCode'] ?? null);
        $designationId = filled($this->data['designationId'] ?? null)
            ? (int) $this->data['designationId']
            : null;

        if (
            $this->createOrgRoleLevelCodeMemo !== null
            && ($this->createOrgRoleLevelCodeMemo['fromData'] ?? null) === $fromData
            && ($this->createOrgRoleLevelCodeMemo['id'] ?? null) === $designationId
        ) {
            return $this->createOrgRoleLevelCodeMemo['code'];
        }

        if (filled($fromData)) {
            $this->createOrgRoleLevelCodeMemo = ['id' => $designationId, 'code' => $fromData, 'fromData' => $fromData];

            return $fromData;
        }

        if ($designationId === null) {
            $this->createOrgRoleLevelCodeMemo = ['id' => null, 'code' => null, 'fromData' => $fromData];

            return null;
        }

        $designation = HrmsDesignation::query()->find($designationId);
        $code = $this->resolveCreateRoleLevelCode($designation);
        $this->createOrgRoleLevelCodeMemo = ['id' => $designationId, 'code' => $code, 'fromData' => $fromData];

        return $code;
    }

    public function createOrgLevelVisible(string $level): bool
    {
        if (! filled($this->data['officeScope'] ?? null)) {
            return false;
        }

        if (HrmsOfficeScope::isAdminPool($this->data['officeScope'] ?? null)) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->createOrgRoleLevelCode(), $level);
    }

    public function createOrgLevelRequired(string $level): bool
    {
        return $this->createOrgLevelVisible($level);
    }

    /**
     * Per-request memo so Blade options + wire:key do not rebuild the same level twice.
     *
     * @var array<string, array<int|string, string>>
     */
    protected array $createOrgOptionsRequestCache = [];

    /**
     * @return array<int|string, string>
     */
    public function createOrgOptions(string $level): array
    {
        if (array_key_exists($level, $this->createOrgOptionsRequestCache)) {
            return $this->createOrgOptionsRequestCache[$level];
        }

        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->createWingParentId();
        } elseif (
            $level === HrmsOrganogram::LEVEL_SUB_OFFICE
            && $officeScope === HrmsOfficeScope::SUB_OFFICE
        ) {
            // Org-style flat Sub Office picker — do not require Regional Office first.
            $parentId = null;
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->data[$parentField] ?? null))
                ? (int) $this->data[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->createOrgRoleLevelCode()),
            $officeScope,
        );

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($this->createOrgRoleLevelCode());
        if ($targetLevel === $level) {
            $options = HrmsSeatCapacityService::filterVacantOptions(
                $level,
                $options,
                $this->orgPlacementExcludeEmployeeId(),
            );
        }

        return $this->createOrgOptionsRequestCache[$level] = $options;
    }

    /**
     * Lightweight remount key for wire:ignore — parent + role only.
     * Avoid rebuilding vacant-seat option lists just for wire:key.
     */
    public function createOrgOptionsKey(string $level): string
    {
        $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[HrmsOrganogram::parentLevelFor($level) ?? ''] ?? null;

        return implode(':', [
            $level,
            (string) ($this->createOrgRoleLevelCode() ?? ''),
            (string) ($this->data['officeScope'] ?? ''),
            (string) ($this->data['designationId'] ?? ''),
            (string) ($this->createWingParentId() ?? ''),
            $parentField ? (string) ($this->data[$parentField] ?? '') : '',
        ]);
    }

    protected function orgPlacementExcludeEmployeeId(): ?int
    {
        return null;
    }

    protected function createWingParentId(): ?int
    {
        $scope = (string) ($this->data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($this->data['orgRegionalOfficeId'] ?? null)
                ? (int) $this->data['orgRegionalOfficeId']
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($this->data['orgSubOfficeId'] ?? null)
                ? (int) $this->data['orgSubOfficeId']
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    protected function resolveCreateRoleLevelCode(?HrmsDesignation $designation): ?string
    {
        return HrmsDesignationPlacement::roleLevelCodeForDesignation($designation);
    }

    /**
     * @param  bool  $resetPlaceOfPosting  True only for user designation changes (UI).
     *                                     Must stay false on save/validate so selected Place of Posting is kept.
     */
    protected function syncCreateRoleLevelFromDesignation(mixed $designationId, bool $resetPlaceOfPosting = false): void
    {
        if ($resetPlaceOfPosting) {
            // Clear Place of Posting so the placeholder is shown (do not keep Head Office).
            $this->resetCreatePlaceOfPostingCascade();
        }

        if (! filled($designationId)) {
            $this->data['roleLevelCode'] = null;
            if (! $resetPlaceOfPosting) {
                $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
            }

            return;
        }

        $designation = HrmsDesignation::query()->find((int) $designationId);
        $this->data['roleLevelCode'] = $this->resolveCreateRoleLevelCode($designation);
    }

    /**
     * Clear Place of Posting and every dependent org field.
     */
    protected function resetCreatePlaceOfPostingCascade(): void
    {
        $this->data['officeScope'] = null;
        $this->data['orgRegionalOfficeId'] = null;
        $this->data['orgSubOfficeId'] = null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->createOrgOptionsRequestCache = [];
        $this->createOrgRoleLevelCodeMemo = null;
    }

    protected function clearCreateOrgFromLevel(string $fromLevel): void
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
            if ($field && $field !== 'orgHeadId') {
                $this->data[$field] = null;
            }
        }
    }

    public function updatedDataOfficeScope(): void
    {
        $this->data['orgRegionalOfficeId'] = null;
        $this->data['orgSubOfficeId'] = null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgRegionalOfficeId(): void
    {
        $this->data['orgSubOfficeId'] = null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgSubOfficeId(): void
    {
        $subOfficeId = filled($this->data['orgSubOfficeId'] ?? null)
            ? (int) $this->data['orgSubOfficeId']
            : null;
        $this->data['orgRegionalOfficeId'] = $subOfficeId
            ? HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice($subOfficeId)
            : null;
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_WING);
    }

    public function updatedDataOrgWingId(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
    }

    public function updatedDataOrgSectionId(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    }

    public function updatedDataOrgSubSection1Id(): void
    {
        $this->clearCreateOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    }

    /**
     * Ensure roleLevelCode is synced, hierarchy is complete, and the target seat is vacant (HQ).
     * Non-HQ reporting placement is validated on Posting Details only.
     * Throws ValidationException on failure.
     */
    protected function assertOrgPlacementValidForSave(): void
    {
        $this->syncCreateRoleLevelFromDesignation($this->data['designationId'] ?? null);

        $roleCode = $this->createOrgRoleLevelCode();
        $this->data['roleLevelCode'] = $roleCode;

        // Capture before Filament getState() can drop Blade-bound org IDs.
        $this->snapshotOrgPlacementFromLivewire();

        $officeScope = $this->data['officeScope'] ?? null;

        if (HrmsOfficeScope::isAdminPool(is_string($officeScope) ? $officeScope : null)) {
            return;
        }

        if (! filled($roleCode) || ! NavttcHqHierarchy::isHqPostRole($roleCode)) {
            $designation = filled($this->data['designationId'] ?? null)
                ? HrmsDesignation::query()->with('orgType')->find((int) $this->data['designationId'])
                : null;

            HrmsEmployeeSanctionedStrengthCapacity::assertHasCapacity(
                $designation,
                filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null,
                $this->orgPlacementExcludeEmployeeId(),
                filled($this->data['projectId'] ?? null) ? (int) $this->data['projectId'] : null,
                'data.designationId',
            );

            return;
        }

        $rules = [
            'data.officeScope' => ['required', 'string'],
        ];

        foreach ([
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
            HrmsOrganogram::LEVEL_SUB_OFFICE,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ] as $level) {
            if (! $this->createOrgLevelRequired($level)) {
                continue;
            }

            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            if ($field) {
                $rules['data.'.$field] = ['required'];
            }
        }

        $this->validate($rules, [], [
            'data.officeScope' => __('Place of Posting'),
            'data.orgRegionalOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? 'Regional Office'),
            'data.orgSubOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? 'Sub Office'),
            'data.orgWingId' => __('Wing'),
            'data.directorId' => __('Director'),
            'data.deputyDirectorId' => __('Deputy Director'),
            'data.assistantDirectorId' => __('Assistant Director seat'),
        ]);

        $officeScope = $this->data['officeScope'] ?? null;

        $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
            [
                'orgHeadId' => HrmsOrganogram::headUnitId(),
                'orgRegionalOfficeId' => $this->data['orgRegionalOfficeId'] ?? null,
                'orgSubOfficeId' => $this->data['orgSubOfficeId'] ?? null,
                'orgWingId' => $this->data['orgWingId'] ?? null,
                'directorId' => $this->data['directorId'] ?? null,
                'deputyDirectorId' => $this->data['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $this->data['assistantDirectorId'] ?? null,
            ],
            $roleCode,
            is_string($officeScope) ? $officeScope : null,
        );

        if ($message) {
            $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode);
            $errorField = $targetLevel
                ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? 'orgWingId')
                : 'orgWingId';

            throw \Illuminate\Validation\ValidationException::withMessages([
                'data.'.$errorField => $message,
            ]);
        }

        [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData([
            'roleLevelCode' => $roleCode,
            'officeScope' => $officeScope,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'directorId' => $this->data['directorId'] ?? null,
            'deputyDirectorId' => $this->data['deputyDirectorId'] ?? null,
            'assistantDirectorId' => $this->data['assistantDirectorId'] ?? null,
        ]);

        if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity(
            $capLevel,
            $capUnitId,
            $this->orgPlacementExcludeEmployeeId(),
        )) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'data.'.(HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$capLevel] ?? 'orgWingId') =>
                    'All seats for this post are filled. To add more employees, create an additional post in Org Hierarchy → '.HrmsOrganogram::LEVEL_LABELS[$capLevel].'.',
            ]);
        }
    }
}
