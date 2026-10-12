<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use Illuminate\Support\Facades\Schema;

final class NavttcHqHierarchy
{
    /** @var array<string, array{directors: array<string, array{dds: array<string, list<string>>}>}>|null */
    private static ?array $tree = null;

    /**
     * @return array<string, array{directors: array<string, array{dds: array<string, list<string>>}>}>
     */
    public static function data(): array
    {
        if (self::$tree === null) {
            self::$tree = require database_path('seeders/data/navttc_hq_hierarchy.php');
        }

        return self::$tree;
    }

    /**
     * @return list<string>
     */
    public static function hierarchyRoleCodes(): array
    {
        return [
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
            HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
        ];
    }

    public static function isAdPostRole(?string $roleCode): bool
    {
        return $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT;
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        $options = [];
        foreach (self::hierarchyRoleCodes() as $code) {
            $options[$code] = HrmsNavttcRoleLevels::label($code, false, false);
        }

        return $options;
    }

    public static function isHqPostRole(?string $roleCode): bool
    {
        if ($roleCode === null) {
            return false;
        }

        // Include Head seats (Chairman / Executive Director) so designation Org Type
        // Head uses organogram capacity, not the reporting / sanctioned-strength path.
        return in_array($roleCode, self::hierarchyRoleCodes(), true)
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT
            || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN
            || $roleCode === HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR;
    }

    /**
     * Wing options from the database (head-office scope only), keyed by name.
     * Falls back to the static seed if the tier tables are not yet populated.
     *
     * @return array<string, string>
     */
    public static function wingOptions(): array
    {
        if (HrmsOrganogram::usesTierTables()) {
            return HrmsOrgWing::query()
                ->where('status', 'active')
                ->officeScope(HrmsOfficeScope::HEAD_OFFICE)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder'])
                ->mapWithKeys(fn (HrmsOrgWing $wing): array => [
                    (string) $wing->id => (string) ($wing->name ?: '—'),
                ])
                ->all();
        }

        // Fallback: static seed
        $options = [];
        foreach (array_keys(self::data()) as $wing) {
            $options[$wing] = self::wingDisplayName($wing);
        }

        return $options;
    }

    public static function wingDisplayName(string $hierarchyKey): string
    {
        return match ($hierarchyKey) {
            'Director General (A&F)' => 'Admin & Finance',
            'Director General (A&C)' => 'Accreditation & Certification',
            default => $hierarchyKey,
        };
    }

    /**
     * @return array<string, array{id: string, code: string}>
     */
    public static function canonicalWingCodes(): array
    {
        return [
            'Director General (A&F)' => ['id' => 'org-wing-af', 'code' => 'WING-AF'],
            'Director General (P&D)' => ['id' => 'org-wing-pd', 'code' => 'WING-PD'],
            'Director General (S&C)' => ['id' => 'org-wing-sc', 'code' => 'WING-SC'],
            'Director General (A&C)' => ['id' => 'org-wing-ac', 'code' => 'WING-AC'],
        ];
    }

    public static function resolveWingModel(?string $hierarchyKey): ?HrmsOrgWing
    {
        if (! filled($hierarchyKey)) {
            return null;
        }

        // Options are keyed by tier id after department-backed display names.
        if (ctype_digit($hierarchyKey)) {
            return HrmsOrgWing::query()->find((int) $hierarchyKey);
        }

        $externalId = null;
        foreach (self::canonicalWingCodes() as $wingName => $meta) {
            if ($hierarchyKey === $wingName
                || $hierarchyKey === ($meta['id'] ?? null)
                || $hierarchyKey === self::wingDisplayName($wingName)) {
                $externalId = (string) ($meta['id'] ?? '');
                break;
            }
        }

        if ($externalId === null && str_starts_with($hierarchyKey, 'org-wing-')) {
            $externalId = $hierarchyKey;
        }

        if (filled($externalId)) {
            $orgUnitId = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_WING)
                ->where('externalId', $externalId)
                ->value('id');
            if ($orgUnitId) {
                $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $orgUnitId);
                if ($tierId) {
                    return HrmsOrgWing::query()->find($tierId);
                }
            }
        }

        // Fallback: first HQ wing (department-backed display names are no longer unique).
        return HrmsOrgWing::query()
            ->officeScope(HrmsOfficeScope::HEAD_OFFICE)
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->first();
    }

    /**
     * Director options under the given wing, from the database.
     * Falls back to the static seed if tier tables are not populated.
     *
     * @return array<string, string>
     */
    public static function directorOptions(?string $wing): array
    {
        if (! filled($wing)) {
            return [];
        }

        if (HrmsOrganogram::usesTierTables()) {
            $wingModel = self::resolveWingModel($wing);
            if (! $wingModel) {
                return [];
            }

            return HrmsOrgDirector::query()
                ->where('status', 'active')
                ->where('wingId', $wingModel->id)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'wingId'])
                ->mapWithKeys(fn (HrmsOrgDirector $director): array => [
                    (string) $director->id => (string) ($director->name ?: '—'),
                ])
                ->all();
        }

        // Fallback: static seed
        if (! isset(self::data()[$wing])) {
            return [];
        }

        $options = [];
        foreach (array_keys(self::data()[$wing]['directors']) as $director) {
            $options[$director] = $director;
        }

        return $options;
    }

    public static function resolveDirectorModel(?string $hierarchyKey, ?HrmsOrgWing $wing = null): ?HrmsOrgDirector
    {
        if (! filled($hierarchyKey)) {
            return null;
        }

        if (ctype_digit($hierarchyKey)) {
            $query = HrmsOrgDirector::query()->whereKey((int) $hierarchyKey);
            if ($wing) {
                $query->where('wingId', $wing->id);
            }

            return $query->first();
        }

        // Synthetic mirror key: org-dir-{hrms_org_directors.id}
        if (str_starts_with($hierarchyKey, 'org-dir-')) {
            $suffix = substr($hierarchyKey, strlen('org-dir-'));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $query = HrmsOrgDirector::query()->whereKey((int) $suffix);
                if ($wing) {
                    $query->where('wingId', $wing->id);
                }

                $bySynthetic = $query->first();
                if ($bySynthetic) {
                    return $bySynthetic;
                }
            }
        }

        // Legacy seed labels: map via org_units.externalId (tier no longer stores externalId).
        $orgUnitId = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->where(function ($q) use ($hierarchyKey): void {
                $q->where('externalId', $hierarchyKey)
                    ->orWhere('name', $hierarchyKey);
            })
            ->when(
                $wing,
                function ($q) use ($wing): void {
                    $wingOrgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier(
                        HrmsOrganogram::LEVEL_WING,
                        (int) $wing->id,
                    );
                    if ($wingOrgUnitId) {
                        $q->where('parentId', $wingOrgUnitId);
                    }
                },
            )
            ->value('id');

        if ($orgUnitId) {
            $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $orgUnitId);
            if ($tierId) {
                return HrmsOrgDirector::query()->find($tierId);
            }
        }

        return null;
    }

    /**
     * Deputy Director options under the given wing+director, from the database.
     * Falls back to the static seed if tier tables are not populated.
     *
     * @return array<string, string>
     */
    public static function ddOptions(?string $wing, ?string $director): array
    {
        if (! filled($wing) || ! filled($director)) {
            return [];
        }

        if (HrmsOrganogram::usesTierTables()) {
            $wingModel = self::resolveWingModel($wing);
            if (! $wingModel) {
                return [];
            }

            $section = self::resolveDirectorModel($director, $wingModel);

            if (! $section) {
                return [];
            }

            return HrmsOrgDeputyDirector::query()
                ->where('status', 'active')
                ->where('directorId', $section->id)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'directorId'])
                ->mapWithKeys(fn (HrmsOrgDeputyDirector $dd): array => [
                    (string) $dd->id => (string) ($dd->name ?: '—'),
                ])
                ->all();
        }

        // Fallback: static seed
        $directors = self::data()[$wing]['directors'] ?? [];
        if (! isset($directors[$director])) {
            return [];
        }

        $options = [];
        foreach (array_keys($directors[$director]['dds']) as $dd) {
            $options[$dd] = $dd;
        }

        return $options;
    }

    public static function resolveDeputyDirectorModel(
        ?string $hierarchyKey,
        ?HrmsOrgDirector $section = null,
    ): ?HrmsOrgDeputyDirector {
        if (! filled($hierarchyKey)) {
            return null;
        }

        if (ctype_digit($hierarchyKey)) {
            $query = HrmsOrgDeputyDirector::query()->whereKey((int) $hierarchyKey);
            if ($section) {
                $query->where('directorId', $section->id);
            }

            return $query->first();
        }

        if (str_starts_with($hierarchyKey, 'org-dd-')) {
            $suffix = substr($hierarchyKey, strlen('org-dd-'));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $query = HrmsOrgDeputyDirector::query()->whereKey((int) $suffix);
                if ($section) {
                    $query->where('directorId', $section->id);
                }

                $bySynthetic = $query->first();
                if ($bySynthetic) {
                    return $bySynthetic;
                }
            }
        }

        $orgUnitId = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
            ->where(function ($q) use ($hierarchyKey): void {
                $q->where('externalId', $hierarchyKey)
                    ->orWhere('name', $hierarchyKey);
            })
            ->when(
                $section,
                function ($q) use ($section): void {
                    $sectionOrgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier(
                        HrmsOrganogram::LEVEL_SECTION,
                        (int) $section->id,
                    );
                    if ($sectionOrgUnitId) {
                        $q->where('parentId', $sectionOrgUnitId);
                    }
                },
            )
            ->value('id');

        if ($orgUnitId) {
            $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $orgUnitId);
            if ($tierId) {
                return HrmsOrgDeputyDirector::query()->find($tierId);
            }
        }

        return null;
    }

    public static function resolveAssistantDirectorModel(
        ?string $hierarchyKey,
        ?HrmsOrgDeputyDirector $deputyDirector = null,
    ): ?HrmsOrgAssistantDirector {
        if (! filled($hierarchyKey)) {
            return null;
        }

        if (ctype_digit($hierarchyKey)) {
            $query = HrmsOrgAssistantDirector::query()->whereKey((int) $hierarchyKey);
            if ($deputyDirector) {
                $query->where('deputyDirectorId', $deputyDirector->id);
            }

            return $query->first();
        }

        if (str_starts_with($hierarchyKey, 'org-ad-')) {
            $suffix = substr($hierarchyKey, strlen('org-ad-'));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $query = HrmsOrgAssistantDirector::query()->whereKey((int) $suffix);
                if ($deputyDirector) {
                    $query->where('deputyDirectorId', $deputyDirector->id);
                }

                $bySynthetic = $query->first();
                if ($bySynthetic) {
                    return $bySynthetic;
                }
            }
        }

        $orgUnitId = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_2)
            ->where(function ($q) use ($hierarchyKey): void {
                $q->where('externalId', $hierarchyKey)
                    ->orWhere('name', $hierarchyKey);
            })
            ->when(
                $deputyDirector,
                function ($q) use ($deputyDirector): void {
                    $ddOrgUnitId = HrmsOrganogramTierBridge::orgUnitIdForTier(
                        HrmsOrganogram::LEVEL_SUB_SECTION_1,
                        (int) $deputyDirector->id,
                    );
                    if ($ddOrgUnitId) {
                        $q->where('parentId', $ddOrgUnitId);
                    }
                },
            )
            ->value('id');

        if ($orgUnitId) {
            $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $orgUnitId);
            if ($tierId) {
                return HrmsOrgAssistantDirector::query()->find($tierId);
            }
        }

        return null;
    }

    /**
     * AD post options under the given wing+director+dd, from the database.
     * Falls back to the static seed if tier tables are not populated.
     *
     * @return array<string, string>
     */
    public static function adOptions(?string $wing, ?string $director, ?string $dd): array
    {
        if (! filled($wing) || ! filled($director) || ! filled($dd)) {
            return [];
        }

        if (HrmsOrganogram::usesTierTables()) {
            $wingModel = self::resolveWingModel($wing);
            if (! $wingModel) {
                return [];
            }

            $section = self::resolveDirectorModel($director, $wingModel);

            if (! $section) {
                return [];
            }

            $ddModel = self::resolveDeputyDirectorModel($dd, $section);

            if (! $ddModel) {
                return [];
            }

            return HrmsOrgAssistantDirector::query()
                ->where('status', 'active')
                ->where('deputyDirectorId', $ddModel->id)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'deputyDirectorId'])
                ->mapWithKeys(fn (HrmsOrgAssistantDirector $ad): array => [
                    (string) $ad->id => (string) ($ad->name ?: '—'),
                ])
                ->all();
        }

        // Fallback: static seed
        $ads = self::data()[$wing]['directors'][$director]['dds'][$dd] ?? null;
        if ($ads === null) {
            return [];
        }

        $options = [];
        foreach ($ads as $ad) {
            $options[$ad] = $ad;
        }

        return $options;
    }

    public static function ddHasAdPosts(?string $wing, ?string $director, ?string $dd): bool
    {
        return self::adOptions($wing, $director, $dd) !== [];
    }

    public static function resolvedDesignation(
        ?string $roleCode,
        ?string $wing,
        ?string $director,
        ?string $dd,
        ?string $adPost,
    ): ?string {
        return match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => filled($wing) ? $wing : null,
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => filled($director) ? $director : null,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => filled($dd) ? $dd : null,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT => filled($adPost) ? $adPost : null,
            default => null,
        };
    }

    public static function resolvedSummaryLabel(
        ?string $roleCode,
        ?string $wing,
        ?string $director,
        ?string $dd,
        ?string $adPost,
    ): ?string {
        if (! self::isSelectionComplete($roleCode, $wing, $director, $dd, $adPost)) {
            return null;
        }

        return HrmsNavttcRoleLevels::label($roleCode, false, false);
    }

    public static function isSelectionComplete(
        ?string $roleCode,
        ?string $wing,
        ?string $director,
        ?string $dd,
        ?string $adPost,
    ): bool {
        if (! self::isHqPostRole($roleCode)) {
            return false;
        }

        return match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => filled($wing)
                && array_key_exists($wing, self::wingOptions()),
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => filled($wing) && filled($director)
                && array_key_exists($director, self::directorOptions($wing)),
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => filled($wing) && filled($director) && filled($dd)
                && array_key_exists($dd, self::ddOptions($wing, $director)),
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT => filled($wing)
                && filled($director)
                && filled($dd)
                && filled($adPost)
                && self::ddHasAdPosts($wing, $director, $dd)
                && array_key_exists($adPost, self::adOptions($wing, $director, $dd)),
            default => false,
        };
    }

    public static function validateSelection(
        ?string $roleCode,
        ?string $wing,
        ?string $director,
        ?string $dd,
        ?string $adPost,
    ): ?string {
        if (! self::isHqPostRole($roleCode)) {
            return null;
        }

        // Wing must exist in available options
        $wingOptions = self::wingOptions();
        if (! filled($wing) || ! array_key_exists($wing, $wingOptions)) {
            return 'Select a Director General wing.';
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL) {
            return null;
        }

        // Director must exist under chosen wing
        $directorOptions = self::directorOptions($wing);
        if (! filled($director) || ! array_key_exists($director, $directorOptions)) {
            return 'Select a Director under this wing.';
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            return null;
        }

        // DD must exist under chosen director
        $ddOptions = self::ddOptions($wing, $director);
        if (! filled($dd) || ! array_key_exists($dd, $ddOptions)) {
            return 'Select a Deputy Director post.';
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            return null;
        }

        if (! self::isAdPostRole($roleCode)) {
            return null;
        }

        if (! self::ddHasAdPosts($wing, $director, $dd)) {
            return 'No AD posts exist under the selected DD.';
        }

        // AD post must exist under chosen DD
        $adOptions = self::adOptions($wing, $director, $dd);
        if (! filled($adPost) || ! array_key_exists($adPost, $adOptions)) {
            return 'Select an AD post under the chosen DD.';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildOrgTreeSeed(): array
    {
        $wingCodes = self::canonicalWingCodes();

        // Organization module: tier display name = department (ED / DG / Dir / DD / AD).
        // Stable `id` keys remain on the org_units mirror only (not on tier tables).
        $head = [
            'id' => 'org-head',
            'name' => 'ED',
            'level' => 'head',
            'children' => [],
        ];

        foreach (self::data() as $wingName => $wingNode) {
            $meta = $wingCodes[$wingName] ?? [
                'id' => 'org-wing-'.self::slug($wingName),
                'code' => 'WING-'.strtoupper(self::slug($wingName)),
            ];

            $wingChild = [
                'id' => $meta['id'],
                'code' => $meta['code'],
                'name' => 'DG',
                'level' => 'wing',
                'children' => [],
            ];

            foreach ($wingNode['directors'] as $directorName => $directorNode) {
                $sectionPath = $wingName.'|'.$directorName;
                $sectionChild = [
                    'id' => $meta['id'].'-'.self::slug($directorName),
                    'code' => self::orgCode('RO', $sectionPath),
                    'name' => 'Dir',
                    'level' => 'section',
                    'children' => [],
                ];

                foreach ($directorNode['dds'] as $ddName => $adPosts) {
                    $ddPath = $sectionPath.'|'.$ddName;
                    $ddChild = [
                        'id' => $sectionChild['id'].'-'.self::slug($ddName),
                        'code' => self::orgCode('DD', $ddPath),
                        'name' => 'DD',
                        'level' => 'sub_section_1',
                        'children' => [],
                    ];

                    foreach ($adPosts as $adName) {
                        $ddChild['children'][] = [
                            'id' => $ddChild['id'].'-'.self::slug($adName),
                            'code' => self::orgCode('AD', $ddPath.'|'.$adName),
                            'name' => 'AD',
                            'level' => 'sub_section_2',
                        ];
                    }

                    $sectionChild['children'][] = $ddChild;
                }

                $wingChild['children'][] = $sectionChild;
            }

            $head['children'][] = $wingChild;
        }

        return $head;
    }

    public static function syncDesignations(): void
    {
        $headId = HrmsOrganogram::headUnitId();

        foreach (self::data() as $wingName => $wingNode) {
            $wing = self::resolveWingModel($wingName);
            if (! $wing) {
                continue;
            }

            self::upsertDesignation($wingName, HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL, [
                'orgHeadId' => $headId,
                'orgWingId' => $wing->id,
                'directorId' => null,
                'deputyDirectorId' => null,
                'assistantDirectorId' => null,
            ]);

            foreach ($wingNode['directors'] as $directorName => $directorNode) {
                $section = self::resolveDirectorModel($directorName, $wing);

                self::upsertDesignation($directorName, HrmsNavttcRoleLevels::ROLE_DIRECTOR, [
                    'orgHeadId' => $headId,
                    'orgWingId' => $wing->id,
                    'directorId' => $section?->id,
                    'deputyDirectorId' => null,
                    'assistantDirectorId' => null,
                ]);

                if (! $section) {
                    continue;
                }

                foreach ($directorNode['dds'] as $ddName => $adPosts) {
                    $dd = self::resolveDeputyDirectorModel($ddName, $section);

                    self::upsertDesignation($ddName, HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR, [
                        'orgHeadId' => $headId,
                        'orgWingId' => $wing->id,
                        'directorId' => $section->id,
                        'deputyDirectorId' => $dd?->id,
                        'assistantDirectorId' => null,
                    ]);

                    if (! $dd) {
                        continue;
                    }

                    foreach ($adPosts as $adName) {
                        $ad = self::resolveAssistantDirectorModel($adName, $dd);

                        self::upsertDesignation($adName, HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR, [
                            'orgHeadId' => $headId,
                            'orgWingId' => $wing->id,
                            'directorId' => $section->id,
                            'deputyDirectorId' => $dd->id,
                            'assistantDirectorId' => $ad?->id,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * @param  array<string, int|null>  $placement
     */
    private static function upsertDesignation(string $name, string $roleLevelCode, array $placement): void
    {
        // Only attach organogram placement to existing employment designations.
        // Do not create org-only titles without an employment type.
        $designation = HrmsDesignation::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where(function ($q): void {
                $q->whereNotNull('employeeTypeId')
                    ->orWhereHas('employeeTypes');
            })
            ->orderBy('id')
            ->first();

        if (! $designation) {
            return;
        }

        $payload = [
            'status' => 'active',
        ];

        $orgTypeId = HrmsDesignationPlacement::orgTypeIdForRoleCode($roleLevelCode);
        if ($orgTypeId !== null && Schema::hasColumn($designation->getTable(), 'orgTypeId')) {
            $payload['orgTypeId'] = $orgTypeId;
        }

        $designation->fill($payload)->save();
    }

    private static function slug(string $value): string
    {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $value));
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'node';
    }

    private static function orgCode(string $prefix, string $uniquePath): string
    {
        $hash = strtoupper(substr(md5($uniquePath), 0, 8));

        return substr($prefix.'-'.$hash, 0, 40);
    }
}
