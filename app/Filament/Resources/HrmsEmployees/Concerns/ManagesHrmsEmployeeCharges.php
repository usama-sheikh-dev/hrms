<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsChargeType;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeCharge;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPostingChargeTypes;
use App\Support\HrmsReportingOrgPlacement;
use App\Support\HrmsSeatCapacityService;
use App\Support\NavttcHqHierarchy;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * More → Charges module: form state, vacant place-of-posting seats, save/history.
 */
trait ManagesHrmsEmployeeCharges
{
    /** @var array<string, mixed> */
    public array $chargeForm = [];

    public int $chargeFormEpoch = 0;

    public bool $chargeFormBlocked = false;

    public string $chargeFormBlockedMessage = '';

    /**
     * @var list<array<string, mixed>>
     */
    public array $existingCharges = [];

    /** @var array<string, array<int|string, string>> */
    protected array $chargeOrgOptionsRequestCache = [];

    /** @var array{id: int|null, code: string|null}|null */
    protected ?array $chargeRoleLevelCodeMemo = null;

    protected function initializeChargeForm(): void
    {
        $employee = HrmsEmployee::query()
            ->with([
                'employeeType',
                'designation.payScale',
                'currentPosting.placeOfPosting',
                'currentPosting.designation',
                'charges.chargeType',
                'charges.designation',
            ])
            ->find($this->actionEmployeeId);

        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to manage charges.'));

            return;
        }

        if (method_exists($this, 'syncActionRelationOnRecord')) {
            $this->syncActionRelationOnRecord('charges', $employee->charges);
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($employee->employeeTypeId)
        ) {
            $this->chargeFormBlocked = true;
            $this->chargeFormBlockedMessage = __('Charges are only available for Regular and Deputation employees.');
            $this->chargeForm = [];
            $this->existingCharges = $this->mapExistingCharges($employee);
            $this->activeEmployeeActionModal = 'charges';

            return;
        }

        $activeCharge = $employee->charges->first(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive());
        if ($activeCharge) {
            $this->chargeFormBlocked = true;
            $typeName = $activeCharge->chargeTypeLabel();
            $from = $activeCharge->startDate?->format('d-m-Y') ?: '—';
            $to = $activeCharge->endDate?->format('d-m-Y') ?: __('Open');
            $this->chargeFormBlockedMessage = __(
                'This employee already has an active charge (:type, :from – :to). End or complete it before adding another.',
                ['type' => $typeName, 'from' => $from, 'to' => $to]
            );
            $this->chargeForm = [
                'info' => $this->chargeEmployeeInfoSnapshot($employee),
            ];
            $this->existingCharges = $this->mapExistingCharges($employee);
            $this->chargeFormEpoch++;
            $this->activeEmployeeActionModal = 'charges';

            return;
        }

        $this->chargeFormBlocked = false;
        $this->chargeFormBlockedMessage = '';
        $this->chargeOrgOptionsRequestCache = [];
        $this->chargeRoleLevelCodeMemo = null;
        $this->chargeFormEpoch++;

        $this->chargeForm = [
            'info' => $this->chargeEmployeeInfoSnapshot($employee),
            'chargeTypeId' => '',
            'designationId' => '',
            'officeScope' => '',
            'orgHeadId' => '',
            'orgRegionalOfficeId' => '',
            'orgSubOfficeId' => '',
            'orgWingId' => '',
            'directorId' => '',
            'deputyDirectorId' => '',
            'assistantDirectorId' => '',
            'reportingOrgTypeId' => '',
            'reportingSeatId' => '',
            'startDate' => '',
            'endDate' => '',
            'durationDays' => '',
            'durationLabel' => '',
            'autoFilledDate' => false,
            'autoFillDays' => 0,
        ];

        $this->existingCharges = $this->mapExistingCharges($employee);
        $this->activeEmployeeActionModal = 'charges';
        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * @return array{
     *     currentOffice: string,
     *     post: string,
     *     postStartDate: string,
     *     postEndDate: string,
     *     designation: string,
     *     payScale: string,
     *     ongoingCharge: string
     * }
     */
    protected function chargeEmployeeInfoSnapshot(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'designation.payScale',
            'currentPosting.placeOfPosting',
            'currentPosting.designation',
            'charges.chargeType',
        ]);

        $posting = $employee->currentPosting;
        $office = '—';
        if ($posting) {
            $scope = (string) ($posting->officeScope ?? '');
            $officeName = trim((string) ($posting->placeOfPosting?->name ?? ''));
            $scopeLabel = filled($scope) ? HrmsOfficeScope::label($scope) : '';
            $office = $officeName !== ''
                ? ($scopeLabel !== '—' && $scopeLabel !== '' ? $scopeLabel.' · '.$officeName : $officeName)
                : ($scopeLabel !== '' ? $scopeLabel : '—');
        } else {
            $path = trim(HrmsEmployeeViewData::placementPath($employee));
            if ($path !== '') {
                $office = $path;
            }
        }

        $designation = trim((string) ($employee->designation?->name ?? $posting?->designation?->name ?? ''));
        $post = $designation !== '' ? $designation : '—';
        $payScale = trim((string) ($employee->resolvedPayScaleGrade() ?? '')) ?: '—';

        $active = $employee->charges->first(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive());
        $ongoing = $active
            ? $active->chargeTypeLabel()
                .(filled($active->startDate) ? ' ('.$active->startDate->format('d-m-Y') : '')
                .(filled($active->endDate) ? ' – '.$active->endDate->format('d-m-Y').')' : (filled($active->startDate) ? ')' : ''))
            : __('None');

        return [
            'currentOffice' => $office,
            'post' => $post,
            'postStartDate' => $posting?->dateFrom?->format('d-m-Y') ?: '—',
            'postEndDate' => $posting?->dateTo?->format('d-m-Y') ?: '—',
            'designation' => $designation !== '' ? $designation : '—',
            'payScale' => $payScale,
            'ongoingCharge' => $ongoing,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function mapExistingCharges(HrmsEmployee $employee): array
    {
        return $employee->charges
            ->sortByDesc('id')
            ->values()
            ->map(static function (HrmsEmployeeCharge $row): array {
                return [
                    'id' => (int) $row->getKey(),
                    'chargeType' => $row->chargeTypeLabel(),
                    'designation' => (string) ($row->designation?->name ?? '—'),
                    'officeScope' => filled($row->officeScope) ? HrmsOfficeScope::label((string) $row->officeScope) : '—',
                    'startDate' => $row->startDate?->format('d-m-Y') ?: '—',
                    'endDate' => $row->endDate?->format('d-m-Y') ?: '—',
                    'duration' => $row->durationLabel() ?: '—',
                    'status' => ucfirst((string) ($row->status ?? '')),
                    'isActive' => $row->isCurrentlyActive(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int|string, string>
     */
    public function chargeTypeSelectOptions(): array
    {
        return HrmsPostingChargeTypes::options();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function chargeDesignationOptions(): array
    {
        if ($this->actionEmployeeId === null) {
            return [];
        }

        $employee = HrmsEmployee::query()->with('designation.payScale')->find($this->actionEmployeeId);
        if (! $employee) {
            return [];
        }

        return HrmsPostingChargeTypes::designationOptionsForCharge(
            $employee,
            $this->chargeForm['chargeTypeId'] ?? null,
        );
    }

    public function updatedChargeFormChargeTypeId(): void
    {
        $typeId = $this->chargeForm['chargeTypeId'] ?? null;
        $this->chargeForm['designationId'] = '';
        $this->chargeForm['autoFilledDate'] = HrmsChargeType::autoFillsDate($typeId);
        $this->chargeForm['autoFillDays'] = HrmsChargeType::daysFor($typeId);
        $this->applyChargeTypeDurationLabel();

        $this->clearChargeOrgPlacement();
        $this->syncChargeFormDatesFromRules();
        $this->chargeFormEpoch++;
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedChargeFormDesignationId(): void
    {
        $this->chargeRoleLevelCodeMemo = null;
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgPlacement(keepScope: true);
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormOfficeScope(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
        $this->chargeForm['reportingOrgTypeId'] = '';
        $this->chargeForm['reportingSeatId'] = '';
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormOrgRegionalOfficeId(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->chargeForm['reportingOrgTypeId'] = '';
        $this->chargeForm['reportingSeatId'] = '';
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormOrgSubOfficeId(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_WING);
        $this->chargeForm['reportingOrgTypeId'] = '';
        $this->chargeForm['reportingSeatId'] = '';
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormOrgWingId(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_SECTION);
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormDirectorId(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormDeputyDirectorId(): void
    {
        $this->chargeOrgOptionsRequestCache = [];
        $this->clearChargeOrgFromLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormReportingOrgTypeId(): void
    {
        $this->chargeForm['reportingSeatId'] = '';
        $this->chargeFormEpoch++;
    }

    public function updatedChargeFormStartDate(): void
    {
        $this->chargeForm['startDate'] = $this->parsePostingDateInput(
            $this->chargeForm['startDate'] ?? null
        ) ?? '';
        $this->chargeForm['startDate'] = $this->formatPostingDateForForm(
            $this->chargeForm['startDate'] ?: null
        );
        $this->syncChargeFormDatesFromRules();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function updatedChargeFormEndDate(): void
    {
        $this->chargeForm['endDate'] = $this->parsePostingDateInput(
            $this->chargeForm['endDate'] ?? null
        ) ?? '';
        $this->chargeForm['endDate'] = $this->formatPostingDateForForm(
            $this->chargeForm['endDate'] ?: null
        );
        $this->syncChargeDurationFromDates();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    protected function applyChargeTypeDurationLabel(): void
    {
        $days = (int) ($this->chargeForm['autoFillDays'] ?? 0);
        if ($days > 0) {
            $this->chargeForm['durationDays'] = (string) $days;
            $this->chargeForm['durationLabel'] = $days === 1
                ? __('1 day')
                : __(':count days', ['count' => $days]);

            return;
        }

        $this->chargeForm['durationDays'] = '';
        $this->chargeForm['durationLabel'] = '';
    }

    protected function syncChargeFormDatesFromRules(): void
    {
        $auto = (bool) ($this->chargeForm['autoFilledDate'] ?? false);
        $days = (int) ($this->chargeForm['autoFillDays'] ?? 0);
        $startRaw = $this->parsePostingDateInput($this->chargeForm['startDate'] ?? null);

        // Prefill End Date from charge-type days when Start Date is set; user may still edit it.
        if ($auto && $days > 0 && filled($startRaw)) {
            $end = HrmsPostingChargeTypes::endDateFromStartAndDays($startRaw, $days);
            $this->chargeForm['endDate'] = $this->formatPostingDateForForm($end?->toDateString());
            $this->chargeForm['durationDays'] = (string) $days;
            $this->chargeForm['durationLabel'] = $days === 1
                ? __('1 day')
                : __(':count days', ['count' => $days]);

            return;
        }

        if ($days > 0 && ! filled($this->parsePostingDateInput($this->chargeForm['endDate'] ?? null))) {
            $this->applyChargeTypeDurationLabel();

            return;
        }

        $this->syncChargeDurationFromDates();
    }

    protected function syncChargeDurationFromDates(): void
    {
        $startRaw = $this->parsePostingDateInput($this->chargeForm['startDate'] ?? null);
        $endRaw = $this->parsePostingDateInput($this->chargeForm['endDate'] ?? null);
        $days = HrmsPostingChargeTypes::durationDaysBetween($startRaw, $endRaw);

        if ($days === null) {
            // Keep charge-type duration visible when dates are incomplete.
            if ((int) ($this->chargeForm['autoFillDays'] ?? 0) > 0) {
                $this->applyChargeTypeDurationLabel();

                return;
            }

            $this->chargeForm['durationDays'] = '';
            $this->chargeForm['durationLabel'] = '';

            return;
        }

        $this->chargeForm['durationDays'] = (string) $days;
        $this->chargeForm['durationLabel'] = $days === 1
            ? __('1 day')
            : __(':count days', ['count' => $days]);
    }

    protected function clearChargeOrgPlacement(bool $keepScope = false): void
    {
        if (! $keepScope) {
            $this->chargeForm['officeScope'] = '';
        }

        foreach ([
            'orgHeadId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
            'reportingOrgTypeId',
            'reportingSeatId',
        ] as $field) {
            $this->chargeForm[$field] = '';
        }

        $this->chargeOrgOptionsRequestCache = [];
    }

    protected function clearChargeOrgFromLevel(string $fromLevel): void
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
                $this->chargeForm[$field] = '';
            }
        }
    }

    public function chargeRoleLevelCode(): ?string
    {
        $designationId = filled($this->chargeForm['designationId'] ?? null)
            ? (int) $this->chargeForm['designationId']
            : null;

        if (
            $this->chargeRoleLevelCodeMemo !== null
            && ($this->chargeRoleLevelCodeMemo['id'] ?? null) === $designationId
        ) {
            return $this->chargeRoleLevelCodeMemo['code'];
        }

        if ($designationId === null) {
            $this->chargeRoleLevelCodeMemo = ['id' => null, 'code' => null];

            return null;
        }

        $designation = HrmsDesignation::query()->with('orgType')->find($designationId);
        $code = HrmsDesignationPlacement::roleLevelCodeForDesignation($designation);
        $this->chargeRoleLevelCodeMemo = ['id' => $designationId, 'code' => $code];

        return $code;
    }

    public function chargeOrgLevelVisible(string $level): bool
    {
        if (! filled($this->chargeForm['officeScope'] ?? null)) {
            return false;
        }

        if (HrmsOfficeScope::isAdminPool($this->chargeForm['officeScope'] ?? null)) {
            return false;
        }

        if ($this->chargeUsesReportingPlacement()) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPostingLevelVisible($this->chargeRoleLevelCode(), $level);
    }

    public function chargeOrgLevelRequired(string $level): bool
    {
        return $this->chargeOrgLevelVisible($level);
    }

    public function chargeUsesReportingPlacement(): bool
    {
        return HrmsReportingOrgPlacement::usesReportingPlacement(
            $this->chargeRoleLevelCode(),
            $this->chargeForm['designationId'] ?? null,
        );
    }

    public function chargeReportingOfficeReady(): bool
    {
        return HrmsReportingOrgPlacement::officeSelectionReady(
            is_string($this->chargeForm['officeScope'] ?? null) ? $this->chargeForm['officeScope'] : null,
            $this->chargeForm['orgRegionalOfficeId'] ?? null,
            $this->chargeForm['orgSubOfficeId'] ?? null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function chargeReportingOrgTypeOptions(): array
    {
        if (! $this->chargeUsesReportingPlacement() || ! $this->chargeReportingOfficeReady()) {
            return [];
        }

        $scope = (string) ($this->chargeForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::orgTypeOptionsWithOccupiedSeats(
            $scope,
            filled($this->chargeForm['orgRegionalOfficeId'] ?? null) ? (int) $this->chargeForm['orgRegionalOfficeId'] : null,
            filled($this->chargeForm['orgSubOfficeId'] ?? null) ? (int) $this->chargeForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function chargeReportingSeatOptions(): array
    {
        if (! $this->chargeUsesReportingPlacement() || ! $this->chargeReportingOfficeReady()) {
            return [];
        }

        $level = HrmsReportingOrgPlacement::levelForOrgTypeId($this->chargeForm['reportingOrgTypeId'] ?? null);
        if (! $level) {
            return [];
        }

        $scope = (string) ($this->chargeForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return HrmsReportingOrgPlacement::occupiedSeatOptions(
            $level,
            $scope,
            filled($this->chargeForm['orgRegionalOfficeId'] ?? null) ? (int) $this->chargeForm['orgRegionalOfficeId'] : null,
            filled($this->chargeForm['orgSubOfficeId'] ?? null) ? (int) $this->chargeForm['orgSubOfficeId'] : null,
            $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
        );
    }

    protected function chargeWingParentId(): ?int
    {
        $scope = (string) ($this->chargeForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($this->chargeForm['orgRegionalOfficeId'] ?? null)
                ? (int) $this->chargeForm['orgRegionalOfficeId']
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($this->chargeForm['orgSubOfficeId'] ?? null)
                ? (int) $this->chargeForm['orgSubOfficeId']
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    /**
     * @return array<int|string, string>
     */
    public function chargeOrgOptions(string $level): array
    {
        if (array_key_exists($level, $this->chargeOrgOptionsRequestCache)) {
            return $this->chargeOrgOptionsRequestCache[$level];
        }

        $officeScope = HrmsOfficeScope::organogramScope(
            (string) ($this->chargeForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)
        );
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = $this->chargeWingParentId();
        } elseif (
            $level === HrmsOrganogram::LEVEL_SUB_OFFICE
            && $officeScope === HrmsOfficeScope::SUB_OFFICE
        ) {
            $parentId = null;
        } elseif ($parentLevel !== null) {
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
            $parentId = ($parentField && filled($this->chargeForm[$parentField] ?? null))
                ? (int) $this->chargeForm[$parentField]
                : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel(
            $level,
            $parentId,
            HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $this->chargeRoleLevelCode()),
            $officeScope,
        );

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($this->chargeRoleLevelCode());
        if ($targetLevel === $level) {
            $options = HrmsSeatCapacityService::filterVacantOptions(
                $level,
                $options,
                $this->actionEmployeeId ? (int) $this->actionEmployeeId : null,
            );
        }

        return $this->chargeOrgOptionsRequestCache[$level] = $options;
    }

    public function chargeOrgOptionsKey(string $level): string
    {
        $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[HrmsOrganogram::parentLevelFor($level) ?? ''] ?? null;

        return implode(':', [
            $level,
            (string) ($this->chargeRoleLevelCode() ?? ''),
            (string) ($this->chargeForm['officeScope'] ?? ''),
            (string) ($this->chargeForm['designationId'] ?? ''),
            (string) ($this->chargeWingParentId() ?? ''),
            $parentField ? (string) ($this->chargeForm[$parentField] ?? '') : '',
        ]);
    }

    public function saveChargeAction(): void
    {
        if ($this->actionEmployeeId === null) {
            return;
        }

        $employee = HrmsEmployee::query()->with(['charges', 'designation.payScale'])->find($this->actionEmployeeId);
        if (! $employee || ! HrmsEmployeeResource::canEdit($employee)) {
            $this->setEmployeeActionAlert('error', __('You do not have permission to record charges.'));

            return;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($employee->employeeTypeId)
        ) {
            $this->setEmployeeActionAlert('error', __('Charges are only available for Regular and Deputation employees.'));

            return;
        }

        if ($employee->charges->contains(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive())) {
            $this->setEmployeeActionAlert(
                'error',
                __('This employee already has an active charge. End it before adding another.')
            );
            $this->initializeChargeForm();

            return;
        }

        $this->chargeForm['startDate'] = $this->parsePostingDateInput($this->chargeForm['startDate'] ?? null);
        $this->chargeForm['endDate'] = $this->parsePostingDateInput($this->chargeForm['endDate'] ?? null);
        $this->syncChargeFormDatesFromRules();

        $typeId = filled($this->chargeForm['chargeTypeId'] ?? null) ? (int) $this->chargeForm['chargeTypeId'] : null;
        $validTypeIds = array_map('intval', array_keys(HrmsPostingChargeTypes::options()));
        $isAdminPool = HrmsOfficeScope::isAdminPool($this->chargeForm['officeScope'] ?? null);
        $usesReporting = $this->chargeUsesReportingPlacement();

        $validated = $this->validate([
            'chargeForm.chargeTypeId' => ['required', 'integer', 'in:'.implode(',', $validTypeIds ?: [0])],
            'chargeForm.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'chargeForm.officeScope' => ['required', 'string', 'in:'.implode(',', HrmsOfficeScope::values())],
            'chargeForm.orgRegionalOfficeId' => [
                (! $isAdminPool && ($this->chargeForm['officeScope'] ?? null) === HrmsOfficeScope::REGIONAL_OFFICE)
                    ? 'required'
                    : 'nullable',
                'integer',
                'exists:hrms_org_regional_offices,id',
            ],
            'chargeForm.orgSubOfficeId' => [
                (! $isAdminPool && ($this->chargeForm['officeScope'] ?? null) === HrmsOfficeScope::SUB_OFFICE)
                    ? 'required'
                    : 'nullable',
                'integer',
                'exists:hrms_org_sub_offices,id',
            ],
            'chargeForm.orgWingId' => [
                $this->chargeOrgLevelRequired(HrmsOrganogram::LEVEL_WING) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_wings,id',
            ],
            'chargeForm.directorId' => [
                $this->chargeOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_directors,id',
            ],
            'chargeForm.deputyDirectorId' => [
                $this->chargeOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_deputy_directors,id',
            ],
            'chargeForm.assistantDirectorId' => [
                $this->chargeOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_assistant_directors,id',
            ],
            'chargeForm.reportingOrgTypeId' => [
                ($usesReporting && ! $isAdminPool) ? 'required' : 'nullable',
                'integer',
                'exists:hrms_org_types,id',
            ],
            'chargeForm.reportingSeatId' => [
                ($usesReporting && ! $isAdminPool) ? 'required' : 'nullable',
                'integer',
            ],
            'chargeForm.startDate' => ['required', 'date'],
            'chargeForm.endDate' => ['required', 'date', 'after_or_equal:chargeForm.startDate'],
            'chargeForm.durationDays' => ['required', 'integer', 'min:1'],
        ], [
            'chargeForm.endDate.after_or_equal' => __('The End Date must be on or after the Start Date.'),
        ], [
            'chargeForm.chargeTypeId' => __('Type of Charge'),
            'chargeForm.designationId' => __('Designation'),
            'chargeForm.officeScope' => __('Place of Posting'),
            'chargeForm.startDate' => __('Start Date'),
            'chargeForm.endDate' => __('End Date'),
            'chargeForm.durationDays' => __('Duration'),
            'chargeForm.orgRegionalOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? 'Regional Office'),
            'chargeForm.orgSubOfficeId' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? 'Sub Office'),
            'chargeForm.orgWingId' => __('Wing'),
            'chargeForm.directorId' => __('Director'),
            'chargeForm.deputyDirectorId' => __('Deputy Director'),
            'chargeForm.assistantDirectorId' => __('Assistant Director seat'),
            'chargeForm.reportingOrgTypeId' => __('Org Type'),
            'chargeForm.reportingSeatId' => __('Reporting seat'),
        ]);

        $form = $validated['chargeForm'];
        foreach ([
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
            'officeScope',
            'designationId',
            'reportingOrgTypeId',
            'reportingSeatId',
        ] as $orgField) {
            if (! filled($form[$orgField] ?? null) && filled($this->chargeForm[$orgField] ?? null)) {
                $form[$orgField] = $this->chargeForm[$orgField];
            }
        }

        $designationOptions = HrmsPostingChargeTypes::designationOptionsForCharge($employee, $typeId);
        $allowedDesignationIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $designationOptions
        );
        if (! in_array((int) $form['designationId'], $allowedDesignationIds, true)) {
            throw ValidationException::withMessages([
                'chargeForm.designationId' => __('Selected designation is not valid for this charge type and pay scale.'),
            ]);
        }

        $roleCode = $this->chargeRoleLevelCode();
        $officeScope = (string) ($form['officeScope'] ?? '');

        if ($usesReporting && ! $isAdminPool) {
            $reportingMessage = HrmsReportingOrgPlacement::validateForSave(
                [
                    'officeScope' => $officeScope,
                    'orgRegionalOfficeId' => $form['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $form['orgSubOfficeId'] ?? null,
                    'reportingOrgTypeId' => $form['reportingOrgTypeId'] ?? null,
                    'reportingSeatId' => $form['reportingSeatId'] ?? null,
                ],
                (int) $employee->getKey(),
            );

            if ($reportingMessage) {
                throw ValidationException::withMessages([
                    'chargeForm.reportingSeatId' => $reportingMessage,
                ]);
            }

            $level = HrmsReportingOrgPlacement::levelForOrgTypeId($form['reportingOrgTypeId'] ?? null);
            $seatId = filled($form['reportingSeatId'] ?? null) ? (int) $form['reportingSeatId'] : null;
            if ($level && $seatId) {
                $form = HrmsReportingOrgPlacement::applyReportingSeatToData(
                    array_merge($form, [
                        'officeScope' => $officeScope,
                        'orgRegionalOfficeId' => $form['orgRegionalOfficeId'] ?? null,
                        'orgSubOfficeId' => $form['orgSubOfficeId'] ?? null,
                        'reportingOrgTypeId' => $form['reportingOrgTypeId'] ?? null,
                        'reportingSeatId' => $seatId,
                    ]),
                    $level,
                    $seatId,
                );
            }

            $roleCode = HrmsNavttcRoleLevels::ROLE_EMPLOYEE;
        }

        $placement = HrmsEmployeeOrgPlacement::normalizeForSave([
            'roleLevelCode' => $roleCode,
            'officeScope' => $officeScope,
            'orgHeadId' => HrmsOrganogram::headUnitId(),
            'orgRegionalOfficeId' => filled($form['orgRegionalOfficeId'] ?? null) ? (int) $form['orgRegionalOfficeId'] : null,
            'orgSubOfficeId' => filled($form['orgSubOfficeId'] ?? null) ? (int) $form['orgSubOfficeId'] : null,
            'orgWingId' => filled($form['orgWingId'] ?? null) ? (int) $form['orgWingId'] : null,
            'directorId' => filled($form['directorId'] ?? null) ? (int) $form['directorId'] : null,
            'deputyDirectorId' => filled($form['deputyDirectorId'] ?? null) ? (int) $form['deputyDirectorId'] : null,
            'assistantDirectorId' => filled($form['assistantDirectorId'] ?? null) ? (int) $form['assistantDirectorId'] : null,
        ]);

        if ($isAdminPool) {
            $placement['orgRegionalOfficeId'] = null;
            $placement['orgSubOfficeId'] = null;
            $placement['orgWingId'] = null;
            $placement['directorId'] = null;
            $placement['deputyDirectorId'] = null;
            $placement['assistantDirectorId'] = null;
        } elseif (! $usesReporting && filled($roleCode) && NavttcHqHierarchy::isHqPostRole($roleCode)) {
            $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                [
                    'orgHeadId' => $placement['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                    'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                    'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                    'orgWingId' => $placement['orgWingId'] ?? null,
                    'directorId' => $placement['directorId'] ?? null,
                    'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                    'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
                ],
                $roleCode,
                $officeScope,
            );

            if ($message) {
                $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode);
                $errorField = $targetLevel
                    ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? 'orgWingId')
                    : 'orgWingId';

                throw ValidationException::withMessages([
                    'chargeForm.'.$errorField => $message,
                ]);
            }

            [$capLevel, $capUnitId] = HrmsSeatCapacityService::resolveFromFormData([
                'roleLevelCode' => $roleCode,
                'officeScope' => $officeScope,
                'orgWingId' => $placement['orgWingId'] ?? null,
                'directorId' => $placement['directorId'] ?? null,
                'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
            ]);

            if ($capLevel && $capUnitId && HrmsSeatCapacityService::isAtCapacity(
                $capLevel,
                $capUnitId,
                (int) $employee->getKey(),
            )) {
                throw ValidationException::withMessages([
                    'chargeForm.'.(HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$capLevel] ?? 'orgWingId') =>
                        __('All seats for this post are filled. Choose a vacant place of posting.'),
                ]);
            }
        }

        $durationDays = (int) ($form['durationDays'] ?? 0);
        if ($durationDays <= 0) {
            $durationDays = (int) (HrmsPostingChargeTypes::durationDaysBetween(
                $form['startDate'],
                $form['endDate']
            ) ?? 0);
        }

        $endDate = Carbon::parse((string) $form['endDate'])->startOfDay();
        $status = $endDate->lt(Carbon::today()->startOfDay())
            ? HrmsEmployeeCharge::STATUS_COMPLETED
            : HrmsEmployeeCharge::STATUS_ACTIVE;

        DB::transaction(function () use ($employee, $form, $officeScope, $placement, $durationDays, $status): void {
            HrmsEmployeeCharge::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'chargeTypeId' => (int) $form['chargeTypeId'],
                'designationId' => (int) $form['designationId'],
                'officeScope' => $officeScope,
                'placeOfPostingId' => HrmsOfficeScope::officeIdForScope($officeScope),
                'orgHeadId' => $placement['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
                'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
                'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
                'orgWingId' => $placement['orgWingId'] ?? null,
                'directorId' => $placement['directorId'] ?? null,
                'deputyDirectorId' => $placement['deputyDirectorId'] ?? null,
                'assistantDirectorId' => $placement['assistantDirectorId'] ?? null,
                'startDate' => $form['startDate'],
                'endDate' => $form['endDate'],
                'durationDays' => $durationDays > 0 ? $durationDays : null,
                'status' => $status,
            ]);
        });

        if ($this->employeeModulesInline) {
            $this->initializeChargeForm();
            if (method_exists($this, 'refreshEmployeeModulesAfterAction')) {
                $this->refreshEmployeeModulesAfterAction();
            }
        } else {
            $this->closeEmployeeActionModal();
        }

        $this->setEmployeeActionAlert(
            'success',
            __('Charge recorded for :name.', ['name' => $employee->full_name])
        );
    }
}
