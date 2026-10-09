<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgType;
use Illuminate\Support\Facades\Schema;

/**
 * Reporting placement for non-HQ designations (e.g. Regular BPS &lt; 17 Cashier):
 * attach the employee under an organogram node that already has a post-holder,
 * without occupying that HQ seat.
 */
final class HrmsReportingOrgPlacement
{
    /**
     * Org type name → organogram level the employee reports under.
     *
     * @var array<string, string>
     */
    public const ORG_TYPE_LEVEL = [
        HrmsOrgType::NAME_HEAD => HrmsOrganogram::LEVEL_HEAD,
        HrmsOrgType::NAME_DIRECTOR_GENERAL_WING => HrmsOrganogram::LEVEL_WING,
        HrmsOrgType::NAME_DIRECTOR => HrmsOrganogram::LEVEL_SECTION,
        HrmsOrgType::NAME_DEPUTY_DIRECTOR => HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrgType::NAME_ASSISTANT_DIRECTOR => HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ];

    /**
     * True when designation does not occupy an HQ post — use reporting Org Type → occupied seat flow.
     * HQ seat occupancy is driven by designation.orgTypeId (not name guessing).
     */
    public static function usesReportingPlacement(?string $inferredRoleCode, mixed $designationId = null): bool
    {
        if (! filled($designationId)) {
            return false;
        }

        $designation = HrmsDesignation::query()->find((int) $designationId);
        if ($designation) {
            return ! HrmsDesignationPlacement::occupiesHqOrganogramSeat($designation);
        }

        $role = HrmsNavttcRoleLevels::normalizeEmployeeFormRole($inferredRoleCode);

        return ! NavttcHqHierarchy::isHqPostRole($role);
    }

    public static function officeSelectionReady(
        ?string $officeScope,
        mixed $regionalOfficeId = null,
        mixed $subOfficeId = null,
    ): bool {
        if (! filled($officeScope) || HrmsOfficeScope::isAdminPool($officeScope)) {
            return false;
        }

        return match ($officeScope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($regionalOfficeId),
            HrmsOfficeScope::SUB_OFFICE => filled($subOfficeId),
            default => true,
        };
    }

    public static function levelForOrgTypeId(mixed $orgTypeId): ?string
    {
        if (! filled($orgTypeId) || ! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $name = HrmsOrgType::query()->whereKey((int) $orgTypeId)->value('name');

        return is_string($name) ? (self::ORG_TYPE_LEVEL[$name] ?? null) : null;
    }

    public static function orgTypeIdForLevel(string $level): ?int
    {
        if (! Schema::hasTable('hrms_org_types')) {
            return null;
        }

        $name = array_search($level, self::ORG_TYPE_LEVEL, true);
        if (! is_string($name)) {
            return null;
        }

        $id = HrmsOrgType::query()->where('name', $name)->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Infer reporting org-type + seat from stored placement FKs (most specific level).
     *
     * @param  array<string, mixed>  $data
     * @return array{reportingOrgTypeId: string|null, reportingSeatId: string|null}
     */
    public static function inferFormFieldsFromPlacement(array $data): array
    {
        $checks = [
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $data['assistantDirectorId'] ?? null,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $data['deputyDirectorId'] ?? null,
            HrmsOrganogram::LEVEL_SECTION => $data['directorId'] ?? null,
            HrmsOrganogram::LEVEL_WING => $data['orgWingId'] ?? null,
            HrmsOrganogram::LEVEL_HEAD => $data['orgHeadId'] ?? null,
        ];

        foreach ($checks as $level => $seatId) {
            if (! filled($seatId)) {
                continue;
            }

            $orgTypeId = self::orgTypeIdForLevel($level);

            return [
                'reportingOrgTypeId' => $orgTypeId !== null ? (string) $orgTypeId : null,
                'reportingSeatId' => (string) $seatId,
            ];
        }

        return [
            'reportingOrgTypeId' => null,
            'reportingSeatId' => null,
        ];
    }

    /**
     * Org types that currently have at least one occupied seat under the office.
     *
     * @return array<int|string, string>
     */
    public static function orgTypeOptionsWithOccupiedSeats(
        string $officeScope,
        ?int $regionalOfficeId,
        ?int $subOfficeId,
        ?int $excludeEmployeeId = null,
    ): array {
        if (! self::officeSelectionReady($officeScope, $regionalOfficeId, $subOfficeId)) {
            return [];
        }

        if (! Schema::hasTable('hrms_org_types')) {
            return [];
        }

        $types = HrmsOrgType::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name']);

        $options = [];

        foreach ($types as $type) {
            $level = self::ORG_TYPE_LEVEL[$type->name] ?? null;
            if (! $level) {
                continue;
            }

            $seats = self::occupiedSeatOptions(
                $level,
                $officeScope,
                $regionalOfficeId,
                $subOfficeId,
                $excludeEmployeeId,
            );

            if ($seats !== []) {
                $options[$type->id] = (string) $type->name;
            }
        }

        return $options;
    }

    /**
     * Occupied seats at a level under the selected office (labels include occupant name).
     *
     * @return array<int|string, string>
     */
    public static function occupiedSeatOptions(
        string $level,
        string $officeScope,
        ?int $regionalOfficeId,
        ?int $subOfficeId,
        ?int $excludeEmployeeId = null,
    ): array {
        if (! self::officeSelectionReady($officeScope, $regionalOfficeId, $subOfficeId)) {
            return [];
        }

        $all = self::unitOptionsUnderOffice($level, $officeScope, $regionalOfficeId, $subOfficeId);

        return HrmsSeatCapacityService::filterOccupiedOptions($level, $all, $excludeEmployeeId);
    }

    /**
     * @return array<int|string, string>
     */
    public static function unitOptionsUnderOffice(
        string $level,
        string $officeScope,
        ?int $regionalOfficeId,
        ?int $subOfficeId,
    ): array {
        $scope = HrmsOfficeScope::organogramScope($officeScope);
        $wingParentId = self::wingParentIdForOffice($scope, $regionalOfficeId, $subOfficeId);

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            // Head seats exist at HQ only.
            if ($scope !== HrmsOfficeScope::HEAD_OFFICE) {
                return [];
            }

            return HrmsEmployeeOrgPlacement::optionsForLevel(
                HrmsOrganogram::LEVEL_HEAD,
                null,
                HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
                $scope,
            );
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            return HrmsEmployeeOrgPlacement::optionsForLevel(
                HrmsOrganogram::LEVEL_WING,
                $wingParentId,
                HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
                $scope,
            );
        }

        $wingIds = array_map('intval', array_keys(HrmsEmployeeOrgPlacement::optionsForLevel(
            HrmsOrganogram::LEVEL_WING,
            $wingParentId,
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
            $scope,
        )));

        if ($wingIds === []) {
            return [];
        }

        if ($level === HrmsOrganogram::LEVEL_SECTION) {
            return self::directorsUnderWings($wingIds, $scope);
        }

        $directorIds = array_map('intval', array_keys(self::directorsUnderWings($wingIds, $scope)));
        if ($directorIds === []) {
            return [];
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            return self::deputyDirectorsUnderDirectors($directorIds, $scope);
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $ddIds = array_map('intval', array_keys(self::deputyDirectorsUnderDirectors($directorIds, $scope)));
            if ($ddIds === []) {
                return [];
            }

            return self::assistantDirectorsUnderDeputyDirectors($ddIds, $scope);
        }

        return [];
    }

    protected static function wingParentIdForOffice(
        string $officeScope,
        ?int $regionalOfficeId,
        ?int $subOfficeId,
    ): ?int {
        return match ($officeScope) {
            HrmsOfficeScope::REGIONAL_OFFICE => $regionalOfficeId,
            HrmsOfficeScope::SUB_OFFICE => $subOfficeId,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    /**
     * @param  list<int>  $wingIds
     * @return array<int|string, string>
     */
    protected static function directorsUnderWings(array $wingIds, string $scope): array
    {
        if (! HrmsOrganogram::usesTierTables() || $wingIds === []) {
            return [];
        }

        return HrmsOrgDirector::query()
            ->active()
            ->whereIn('wingId', $wingIds)
            ->when(true, fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
            ->with(['wing.department:id,name', 'department:id,name'])
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get(['id', 'departmentId', 'sortOrder', 'wingId', 'status', 'officeId'])
            ->mapWithKeys(function (HrmsOrgDirector $row): array {
                $wingLabel = $row->wing
                    ? HrmsEmployeeOrgPlacement::formatWingLabel($row->wing)
                    : '';
                $label = $wingLabel !== ''
                    ? $wingLabel.' › '.(string) $row->name
                    : (string) $row->name;

                return [$row->id => $label];
            })
            ->all();
    }

    /**
     * @param  list<int>  $directorIds
     * @return array<int|string, string>
     */
    protected static function deputyDirectorsUnderDirectors(array $directorIds, string $scope): array
    {
        if (! HrmsOrganogram::usesTierTables() || $directorIds === []) {
            return [];
        }

        return HrmsOrgDeputyDirector::query()
            ->active()
            ->whereIn('directorId', $directorIds)
            ->when(true, fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
            ->with(['director.department:id,name', 'director.wing.department:id,name', 'department:id,name'])
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get(['id', 'departmentId', 'sortOrder', 'directorId', 'status', 'officeId'])
            ->mapWithKeys(function (HrmsOrgDeputyDirector $row): array {
                $parts = array_filter([
                    $row->director?->wing
                        ? HrmsEmployeeOrgPlacement::formatWingLabel($row->director->wing)
                        : null,
                    $row->director?->name,
                    $row->name,
                ]);

                return [$row->id => implode(' › ', $parts)];
            })
            ->all();
    }

    /**
     * @param  list<int>  $ddIds
     * @return array<int|string, string>
     */
    protected static function assistantDirectorsUnderDeputyDirectors(array $ddIds, string $scope): array
    {
        if (! HrmsOrganogram::usesTierTables() || $ddIds === []) {
            return [];
        }

        return HrmsOrgAssistantDirector::query()
            ->active()
            ->whereIn('deputyDirectorId', $ddIds)
            ->when(true, fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
            ->with([
                'deputyDirector.department:id,name',
                'deputyDirector.director.department:id,name',
                'deputyDirector.director.wing.department:id,name',
                'department:id,name',
            ])
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get(['id', 'departmentId', 'sortOrder', 'deputyDirectorId', 'status', 'officeId'])
            ->mapWithKeys(function (HrmsOrgAssistantDirector $row): array {
                $parts = array_filter([
                    $row->deputyDirector?->director?->wing
                        ? HrmsEmployeeOrgPlacement::formatWingLabel($row->deputyDirector->director->wing)
                        : null,
                    $row->deputyDirector?->director?->name,
                    $row->deputyDirector?->name,
                    $row->name,
                ]);

                return [$row->id => implode(' › ', $parts)];
            })
            ->all();
    }

    /**
     * Apply selected reporting seat onto placement FKs and set ROLE_EMPLOYEE.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyReportingSeatToData(array $data, string $level, int $seatId): array
    {
        $preserveRo = $data['orgRegionalOfficeId'] ?? null;
        $preserveSo = $data['orgSubOfficeId'] ?? null;
        $preserveScope = $data['officeScope'] ?? null;

        foreach ([
            'orgWingId',
            'directorId',
            'deputyDirectorId',
            'assistantDirectorId',
        ] as $field) {
            $data[$field] = null;
        }

        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        if (! $field) {
            return $data;
        }

        $data[$field] = $seatId;
        $data['roleLevelCode'] = HrmsNavttcRoleLevels::ROLE_EMPLOYEE;

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            $data['orgHeadId'] = $seatId;
        }

        $data = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($data);

        // Keep only ancestors through the reporting seat level (hierarchy posts).
        $clear = false;
        foreach ([
            HrmsOrganogram::LEVEL_HEAD,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ] as $orderLevel) {
            if ($clear) {
                $clearField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$orderLevel] ?? null;
                if ($clearField) {
                    $data[$clearField] = null;
                }
            }

            if ($orderLevel === $level) {
                $clear = true;
            }
        }

        // Place of Posting selections win over wing-derived office FKs when set.
        if (filled($preserveScope)) {
            $data['officeScope'] = $preserveScope;
        }
        if (filled($preserveRo)) {
            $data['orgRegionalOfficeId'] = $preserveRo;
        }
        if (filled($preserveSo)) {
            $data['orgSubOfficeId'] = $preserveSo;
        }

        if (blank($data['orgHeadId'] ?? null)) {
            $data['orgHeadId'] = HrmsOrganogram::headUnitId();
        }

        return $data;
    }

    /**
     * Validate reporting placement before save.
     *
     * @param  array<string, mixed>  $data
     */
    public static function validateForSave(array $data, ?int $excludeEmployeeId = null): ?string
    {
        $officeScope = is_string($data['officeScope'] ?? null)
            ? $data['officeScope']
            : HrmsOfficeScope::HEAD_OFFICE;

        if (HrmsOfficeScope::isAdminPool($officeScope)) {
            return null;
        }

        $roId = filled($data['orgRegionalOfficeId'] ?? null) ? (int) $data['orgRegionalOfficeId'] : null;
        $soId = filled($data['orgSubOfficeId'] ?? null) ? (int) $data['orgSubOfficeId'] : null;

        if (! self::officeSelectionReady($officeScope, $roId, $soId)) {
            return match ($officeScope) {
                HrmsOfficeScope::REGIONAL_OFFICE => __('Select a regional office.'),
                HrmsOfficeScope::SUB_OFFICE => __('Select a sub office.'),
                default => __('Select Place of Posting.'),
            };
        }

        $orgTypeId = filled($data['reportingOrgTypeId'] ?? null) ? (int) $data['reportingOrgTypeId'] : null;
        $seatId = filled($data['reportingSeatId'] ?? null) ? (int) $data['reportingSeatId'] : null;

        if (! $orgTypeId) {
            return __('Select Org Type.');
        }

        if (! $seatId) {
            return __('Select the occupied seat to report under.');
        }

        $level = self::levelForOrgTypeId($orgTypeId);
        if (! $level) {
            return __('Select a valid Org Type.');
        }

        $options = self::occupiedSeatOptions($level, $officeScope, $roId, $soId, $excludeEmployeeId);
        if (! array_key_exists($seatId, $options) && ! array_key_exists((string) $seatId, $options)) {
            return __('Select an occupied seat. Empty posts cannot be used for reporting placement.');
        }

        return null;
    }

    /**
     * Occupant display names keyed by unit id (for option labels).
     *
     * @param  list<int>  $unitIds
     * @return array<int, string>
     */
    public static function occupantLabelsForUnits(
        string $level,
        array $unitIds,
        ?int $excludeEmployeeId = null,
    ): array {
        $unitIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $unitIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($unitIds === [] || ! Schema::hasTable('hrms_employees')) {
            return [];
        }

        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        $roleCodes = HrmsSeatCapacityService::roleCodesTargetingLevel($level);
        if (! $field || $roleCodes === []) {
            return [];
        }

        $rowsQuery = HrmsEmployee::query()
            ->active()
            ->whereIn($field, $unitIds)
            ->when($excludeEmployeeId, fn ($q) => $q->where('id', '!=', $excludeEmployeeId))
            ->orderBy('id');
        HrmsDesignationPlacement::constrainEmployeesByRoleCodes($rowsQuery, $roleCodes);
        $rows = $rowsQuery->get(['id', 'fullName', $field]);

        $labels = [];
        foreach ($rows as $row) {
            $unitId = (int) $row->{$field};
            if (isset($labels[$unitId])) {
                continue;
            }
            $labels[$unitId] = trim((string) ($row->full_name ?: $row->fullName ?: __('Occupied')));
        }

        return $labels;
    }
}
