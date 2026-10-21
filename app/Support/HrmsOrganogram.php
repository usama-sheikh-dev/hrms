<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgWing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class HrmsOrganogram
{
    public const LEVEL_HEAD = 'head';

    public const LEVEL_REGIONAL_OFFICE = 'regional_office';

    public const LEVEL_SUB_OFFICE = 'sub_office';

    public const LEVEL_WING = 'wing';

    public const LEVEL_SECTION = 'section';

    public const LEVEL_SUB_SECTION_1 = 'sub_section_1';

    public const LEVEL_SUB_SECTION_2 = 'sub_section_2';

    public const DEFAULT_HEAD_EXTERNAL_ID = 'org-head';

    /**
     * Seeded HQ wing names that must not be deleted from the organogram UI.
     *
     * @var list<string>
     */
    public const CANONICAL_WING_NAMES = [
        'Admin & Finance',
        'Director General (P&D)',
        'Director General (S&C)',
        'Accreditation & Certification',
    ];

    /** @deprecated Prefer {@see CANONICAL_WING_NAMES}; kept for legacy mirror keys. */
    public const CANONICAL_WING_EXTERNAL_IDS = [
        'org-wing-pd',
        'org-wing-af',
        'org-wing-ac',
        'org-wing-sc',
    ];

    /** @var array<string, string|null> */
    public const PARENT_LEVEL = [
        self::LEVEL_HEAD => null,
        self::LEVEL_REGIONAL_OFFICE => self::LEVEL_HEAD,
        self::LEVEL_SUB_OFFICE => self::LEVEL_REGIONAL_OFFICE,
        self::LEVEL_WING => null,
        self::LEVEL_SECTION => self::LEVEL_WING,
        self::LEVEL_SUB_SECTION_1 => self::LEVEL_SECTION,
        self::LEVEL_SUB_SECTION_2 => self::LEVEL_SUB_SECTION_1,
    ];

    /** @var array<string, string> */
    public const LEVEL_LABELS = [
        self::LEVEL_HEAD => 'Head',
        self::LEVEL_REGIONAL_OFFICE => 'Regional Offices',
        self::LEVEL_SUB_OFFICE => 'Sub Office Directors',
        self::LEVEL_WING => 'Wings',
        self::LEVEL_SECTION => 'Directors',
        self::LEVEL_SUB_SECTION_1 => 'Deputy Directors',
        self::LEVEL_SUB_SECTION_2 => 'Assistant Directors',
    ];

    /** @var array<string, string> */
    public const LEVEL_SINGULAR_LABELS = [
        self::LEVEL_HEAD => 'Head',
        self::LEVEL_REGIONAL_OFFICE => 'Regional Office',
        self::LEVEL_SUB_OFFICE => 'Sub Office',
        self::LEVEL_WING => 'Director General (wing)',
        self::LEVEL_SECTION => 'Director',
        self::LEVEL_SUB_SECTION_1 => 'Deputy Director',
        self::LEVEL_SUB_SECTION_2 => 'Assistant Director',
    ];

    /** Short labels for list-page “Create …” buttons (navigation wording, not NAVTTC role titles). */
    public const LEVEL_CREATE_BUTTON_LABELS = [
        self::LEVEL_HEAD => 'Head',
        self::LEVEL_REGIONAL_OFFICE => 'Regional Office',
        self::LEVEL_SUB_OFFICE => 'Sub Office',
        self::LEVEL_WING => 'Wing',
        self::LEVEL_SECTION => 'Director',
        self::LEVEL_SUB_SECTION_1 => 'Deputy Director',
        self::LEVEL_SUB_SECTION_2 => 'Assistant Director',
    ];

    public static function createButtonLabel(string $level): string
    {
        return self::LEVEL_CREATE_BUTTON_LABELS[$level]
            ?? self::LEVEL_SINGULAR_LABELS[$level]
            ?? 'Unit';
    }

    /** @var array<string, string> URI segment for organogram resources (e.g. /admin/head, /admin/deputy-directors). */
    public const LEVEL_URL_SLUGS = [
        self::LEVEL_HEAD => 'head',
        self::LEVEL_REGIONAL_OFFICE => 'regional-offices',
        self::LEVEL_SUB_OFFICE => 'sub-offices',
        self::LEVEL_WING => 'wings',
        self::LEVEL_SECTION => 'directors',
        self::LEVEL_SUB_SECTION_1 => 'deputy-directors',
        self::LEVEL_SUB_SECTION_2 => 'assistant-directors',
    ];

    /** Legacy URI segments (301 → canonical deputy-directors / assistant-directors). */
    public const URL_SEGMENT_SUB_SECTION_1 = 'section-1';

    public const URL_SEGMENT_SUB_SECTION_2 = 'section-2';

    /** Record routes must be numeric IDs so list slugs are not captured as {record}. */
    public const RECORD_ROUTE_PATTERN = '[0-9]+';

    /** @var array<string, string> Legacy singular / indexed slugs → level (301 redirects). */
    public const LEGACY_URL_SLUG_ALIASES = [
        'head' => self::LEVEL_HEAD,
        'heads' => self::LEVEL_HEAD,
        'regional-offices' => self::LEVEL_REGIONAL_OFFICE,
        'regional-office' => self::LEVEL_REGIONAL_OFFICE,
        'sub-offices' => self::LEVEL_SUB_OFFICE,
        'sub-office' => self::LEVEL_SUB_OFFICE,
        'wing' => self::LEVEL_WING,
        'wings' => self::LEVEL_WING,
        'section' => self::LEVEL_SECTION,
        'sections' => self::LEVEL_SECTION,
        'directors' => self::LEVEL_SECTION,
        'director' => self::LEVEL_SECTION,
        'sub-section-1' => self::LEVEL_SUB_SECTION_1,
        'sub-section-2' => self::LEVEL_SUB_SECTION_2,
        'sub-sections' => self::LEVEL_SUB_SECTION_1,
        'section-1' => self::LEVEL_SUB_SECTION_1,
        'section-2' => self::LEVEL_SUB_SECTION_2,
        'deputy-directors' => self::LEVEL_SUB_SECTION_1,
        'deputy-director' => self::LEVEL_SUB_SECTION_1,
        'assistant-directors' => self::LEVEL_SUB_SECTION_2,
        'assistant-director' => self::LEVEL_SUB_SECTION_2,
    ];

    public static function urlSlugForLevel(string $level): string
    {
        return self::LEVEL_URL_SLUGS[$level] ?? $level;
    }

    public static function isNestedLevel(string $level): bool
    {
        return in_array($level, [self::LEVEL_SUB_SECTION_1, self::LEVEL_SUB_SECTION_2], true);
    }

    public static function levelFromUrlSlug(?string $slug): ?string
    {
        if ($slug === null || $slug === '') {
            return null;
        }

        if (array_key_exists($slug, self::LEVEL_LABELS)) {
            return $slug;
        }

        if (isset(self::LEGACY_URL_SLUG_ALIASES[$slug])) {
            return self::LEGACY_URL_SLUG_ALIASES[$slug];
        }

        foreach (self::LEVEL_URL_SLUGS as $level => $urlSlug) {
            if ($urlSlug === $slug) {
                return $level;
            }
        }

        return null;
    }

    public static function levelFromRequestRoute(): ?string
    {
        $ss1 = self::URL_SEGMENT_SUB_SECTION_1;
        $ss2 = self::URL_SEGMENT_SUB_SECTION_2;

        foreach (array_keys(self::LEVEL_URL_SLUGS) as $level) {
            $slug = self::urlSlugForLevel($level);
            $routeSlug = str_replace('/', '.', $slug);
            if (request()->routeIs('filament.admin.resources.'.$routeSlug.'.*')) {
                return $level;
            }
        }

        if (request()->routeIs('filament.admin.resources.sections.'.$ss2.'.*')) {
            return self::LEVEL_SUB_SECTION_2;
        }

        if (request()->routeIs('filament.admin.resources.sections.'.$ss1.'.*')) {
            return self::LEVEL_SUB_SECTION_1;
        }

        return self::levelFromRequestPath();
    }

    public static function levelFromRequestPath(): ?string
    {
        $segments = request()->segments();

        if (($segments[0] ?? null) !== 'admin') {
            return null;
        }

        $resource = $segments[1] ?? null;

        if ($resource === 'sections' || $resource === 'directors') {
            $tier = $segments[2] ?? null;

            if ($tier === self::URL_SEGMENT_SUB_SECTION_2) {
                return self::LEVEL_SUB_SECTION_2;
            }

            if ($tier === self::URL_SEGMENT_SUB_SECTION_1) {
                return self::LEVEL_SUB_SECTION_1;
            }

            return self::LEVEL_SECTION;
        }

        foreach (self::LEVEL_URL_SLUGS as $level => $slug) {
            if ($resource === $slug) {
                return $level;
            }
        }

        return null;
    }

    public static function listBoxTitle(string $label): string
    {
        return rtrim($label).' List';
    }

    /**
     * @return array<string, string>
     */
    public static function routeParametersFromRequest(): array
    {
        return [];
    }

    /**
     * @param  array<string, int|string>  $parents
     * @return array<string, string>
     */
    public static function routeParametersForLevel(string $level, array $parents = []): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public static function routeParametersForRecord(Model $unit): array
    {
        return [];
    }

    public static function listUrlForLevel(string $level, array $parents = []): string
    {
        // HQ Organization hub tabs (Head / Wings / Directors / DD / AD).
        if (in_array($level, self::sidebarLevels(), true)) {
            return self::organizationIndexUrl($level);
        }

        $params = self::routeParametersForLevel($level, $parents);

        return self::resourceClassForLevel($level)::getUrl('index', $params);
    }

    /** Single Organization hub index — always includes ?tab={slug}. */
    public static function organizationIndexUrl(?string $levelOrTabSlug = null): string
    {
        $level = self::LEVEL_HEAD;
        if (filled($levelOrTabSlug)) {
            $resolved = self::levelFromUrlSlug($levelOrTabSlug) ?? (
                in_array($levelOrTabSlug, self::sidebarLevels(), true) ? $levelOrTabSlug : null
            );
            if ($resolved !== null && in_array($resolved, self::sidebarLevels(), true)) {
                $level = $resolved;
            }
        }

        return \App\Filament\Resources\HrmsOrgUnits\HrmsOrganizationResource::getUrl('index', [
            'tab' => self::urlSlugForLevel($level),
        ]);
    }

    /** Sidebar entry for organogram levels. */
    public static function sidebarUrlForLevel(string $level): string
    {
        return self::listUrlForLevel($level);
    }

    public static function routeIsActiveLevel(string $level): bool
    {
        if (request()->routeIs('filament.admin.resources.organization.*')) {
            $tab = request()->query('tab');
            $activeLevel = filled($tab)
                ? self::levelFromUrlSlug((string) $tab)
                : self::LEVEL_HEAD;

            return $activeLevel === $level;
        }

        return self::levelFromRequestRoute() === $level;
    }

    /** Whether the Organization sidebar item should appear active. */
    public static function sidebarOrganizationIsActive(): bool
    {
        if (request()->routeIs('filament.admin.resources.organization.*')) {
            return true;
        }

        $active = self::levelFromRequestRoute();

        return $active !== null && in_array($active, self::sidebarLevels(), true);
    }

    /** @deprecated Use {@see sidebarOrganizationIsActive()} — submenu collapsed into tabs. */
    public static function sidebarOrganizationMenuIsOpen(): bool
    {
        return self::sidebarOrganizationIsActive();
    }

    public static function assertRecordMatchesNestedRoute(Model $unit): void
    {
        $level = self::levelForRecord($unit);

        if ($level === null || ! self::isNestedLevel($level)) {
            return;
        }

        if (self::levelFromRequestRoute() !== $level) {
            abort(404);
        }
    }

    public static function assertNestedParentScope(string $level): void
    {
        if (! self::isNestedLevel($level)) {
            return;
        }

        if (self::levelFromRequestRoute() !== $level) {
            abort(404);
        }
    }

    /** @return class-string<\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource> */
    public static function resourceClassForLevel(string $level): string
    {
        return match ($level) {
            self::LEVEL_HEAD => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgHeadResource::class,
            self::LEVEL_REGIONAL_OFFICE => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgRegionalOfficeResource::class,
            self::LEVEL_SUB_OFFICE => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubOfficeResource::class,
            self::LEVEL_WING => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource::class,
            self::LEVEL_SECTION => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgDirectorResource::class,
            self::LEVEL_SUB_SECTION_1 => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection1Resource::class,
            self::LEVEL_SUB_SECTION_2 => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubSection2Resource::class,
            default => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource::class,
        };
    }

    public static function parentLevelFor(string $level): ?string
    {
        return self::PARENT_LEVEL[$level] ?? null;
    }

    public static function childLevelFor(string $level): ?string
    {
        return match ($level) {
            self::LEVEL_HEAD => self::LEVEL_REGIONAL_OFFICE,
            self::LEVEL_REGIONAL_OFFICE => self::LEVEL_SUB_OFFICE,
            self::LEVEL_SUB_OFFICE => self::LEVEL_WING,
            self::LEVEL_WING => self::LEVEL_SECTION,
            self::LEVEL_SECTION => self::LEVEL_SUB_SECTION_1,
            self::LEVEL_SUB_SECTION_1 => self::LEVEL_SUB_SECTION_2,
            default => null,
        };
    }

    /**
     * Ordered organogram levels for sidebar navigation.
     *
     * @return list<string>
     */
    public static function sidebarLevels(): array
    {
        return [
            self::LEVEL_HEAD,
            self::LEVEL_WING,
            self::LEVEL_SECTION,
            self::LEVEL_SUB_SECTION_1,
            self::LEVEL_SUB_SECTION_2,
        ];
    }

    public static function usesOfficeScope(string $level): bool
    {
        return in_array($level, [
            self::LEVEL_WING,
            self::LEVEL_SECTION,
            self::LEVEL_SUB_SECTION_1,
            self::LEVEL_SUB_SECTION_2,
        ], true);
    }

    public static function requiresParentPicker(string $level): bool
    {
        if ($level === self::LEVEL_WING) {
            return true;
        }

        $parentLevel = self::parentLevelFor($level);

        return $parentLevel !== null && $level !== self::LEVEL_REGIONAL_OFFICE;
    }

    /**
     * Full organogram path for view pages (ancestor names › current unit name).
     */
    public static function hierarchyPathForUnit(Model $unit): string
    {
        if (self::isTierRecord($unit)) {
            return HrmsOrgTierViewData::hierarchyPath($unit);
        }

        return filled($unit->name ?? null) ? (string) $unit->name : '';
    }

    /**
     * View URL for a tier record (route key = tier PK).
     */
    public static function viewUrlForUnit(Model $unit): string
    {
        $level = self::levelForRecord($unit) ?? self::LEVEL_WING;
        $tierId = self::tierIdForRecord($unit);

        return self::resourceClassForLevel($level)::getUrl(
            'view',
            array_merge(['record' => $tierId ?? $unit], self::routeParametersForRecord($unit))
        );
    }

    public static function canCreateAtLevel(string $level): bool
    {
        if (self::isSeedOnlyListLevel($level)) {
            return false;
        }

        // Head create is further gated by Regular Sanctioned Strength seats
        // (see HrmsHeadSeatCapacity / list createUrl).
        return true;
    }

    /**
     * Wings list = Director Generals only. Section-level "Director (...)" titles must not appear as wings.
     */
    public static function applyDirectorGeneralWingScope(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('name', 'like', 'Director General%')
                ->orWhere('name', 'not like', 'Director (%');
        });
    }

    /**
     * Tier-table equivalent of {@see applyDirectorGeneralWingScope()} (wing name = department name).
     *
     * @param  Builder<HrmsOrgWing>  $query
     * @return Builder<HrmsOrgWing>
     */
    public static function applyTierWingListScope(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('departmentId')
                ->orWhereHas('department', function (Builder $department): void {
                    $department->where('name', 'like', 'Director General%')
                        ->orWhere('name', 'not like', 'Director (%');
                });
        });
    }

    /** Levels seeded from the organogram PDF — list in admin only, no create/edit. */
    public static function isSeedOnlyListLevel(string $level): bool
    {
        return $level === self::LEVEL_SUB_OFFICE;
    }

    /** Only the HQ head node is structurally fixed; wings are CRUD-managed (seeded wings use {@see isCanonicalWing}). */
    public static function isFixedLevel(string $level): bool
    {
        return $level === self::LEVEL_HEAD;
    }

    /**
     * Whether a record is a tier-table row.
     */
    public static function isTierRecord(?Model $record): bool
    {
        return $record !== null
            && self::levelForRecord($record) !== null;
    }

    /**
     * Tier PK for a tier record.
     */
    public static function tierIdForRecord(?Model $record): ?int
    {
        if ($record === null || ! $record->exists) {
            return null;
        }

        return self::isTierRecord($record) ? (int) $record->getKey() : null;
    }

    /**
     * First (primary) HQ head tier row.
     */
    public static function primaryHead(): ?HrmsOrgHead
    {
        return HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->first();
    }

    /**
     * Immediate parent tier row for a tier record (null for Head / orphan rows).
     */
    public static function parentTierRecord(Model $record): ?Model
    {
        return match (true) {
            $record instanceof \App\Models\HrmsOrgRegionalOffice => self::primaryHead(),
            $record instanceof \App\Models\HrmsOrgSubOffice => $record->regionalOffice,
            $record instanceof HrmsOrgWing => $record->subOffice
                ?? $record->regionalOffice
                ?? $record->head
                ?? self::primaryHead(),
            $record instanceof \App\Models\HrmsOrgDirector => $record->wing,
            $record instanceof \App\Models\HrmsOrgDeputyDirector => $record->director,
            $record instanceof \App\Models\HrmsOrgAssistantDirector => $record->deputyDirector,
            default => null,
        };
    }

    public static function isCanonicalWing(?Model $unit): bool
    {
        if (! $unit || self::levelForRecord($unit) !== self::LEVEL_WING) {
            return false;
        }

        if (in_array((string) $unit->name, self::CANONICAL_WING_NAMES, true)) {
            return true;
        }

        if ($unit instanceof HrmsOrgWing) {
            return (bool) $unit->isFixed;
        }

        return false;
    }

    /**
     * @param  Model  $unit  Tier row
     */
    public static function canDeleteUnit(Model $unit): bool
    {
        $level = self::levelForRecord($unit);

        if ($level === null || $unit->status !== 'active') {
            return false;
        }

        if ($level === self::LEVEL_HEAD) {
            return false;
        }

        if (self::isCanonicalWing($unit)) {
            return false;
        }

        if ($unit->hasActiveChildren()) {
            return false;
        }

        return true;
    }

    /**
     * @param  Model  $unit  Tier row
     */
    public static function canActivateUnit(Model $unit): bool
    {
        if (self::levelForRecord($unit) === null || $unit->status !== 'inactive') {
            return false;
        }

        $parent = self::parentTierRecord($unit);

        if ($parent && $parent->status !== 'active') {
            return false;
        }

        return true;
    }

    public static function suggestWingExternalId(string $seed): string
    {
        $slug = strtolower((string) \Illuminate\Support\Str::slug($seed, '-'));

        return 'org-wing-'.($slug !== '' ? $slug : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)));
    }

    public static function uniqueWingExternalId(string $seed): string
    {
        return self::uniqueExternalIdForLevel(self::LEVEL_WING, $seed);
    }

    /**
     * Build an externalId slug from a display name (or any slug seed).
     * Uniqueness is not checked (tier tables carry no externalId).
     */
    public static function uniqueExternalIdForLevel(string $level, string $seed): string
    {
        $prefix = match ($level) {
            self::LEVEL_REGIONAL_OFFICE => 'org-ro-',
            self::LEVEL_SUB_OFFICE => 'org-so-',
            self::LEVEL_WING => 'org-wing-',
            self::LEVEL_SECTION => 'org-dir-',
            self::LEVEL_SUB_SECTION_1 => 'org-dd-',
            self::LEVEL_SUB_SECTION_2 => 'org-ad-',
            default => 'org-node-',
        };

        $slug = strtolower((string) \Illuminate\Support\Str::slug($seed, '-'));
        $base = $prefix.($slug !== '' ? $slug : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)));

        return $base;
    }

    /** @var int|null|false */
    private static int|false|null $cachedHeadUnitId = false;

    /** @var bool|null */
    private static ?bool $cachedUsesTierTables = null;

    public static function clearRuntimeCaches(): void
    {
        self::$cachedHeadUnitId = false;
        self::$cachedUsesTierTables = null;
    }

    public static function headUnitId(): ?int
    {
        if (self::$cachedHeadUnitId !== false) {
            return self::$cachedHeadUnitId;
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads')) {
            return self::$cachedHeadUnitId = null;
        }

        $id = HrmsOrgHead::query()
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->value('id');

        return self::$cachedHeadUnitId = $id !== null ? (int) $id : null;
    }

    public static function headUnitName(): string
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads')) {
            $head = HrmsOrgHead::query()
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->first();

            return (string) ($head?->name ?? '—');
        }

        return '—';
    }

    /** @deprecated Prefer {@see primaryHead()} / {@see headUnitId()}. */
    public static function headUnit(): ?HrmsOrgHead
    {
        return self::primaryHead();
    }

    public static function tierTableForLevel(string $level): ?string
    {
        return match ($level) {
            self::LEVEL_HEAD => 'hrms_org_heads',
            self::LEVEL_REGIONAL_OFFICE => 'hrms_org_regional_offices',
            self::LEVEL_SUB_OFFICE => 'hrms_org_sub_offices',
            self::LEVEL_WING => 'hrms_org_wings',
            self::LEVEL_SECTION => 'hrms_org_directors',
            self::LEVEL_SUB_SECTION_1 => 'hrms_org_deputy_directors',
            self::LEVEL_SUB_SECTION_2 => 'hrms_org_assistant_directors',
            default => null,
        };
    }

    public static function usesTierTables(): bool
    {
        if (self::$cachedUsesTierTables !== null) {
            return self::$cachedUsesTierTables;
        }

        // Tier schema is enough; Head need not exist (RO/SO / S.S. work without Head).
        return self::$cachedUsesTierTables = \Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads');
    }

    /**
     * Eloquent model class for an organogram level (tier tables).
     *
     * @return class-string<\Illuminate\Database\Eloquent\Model>|null
     */
    public static function modelClassForLevel(string $level): ?string
    {
        return match ($level) {
            self::LEVEL_HEAD => HrmsOrgHead::class,
            self::LEVEL_REGIONAL_OFFICE => \App\Models\HrmsOrgRegionalOffice::class,
            self::LEVEL_SUB_OFFICE => \App\Models\HrmsOrgSubOffice::class,
            self::LEVEL_WING => HrmsOrgWing::class,
            self::LEVEL_SECTION => \App\Models\HrmsOrgDirector::class,
            self::LEVEL_SUB_SECTION_1 => \App\Models\HrmsOrgDeputyDirector::class,
            self::LEVEL_SUB_SECTION_2 => \App\Models\HrmsOrgAssistantDirector::class,
            default => null,
        };
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>|null
     */
    public static function queryForLevel(string $level): ?\Illuminate\Database\Eloquent\Builder
    {
        $class = self::modelClassForLevel($level);

        return $class ? $class::query() : null;
    }

    /**
     * Organogram level for a tier record.
     */
    public static function levelForRecord(\Illuminate\Database\Eloquent\Model $record): ?string
    {
        return match (true) {
            $record instanceof HrmsOrgHead => self::LEVEL_HEAD,
            $record instanceof \App\Models\HrmsOrgRegionalOffice => self::LEVEL_REGIONAL_OFFICE,
            $record instanceof \App\Models\HrmsOrgSubOffice => self::LEVEL_SUB_OFFICE,
            $record instanceof HrmsOrgWing => self::LEVEL_WING,
            $record instanceof \App\Models\HrmsOrgDirector => self::LEVEL_SECTION,
            $record instanceof \App\Models\HrmsOrgDeputyDirector => self::LEVEL_SUB_SECTION_1,
            $record instanceof \App\Models\HrmsOrgAssistantDirector => self::LEVEL_SUB_SECTION_2,
            default => null,
        };
    }

    /**
     * Whether a tier row still has active children (blocks soft-inactive).
     */
    public static function tierHasActiveChildren(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return match (true) {
            // Regional offices hang under the primary head in the org tree (legacy mirror parity).
            $record instanceof HrmsOrgHead => $record->wings()
                ->where('status', 'active')
                ->exists()
                || (
                    (int) self::primaryHead()?->id === (int) $record->id
                    && \App\Models\HrmsOrgRegionalOffice::query()->where('status', 'active')->exists()
                ),
            $record instanceof \App\Models\HrmsOrgRegionalOffice => $record->subOffices()
                ->where('status', 'active')
                ->exists()
                || $record->wings()->where('status', 'active')->exists(),
            $record instanceof \App\Models\HrmsOrgSubOffice => $record->wings()
                ->where('status', 'active')
                ->exists(),
            $record instanceof HrmsOrgWing => $record->sections()
                ->where('status', 'active')
                ->exists(),
            $record instanceof \App\Models\HrmsOrgDirector => $record->deputyDirectors()
                ->where('status', 'active')
                ->exists(),
            $record instanceof \App\Models\HrmsOrgDeputyDirector => $record->assistantDirectors()
                ->where('status', 'active')
                ->exists(),
            default => false,
        };
    }
}
