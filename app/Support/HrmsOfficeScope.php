<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOffice;

final class HrmsOfficeScope
{
    public const HEAD_OFFICE = 'head_office';

    public const REGIONAL_OFFICE = 'regional_office';

    public const SUB_OFFICE = 'sub_office';

    public const ADMIN_POOL = 'admin_pool';

    /**
     * Wing create/edit UI only — expands to regional_office or sub_office on save.
     */
    public const REGIONAL_AND_SUB = 'regional_and_sub';

    /**
     * Fallback when hrms_offices is empty / unavailable.
     *
     * @return array<int, array{id: string, name: string}>
     */
    private static function fallbackDropdownOptions(): array
    {
        return [
            ['id' => self::HEAD_OFFICE, 'name' => __('Head Office')],
            ['id' => self::REGIONAL_OFFICE, 'name' => __('Regional Office')],
            ['id' => self::SUB_OFFICE, 'name' => __('Sub Office')],
        ];
    }

    /**
     * Fallback for Wings Office type when hrms_offices has no wing rows.
     *
     * @return array<int, array{id: string, name: string}>
     */
    private static function fallbackWingCreateDropdownOptions(): array
    {
        return [
            ['id' => self::HEAD_OFFICE, 'name' => __('Head Office')],
            ['id' => self::REGIONAL_OFFICE, 'name' => __('Regional Office')],
            ['id' => self::SUB_OFFICE, 'name' => __('Sub Office')],
        ];
    }

    /**
     * Wing create/edit Office type — loaded from hrms_offices.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingCreateDropdownOptions(): array
    {
        $fromDb = HrmsOffice::wingTypeDropdownOptions();

        return $fromDb !== [] ? $fromDb : self::fallbackWingCreateDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function wingCreateScopeValues(): array
    {
        $ids = array_column(self::wingCreateDropdownOptions(), 'id');

        return $ids !== [] ? array_values($ids) : [
            self::HEAD_OFFICE,
            self::REGIONAL_OFFICE,
            self::SUB_OFFICE,
        ];
    }

    /**
     * Whether a wing-style Office type needs a Regional / Sub Office parent picker.
     * Accepts separate regional_office / sub_office UI values and legacy regional_and_sub.
     */
    public static function isRegionalAndSubUi(?string $scope): bool
    {
        return in_array((string) ($scope ?? ''), [
            self::REGIONAL_AND_SUB,
            self::REGIONAL_OFFICE,
            self::SUB_OFFICE,
        ], true);
    }

    /**
     * Map wing form UI office type + selected parent org-unit to a stored officeScope.
     */
    public static function resolveWingStoredScope(?string $uiScope, ?int $parentOrgUnitId): string
    {
        $uiScope = (string) ($uiScope ?? self::HEAD_OFFICE);

        if ($uiScope === self::HEAD_OFFICE || $uiScope === self::ADMIN_POOL) {
            // Legacy Admin Pool forms map to Head Office hierarchy.
            return self::HEAD_OFFICE;
        }

        // Explicit UI selections: trust the chosen office type (options are filtered).
        if ($uiScope === self::REGIONAL_OFFICE || $uiScope === self::SUB_OFFICE) {
            return $uiScope;
        }

        // Legacy combined Regional & Sub UI: infer from selected parent.
        if ($uiScope === self::REGIONAL_AND_SUB) {
            if ($parentOrgUnitId) {
                $parentLevel = \App\Models\HrmsOrgUnit::query()->whereKey($parentOrgUnitId)->value('level');
                if ($parentLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
                    return self::SUB_OFFICE;
                }
                if ($parentLevel === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
                    return self::REGIONAL_OFFICE;
                }
            }

            return self::REGIONAL_OFFICE;
        }

        return self::HEAD_OFFICE;
    }

    /**
     * Branch parent options for the selected wing-style Office type.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingBranchOptionsForUiScope(?string $uiScope): array
    {
        return match ((string) ($uiScope ?? '')) {
            self::REGIONAL_OFFICE => self::wingRegionalBranchOptions(),
            self::SUB_OFFICE => self::wingSubOfficeBranchOptions(),
            // Legacy combined UI value (no longer offered in dropdowns).
            self::REGIONAL_AND_SUB => self::wingRegionalSubBranchOptions(),
            default => [],
        };
    }

    /**
     * Label for the wing-style Regional / Sub parent picker.
     */
    public static function wingBranchParentLabelForUiScope(?string $uiScope): string
    {
        return match ((string) ($uiScope ?? '')) {
            self::REGIONAL_OFFICE => __('Regional Office'),
            self::SUB_OFFICE => __('Sub Office'),
            default => __('Regional / Sub Office'),
        };
    }

    /**
     * Expected hrms_org_units.level for the wing-style branch parent, when scoped.
     */
    public static function expectedBranchParentLevel(?string $uiScope): ?string
    {
        return match ((string) ($uiScope ?? '')) {
            self::REGIONAL_OFFICE => HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
            self::SUB_OFFICE => HrmsOrganogram::LEVEL_SUB_OFFICE,
            default => null,
        };
    }

    /**
     * Regional Office-only picker for wings.
     * Format: "RO (Lahore)"
     * Option ids are hrms_org_units.id values.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingRegionalBranchOptions(): array
    {
        $options = [];

        $regionals = \App\Models\HrmsOrgRegionalOffice::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        foreach ($regionals as $ro) {
            $roOrgId = self::resolveOrgUnitIdForTier(
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                (int) $ro->id,
                (string) $ro->name,
            );

            if (! $roOrgId) {
                continue;
            }

            $options[] = [
                'id' => (string) $roOrgId,
                'name' => self::formatWingBranchOfficeLabel((string) $ro->name, 'RO'),
            ];
        }

        return $options;
    }

    /**
     * Sub Office picker for wings.
     * Format: "RO (Lahore) — SO (Multan)"
     * Option ids are hrms_org_units.id values (sub-office org units).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingSubOfficeBranchOptions(): array
    {
        $options = [];

        $regionals = \App\Models\HrmsOrgRegionalOffice::query()
            ->active()
            ->with(['subOffices' => fn ($q) => $q->active()->orderBy('sortOrder')->orderBy('name')])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        foreach ($regionals as $ro) {
            $roLabel = self::formatWingBranchOfficeLabel((string) $ro->name, 'RO');

            foreach ($ro->subOffices as $so) {
                $soOrgId = self::resolveOrgUnitIdForTier(
                    HrmsOrganogram::LEVEL_SUB_OFFICE,
                    (int) $so->id,
                    (string) $so->name,
                );

                if (! $soOrgId) {
                    continue;
                }

                $soLabel = self::formatWingBranchOfficeLabel((string) $so->name, 'SO');
                $options[] = [
                    'id' => (string) $soOrgId,
                    'name' => $roLabel.' — '.$soLabel,
                ];
            }
        }

        return $options;
    }

    /**
     * Combined Regional / Sub Office picker (legacy).
     * Format when SO exists: "RO (Lahore) — SO (Multan)"
     * Format when RO has no SO: "RO (Lahore)"
     * Option ids are hrms_org_units.id values.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingRegionalSubBranchOptions(): array
    {
        $options = [];

        $regionals = \App\Models\HrmsOrgRegionalOffice::query()
            ->active()
            ->with(['subOffices' => fn ($q) => $q->active()->orderBy('sortOrder')->orderBy('name')])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        foreach ($regionals as $ro) {
            $roLabel = self::formatWingBranchOfficeLabel((string) $ro->name, 'RO');
            $activeSubs = $ro->subOffices;

            if ($activeSubs->isNotEmpty()) {
                foreach ($activeSubs as $so) {
                    $soOrgId = self::resolveOrgUnitIdForTier(
                        HrmsOrganogram::LEVEL_SUB_OFFICE,
                        (int) $so->id,
                        (string) $so->name,
                    );

                    if (! $soOrgId) {
                        continue;
                    }

                    $soLabel = self::formatWingBranchOfficeLabel((string) $so->name, 'SO');
                    $options[] = [
                        'id' => (string) $soOrgId,
                        'name' => $roLabel.' — '.$soLabel,
                    ];
                }

                continue;
            }

            $roOrgId = self::resolveOrgUnitIdForTier(
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                (int) $ro->id,
                (string) $ro->name,
            );

            if (! $roOrgId) {
                continue;
            }

            $options[] = [
                'id' => (string) $roOrgId,
                'name' => $roLabel,
            ];
        }

        return $options;
    }

    /**
     * Ensure labels look like "RO (Lahore)" / "SO (Multan)".
     */
    public static function formatOfficeBranchLabel(string $name, string $prefix): string
    {
        return self::formatWingBranchOfficeLabel($name, $prefix);
    }

    /**
     * Combined RO + SO picker label: "RO (Karachi) — SO (Larkana)".
     */
    public static function formatRegionalSubOfficeOptionLabel(string $regionalName, string $subOfficeName): string
    {
        return self::formatWingBranchOfficeLabel($regionalName, 'RO')
            .' — '
            .self::formatWingBranchOfficeLabel($subOfficeName, 'SO');
    }

    /**
     * Ensure labels look like "RO (Lahore)" / "SO (Multan)".
     */
    private static function formatWingBranchOfficeLabel(string $name, string $prefix): string
    {
        $name = trim($name);
        if ($name === '') {
            return $prefix;
        }

        $upper = strtoupper($prefix);
        // Already "RO (Lahore)" / "SO (Multan)" — keep as-is.
        if (preg_match('/^'.preg_quote($upper, '/').'\s*\(/i', $name) === 1) {
            return $name;
        }

        // Strip a bare "RO" / "SO" prefix then wrap.
        $stripped = preg_replace('/^'.preg_quote($upper, '/').'\s*[-:]?\s*/i', '', $name) ?? $name;
        $stripped = trim($stripped, " \t\n\r\0\x0B()-");

        if ($stripped === '') {
            return $upper;
        }

        // If already wrapped in parentheses only, keep inner text.
        if (preg_match('/^\((.+)\)$/', $stripped, $m) === 1) {
            $stripped = trim($m[1]);
        }

        return $upper.' ('.$stripped.')';
    }

    private static function resolveOrgUnitIdForTier(string $level, int $tierId, string $name): ?int
    {
        $orgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier($level, $tierId);
        if ($orgUnitId) {
            return $orgUnitId;
        }

        $fallback = \App\Models\HrmsOrgUnit::query()
            ->where('level', $level)
            ->where('name', $name)
            ->value('id');

        return $fallback !== null ? (int) $fallback : null;
    }

    /**
     * UI office-type value for an existing wing / allocation row.
     * Stored regional_office / sub_office map 1:1 to the separate Office type options.
     */
    public static function wingUiScopeFromStored(?string $storedScope): string
    {
        if (in_array($storedScope, [self::REGIONAL_OFFICE, self::SUB_OFFICE], true)) {
            return (string) $storedScope;
        }

        if ($storedScope === self::REGIONAL_AND_SUB) {
            return self::REGIONAL_OFFICE;
        }

        if ($storedScope === self::ADMIN_POOL) {
            return self::HEAD_OFFICE;
        }

        return self::HEAD_OFFICE;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        $fromDb = HrmsOffice::typeValues();

        return $fromDb !== [] ? $fromDb : array_column(self::fallbackDropdownOptions(), 'id');
    }

    /**
     * Office types from hrms_offices (active rows), for all portal dropdowns.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function dropdownOptions(): array
    {
        $fromDb = HrmsOffice::typeDropdownOptions();

        return $fromDb !== [] ? $fromDb : self::fallbackDropdownOptions();
    }

    /**
     * Office types available on employee Posting Details (same as {@see dropdownOptions()}).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function postingDropdownOptions(): array
    {
        return self::dropdownOptions();
    }

    public static function isAdminPool(?string $scope): bool
    {
        return $scope === self::ADMIN_POOL;
    }

    /**
     * Head Office and Admin Pool share HQ / head-office hierarchy behaviour.
     */
    public static function isHeadOfficeLike(?string $scope): bool
    {
        $scope = filled($scope) ? (string) $scope : self::HEAD_OFFICE;

        return $scope === self::HEAD_OFFICE || self::isAdminPool($scope);
    }

    /**
     * Organogram tiers are shared with Head Office for Admin Pool.
     */
    public static function organogramScope(?string $scope): string
    {
        if (self::isAdminPool($scope) || ! filled($scope)) {
            return self::HEAD_OFFICE;
        }

        return (string) $scope;
    }

    public static function usesPeriodFields(?string $scope): bool
    {
        return true;
    }

    /**
     * Organogram office types shown in Office type dropdowns.
     *
     * @return list<string>
     */
    public static function organogramScopeValues(): array
    {
        return self::values();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function organogramDropdownOptions(): array
    {
        return self::dropdownOptions();
    }

    /**
     * @deprecated Prefer {@see organogramScopeValues()} — kept for callers that still mean HQ+Regional only.
     *
     * @return list<string>
     */
    public static function hqRegionalScopeValues(): array
    {
        return [
            self::HEAD_OFFICE,
            self::REGIONAL_OFFICE,
        ];
    }

    /**
     * @deprecated Prefer {@see organogramDropdownOptions()}.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function hqRegionalDropdownOptions(): array
    {
        return array_values(array_filter(
            self::dropdownOptions(),
            static fn (array $option): bool => in_array($option['id'], self::hqRegionalScopeValues(), true),
        ));
    }

    /**
     * @return list<string>
     */
    public static function wingScopeValues(): array
    {
        return self::wingCreateScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingDropdownOptions(): array
    {
        return self::wingCreateDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function sectionScopeValues(): array
    {
        return self::wingCreateScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function sectionDropdownOptions(): array
    {
        return self::wingCreateDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function deputyDirectorScopeValues(): array
    {
        return self::wingCreateScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function deputyDirectorDropdownOptions(): array
    {
        return self::wingCreateDropdownOptions();
    }

    /**
     * Assistant Directors share the same Office type UI as Wings / Directors / DDs.
     *
     * @return list<string>
     */
    public static function assistantDirectorScopeValues(): array
    {
        return self::wingCreateScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function assistantDirectorDropdownOptions(): array
    {
        return self::wingCreateDropdownOptions();
    }

    /**
     * Resolve catalog office id for a stored scope string.
     */
    public static function officeIdForScope(?string $scope): ?int
    {
        if (! filled($scope)) {
            return null;
        }

        $scope = (string) $scope;
        // Legacy Admin Pool maps to Head Office after catalog removal.
        if ($scope === self::ADMIN_POOL) {
            $scope = self::HEAD_OFFICE;
        }

        return HrmsOffice::idForType($scope);
    }

    /**
     * Type string for an office catalog id.
     */
    public static function typeFromOfficeId(?int $officeId): ?string
    {
        if (! $officeId) {
            return null;
        }

        $type = HrmsOffice::query()->whereKey($officeId)->value('type');

        return filled($type) ? (string) $type : null;
    }

    /**
     * Constrain query by officeId matching a type code (or Regional & Sub → RO|SO ids).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>|\Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>|\Illuminate\Database\Query\Builder
     */
    public static function constrainQueryToType($query, ?string $type, string $column = 'officeId')
    {
        if (! filled($type)) {
            return $query;
        }

        $type = (string) $type;

        if ($type === self::REGIONAL_AND_SUB) {
            $ids = array_values(array_filter([
                self::officeIdForScope(self::REGIONAL_OFFICE),
                self::officeIdForScope(self::SUB_OFFICE),
            ]));

            return $ids === []
                ? $query->whereRaw('0 = 1')
                : $query->whereIn($column, $ids);
        }

        $id = self::officeIdForScope($type);

        return $id === null
            ? $query->whereRaw('0 = 1')
            : $query->where($column, $id);
    }

    /**
     * Map officeScope in a write payload to officeId and remove officeScope (DB column retired).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function syncOfficeIdOnPayload(array $payload): array
    {
        if (! array_key_exists('officeScope', $payload) && array_key_exists('officeId', $payload)) {
            return $payload;
        }

        if (array_key_exists('officeScope', $payload)) {
            $payload['officeId'] = self::officeIdForScope(
                filled($payload['officeScope'] ?? null) ? (string) $payload['officeScope'] : null
            );
            unset($payload['officeScope']);
        }

        return $payload;
    }

    /**
     * For employee postings: map officeScope form value onto placeOfPostingId (catalog FK).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function syncCentreIdOnPostingPayload(array $payload): array
    {
        return self::syncPlaceOfPostingIdOnPostingPayload($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function syncPlaceOfPostingIdOnPostingPayload(array $payload): array
    {
        if (array_key_exists('officeScope', $payload)) {
            $payload['placeOfPostingId'] = self::officeIdForScope(
                filled($payload['officeScope'] ?? null) ? (string) $payload['officeScope'] : null
            );
            unset($payload['officeScope']);
        }

        // Legacy key from older callers.
        if (array_key_exists('centreId', $payload) && ! array_key_exists('placeOfPostingId', $payload)) {
            $payload['placeOfPostingId'] = $payload['centreId'];
        }
        unset($payload['centreId']);

        return $payload;
    }

    public static function label(?string $scope): string
    {
        if (! filled($scope)) {
            return '—';
        }

        foreach (self::dropdownOptions() as $option) {
            if ($option['id'] === $scope) {
                return $option['name'];
            }
        }

        return match ($scope) {
            self::HEAD_OFFICE => __('Head Office'),
            self::REGIONAL_OFFICE => __('Regional Office'),
            self::SUB_OFFICE => __('Sub Office'),
            self::ADMIN_POOL => __('Admin Pool'),
            self::REGIONAL_AND_SUB => __('Regional & Sub Office'),
            default => '—',
        };
    }

    /**
     * Theme badge classes for office-type chips (list / detail UI).
     */
    public static function badgeClasses(?string $scope): string
    {
        // Theme accent tokens from resources/assets/scss/_variables.scss
        // (primary/secondary are the same blue here — do not pair them.)
        return match ((string) ($scope ?? '')) {
            self::HEAD_OFFICE => 'badge bg-primary/10 text-primary',
            self::REGIONAL_OFFICE => 'badge bg-info/10 text-info',
            self::SUB_OFFICE => 'badge bg-warning/10 text-warning',
            self::ADMIN_POOL => 'badge bg-purplemain/10 text-purplemain',
            self::REGIONAL_AND_SUB => 'badge bg-success/10 text-success',
            default => 'badge bg-light text-defaulttextcolor',
        };
    }

    /**
     * Filament badge color name for office type.
     */
    public static function filamentBadgeColor(?string $scope): string
    {
        return match ((string) ($scope ?? '')) {
            self::HEAD_OFFICE => 'primary',
            self::REGIONAL_OFFICE => 'info',
            self::SUB_OFFICE => 'warning',
            self::ADMIN_POOL => 'purple',
            self::REGIONAL_AND_SUB => 'success',
            default => 'gray',
        };
    }

    public static function parentLevelForWing(string $scope): ?string
    {
        return match ($scope) {
            self::HEAD_OFFICE, self::ADMIN_POOL => HrmsOrganogram::LEVEL_HEAD,
            self::REGIONAL_OFFICE => HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
            self::SUB_OFFICE => HrmsOrganogram::LEVEL_SUB_OFFICE,
            default => null,
        };
    }
}
