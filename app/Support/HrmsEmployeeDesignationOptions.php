<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use Illuminate\Support\Collection;

final class HrmsEmployeeDesignationOptions
{
    /**
     * @param  array<string, mixed>  $placement
     * @return array<string, string> pick value => label
     */
    public static function optionsForForm(
        ?string $roleCode,
        ?int $orgWingId,
        array $placement,
    ): array {
        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return self::catalogOptionsAll();
        }

        if (! $roleCode || ! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return self::catalogOptionsAll();
        }

        if (! HrmsEmployeeRoleOrgPlacement::isPlacementComplete($placement, $roleCode)) {
            return [];
        }

        $role = HrmsNavttcRoleLevels::get($roleCode);
        if (! $role) {
            return [];
        }

        $options = [];
        $labelsSeen = [];

        foreach (self::catalogRows($roleCode, $orgWingId, $placement) as $des) {
            $label = $des->name;
            $norm = strtolower($des->name);
            $labelsSeen[$norm] = true;
            $options['d:'.$des->id] = $label;
        }

        foreach (self::organogramPostOptions($roleCode, $placement) as $pickKey => $label) {
            $plainName = trim((string) preg_replace('/\s*·.*$/', '', $label));
            $norm = strtolower($plainName);
            if ($norm !== '' && isset($labelsSeen[$norm])) {
                continue;
            }
            if ($norm !== '') {
                $labelsSeen[$norm] = true;
            }
            $options[$pickKey] = $label;
        }

        if ($options !== [] && self::shouldPreferOrganogramPostsOnly($roleCode, $placement)) {
            return self::sortOptions(
                array_filter(
                    $options,
                    static fn (string $key): bool => str_starts_with($key, 't:'),
                    ARRAY_FILTER_USE_KEY,
                ),
                $orgWingId,
            );
        }

        return self::sortOptions($options, $orgWingId);
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    private static function shouldPreferOrganogramPostsOnly(?string $roleCode, array $placement): bool
    {
        if (! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return false;
        }

        return filled($placement['orgWingId'] ?? null)
            && filled($placement['directorId'] ?? null);
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, string>
     */
    private static function sortOptions(array $options, ?int $preferredOrgWingId): array
    {
        if (! $preferredOrgWingId) {
            asort($options);

            return $options;
        }

        uasort($options, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $options;
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return array<int, string>
     */
    private static function organogramPostOptions(?string $roleCode, array $placement): array
    {
        $placement = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($placement);
        $options = [];

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR && filled($placement['orgWingId'] ?? null)) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SECTION,
                (int) $placement['orgWingId'],
                HrmsOrganogram::LEVEL_WING,
                HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SECTION, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR && filled($placement['directorId'] ?? null)) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                (int) $placement['directorId'],
                HrmsOrganogram::LEVEL_SECTION,
                HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SUB_SECTION_1, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                (int) $placement['deputyDirectorId'],
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SUB_SECTION_2, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL && filled($placement['orgWingId'] ?? null)) {
            $name = HrmsOrganogramTierBridge::tierNameForLevel(
                HrmsOrganogram::LEVEL_WING,
                (int) $placement['orgWingId'],
            );
            if ($name) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_WING, (int) $placement['orgWingId'])] = $name;
            }
        }

        return $options;
    }

    /**
     * @return array<int, string> tierId => label
     */
    private static function tierPostsUnderParent(
        string $childLevel,
        int $parentTierId,
        string $parentLevel,
        string $filterRoleCode,
    ): array {
        if (HrmsOrganogram::usesTierTables()) {
            return HrmsOrganogramTierBridge::tierOptionsForParent(
                $childLevel,
                $parentTierId,
                HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($childLevel, $filterRoleCode),
            );
        }

        return [];
    }

    private static function pickKeyForTier(string $level, int $tierId): string
    {
        return 't:'.$level.':'.$tierId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function applyTierPickToPlacement(array &$data, string $pick): void
    {
        if (! preg_match('/^t:([^:]+):(\d+)$/', $pick, $matches)) {
            return;
        }

        $level = $matches[1];
        $tierId = (int) $matches[2];
        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;

        if ($field) {
            $data[$field] = $tierId;
        }

        foreach (HrmsOrganogramTierBridge::enrichPlacementFromTierIds($data) as $key => $value) {
            $data[$key] = $value;
        }

        $name = HrmsOrganogramTierBridge::tierNameForLevel($level, $tierId);
        if ($name) {
            $catalogId = HrmsDesignation::query()
                ->active()
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->value('id');

            if ($catalogId) {
                $data['designationId'] = (int) $catalogId;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function resolveDesignationFromOrgPlacement(array &$data): void
    {
        if (filled($data['designationId'] ?? null)) {
            return;
        }

        $roleCode = $data['roleLevelCode'] ?? null;
        if (! is_string($roleCode)) {
            return;
        }

        $targetLevel = HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL[$roleCode] ?? null;
        $field = $targetLevel ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? null) : null;
        $tierId = $field ? ($data[$field] ?? null) : null;

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            $field = 'deputyDirectorId';
            $tierId = $data[$field] ?? null;
            $targetLevel = HrmsOrganogram::LEVEL_SUB_SECTION_1;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT) {
            $field = 'assistantDirectorId';
            $tierId = $data[$field] ?? null;
            $targetLevel = HrmsOrganogram::LEVEL_SUB_SECTION_2;

            if (! filled($tierId)) {
                return;
            }
        }

        if (! filled($tierId) || ! $targetLevel) {
            return;
        }

        $name = HrmsOrganogramTierBridge::tierNameForLevel($targetLevel, (int) $tierId);
        if (! $name) {
            return;
        }

        $catalogId = HrmsDesignation::query()
            ->active()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->value('id');

        if ($catalogId) {
            $data['designationId'] = (int) $catalogId;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function resolvePickIntoData(array &$data, ?string $pick): void
    {
        if (! filled($pick)) {
            return;
        }

        if (str_starts_with($pick, 't:')) {
            self::applyTierPickToPlacement($data, $pick);
            unset($data['designationPick']);

            return;
        }

        if (str_starts_with($pick, 'd:')) {
            $designationId = (int) substr($pick, 2);
            $data['designationId'] = $designationId;

            $designation = HrmsDesignation::query()->find($designationId);
            if ($designation) {
                foreach (HrmsDesignationPlacement::fromRecord($designation) as $field => $value) {
                    if (filled($value)) {
                        $data[$field] = $value;
                    }
                }
            }
        } elseif (is_numeric($pick)) {
            $data['designationId'] = (int) $pick;
        }

        unset($data['designationPick']);
    }

    /**
     * @param  array<string, mixed>|null  $placement
     * @return Collection<int, HrmsDesignation>
     */
    private static function catalogRows(?string $roleCode, ?int $orgWingId, ?array $placement): Collection
    {
        $role = HrmsNavttcRoleLevels::get($roleCode);
        if (! $role) {
            return collect();
        }

        return HrmsDesignation::query()
            ->active()
            ->with(['payScale:id,name'])
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'payScaleId'])
            ->filter(function (HrmsDesignation $des) use ($role, $roleCode): bool {
                if (! HrmsNavttcRoleLevels::designationTitleMatchesRole($des->name, $roleCode)) {
                    return false;
                }

                $bps = HrmsNavttcRoleLevels::parseBpsFromLevel($des->payScaleLabel());
                if ($bps === null) {
                    return true;
                }

                return $bps === $role['bps'];
            })
            ->values();
    }

    /**
     * @return array<string, string>
     */
    private static function catalogOptionsAll(): array
    {
        return HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->orderBy('name', 'asc')
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $d): bool => trim((string) $d->name) !== '')
            ->mapWithKeys(fn (HrmsDesignation $d): array => ['d:'.$d->id => trim((string) $d->name)])
            ->all();
    }

    public static function pickValueForRecord(?string $roleCode, ?int $designationId, array $placement): ?string
    {
        if (! $designationId) {
            return null;
        }

        return 'd:'.$designationId;
    }
}
