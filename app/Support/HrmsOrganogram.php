<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgUnit;

final class HrmsOrganogram
{
    public const LEVEL_HEAD = 'head';

    public const LEVEL_WING = 'wing';

    public const LEVEL_SECTION = 'section';

    public const LEVEL_SUB_SECTION_1 = 'sub_section_1';

    public const LEVEL_SUB_SECTION_2 = 'sub_section_2';

    public const DEFAULT_HEAD_EXTERNAL_ID = 'org-head';

    /** @var list<string> */
    public const CANONICAL_WING_EXTERNAL_IDS = [
        'org-wing-pd',
        'org-wing-af',
        'org-wing-ac',
        'org-wing-sc',
    ];

    /** @var array<string, string|null> */
    public const PARENT_LEVEL = [
        self::LEVEL_HEAD => null,
        self::LEVEL_WING => self::LEVEL_HEAD,
        self::LEVEL_SECTION => self::LEVEL_WING,
        self::LEVEL_SUB_SECTION_1 => self::LEVEL_SECTION,
        self::LEVEL_SUB_SECTION_2 => self::LEVEL_SUB_SECTION_1,
    ];

    /** @var array<string, string> */
    public const LEVEL_LABELS = [
        self::LEVEL_HEAD => 'Head',
        self::LEVEL_WING => 'Wings',
        self::LEVEL_SECTION => 'Sections',
        self::LEVEL_SUB_SECTION_1 => 'Section 1 (DD)',
        self::LEVEL_SUB_SECTION_2 => 'Section 2 (AD)',
    ];

    /** @var array<string, string> */
    public const LEVEL_SINGULAR_LABELS = [
        self::LEVEL_HEAD => 'Head',
        self::LEVEL_WING => 'Wing',
        self::LEVEL_SECTION => 'Section',
        self::LEVEL_SUB_SECTION_1 => 'Section 1 (DD)',
        self::LEVEL_SUB_SECTION_2 => 'Section 2 (AD)',
    ];

    /** @var array<string, string> Plural URI segment for top-level organogram resources (e.g. /admin/wings). */
    public const LEVEL_URL_SLUGS = [
        self::LEVEL_HEAD => 'heads',
        self::LEVEL_WING => 'wings',
        self::LEVEL_SECTION => 'sections',
    ];

    /** @var array<string, string> Legacy singular / indexed slugs → level (301 redirects). */
    public const LEGACY_URL_SLUG_ALIASES = [
        'head' => self::LEVEL_HEAD,
        'heads' => self::LEVEL_HEAD,
        'wing' => self::LEVEL_WING,
        'wings' => self::LEVEL_WING,
        'section' => self::LEVEL_SECTION,
        'sections' => self::LEVEL_SECTION,
        'sub-section-1' => self::LEVEL_SUB_SECTION_1,
        'sub-section-2' => self::LEVEL_SUB_SECTION_2,
        'sub-sections' => self::LEVEL_SUB_SECTION_1,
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
        $path = '/'.ltrim(request()->path(), '/');

        if (preg_match('#/admin/sections/\d+/sub-sections/details/#', $path) === 1) {
            return self::LEVEL_SUB_SECTION_1;
        }

        if (preg_match('#/admin/sections/\d+/sub-sections/\d+#', $path) === 1) {
            return self::LEVEL_SUB_SECTION_2;
        }

        if (preg_match('#/admin/sections/\d+/sub-sections(?:/|$)#', $path) === 1) {
            return self::LEVEL_SUB_SECTION_1;
        }

        foreach (array_keys(self::LEVEL_URL_SLUGS) as $level) {
            $slug = self::urlSlugForLevel($level);
            if (request()->routeIs('filament.admin.resources.'.$slug.'.*')) {
                return $level;
            }
        }

        return null;
    }

    /**
     * @return array<string, int|string>
     */
    public static function routeParametersFromRequest(): array
    {
        $params = [];
        $section = request()->route('section');
        $subSection = request()->route('sub_section');

        if ($section !== null && $section !== '') {
            $params['section'] = (int) $section;
        }

        if ($subSection !== null && $subSection !== '') {
            $params['sub_section'] = (int) $subSection;
        }

        return $params;
    }

    /**
     * @param  array<string, int>  $parents
     * @return array<string, int>
     */
    public static function routeParametersForLevel(string $level, array $parents = []): array
    {
        if ($level === self::LEVEL_SUB_SECTION_1) {
            return isset($parents['section']) ? ['section' => (int) $parents['section']] : [];
        }

        if ($level === self::LEVEL_SUB_SECTION_2) {
            $params = [];
            if (isset($parents['section'])) {
                $params['section'] = (int) $parents['section'];
            }
            if (isset($parents['sub_section'])) {
                $params['sub_section'] = (int) $parents['sub_section'];
            }

            return $params;
        }

        return [];
    }

    /**
     * @return array<string, int>
     */
    public static function routeParametersForRecord(HrmsOrgUnit $unit): array
    {
        if ($unit->level === self::LEVEL_SUB_SECTION_1 && $unit->parentId) {
            return ['section' => (int) $unit->parentId];
        }

        if ($unit->level === self::LEVEL_SUB_SECTION_2 && $unit->parentId) {
            $parent = $unit->relationLoaded('parent') ? $unit->parent : $unit->parent()->first();
            if (! $parent?->parentId) {
                return ['sub_section' => (int) $unit->parentId];
            }

            return [
                'section' => (int) $parent->parentId,
                'sub_section' => (int) $unit->parentId,
            ];
        }

        return [];
    }

    public static function listUrlForLevel(string $level, array $parents = []): string
    {
        $params = self::routeParametersForLevel($level, $parents);

        return self::resourceClassForLevel($level)::getUrl('index', $params);
    }

    /** Sidebar entry when nested parents are not in the current URL. */
    public static function sidebarUrlForLevel(string $level): string
    {
        if ($level === self::LEVEL_SUB_SECTION_1) {
            $section = HrmsOrgUnit::query()
                ->where('level', self::LEVEL_SECTION)
                ->where('status', 'active')
                ->orderBy('name')
                ->first();

            return $section
                ? self::listUrlForLevel($level, ['section' => (int) $section->id])
                : self::listUrlForLevel(self::LEVEL_SECTION);
        }

        if ($level === self::LEVEL_SUB_SECTION_2) {
            $subSection = HrmsOrgUnit::query()
                ->where('level', self::LEVEL_SUB_SECTION_1)
                ->where('status', 'active')
                ->with('parent')
                ->orderBy('name')
                ->first();

            if ($subSection?->parentId) {
                return self::listUrlForLevel($level, [
                    'section' => (int) $subSection->parentId,
                    'sub_section' => (int) $subSection->id,
                ]);
            }

            return self::listUrlForLevel(self::LEVEL_SECTION);
        }

        return self::listUrlForLevel($level);
    }

    public static function routeIsActiveLevel(string $level): bool
    {
        return self::levelFromRequestRoute() === $level;
    }

    public static function assertRecordMatchesNestedRoute(HrmsOrgUnit $unit): void
    {
        $section = request()->route('section');
        $subSection = request()->route('sub_section');

        if ($unit->level === self::LEVEL_SUB_SECTION_1) {
            if ($section === null || (int) $section !== (int) $unit->parentId) {
                abort(404);
            }
        }

        if ($unit->level === self::LEVEL_SUB_SECTION_2) {
            if ($subSection === null || (int) $subSection !== (int) $unit->parentId) {
                abort(404);
            }

            $parent = $unit->relationLoaded('parent') ? $unit->parent : $unit->parent()->first();
            if ($section === null || ! $parent || (int) $section !== (int) $parent->parentId) {
                abort(404);
            }
        }
    }

    public static function assertNestedParentScope(string $level): void
    {
        if ($level === self::LEVEL_SUB_SECTION_1) {
            $sectionId = request()->route('section');
            if ($sectionId === null) {
                abort(404);
            }

            $section = HrmsOrgUnit::query()->find($sectionId);
            if (! $section || $section->level !== self::LEVEL_SECTION) {
                abort(404);
            }
        }

        if ($level === self::LEVEL_SUB_SECTION_2) {
            self::assertNestedParentScope(self::LEVEL_SUB_SECTION_1);

            $subSectionId = request()->route('sub_section');
            if ($subSectionId === null) {
                abort(404);
            }

            $subSection = HrmsOrgUnit::query()->find($subSectionId);
            $sectionId = (int) request()->route('section');
            if (! $subSection
                || $subSection->level !== self::LEVEL_SUB_SECTION_1
                || (int) $subSection->parentId !== $sectionId) {
                abort(404);
            }
        }
    }

    /** @return class-string<\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource> */
    public static function resourceClassForLevel(string $level): string
    {
        return match ($level) {
            self::LEVEL_HEAD => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgHeadResource::class,
            self::LEVEL_WING => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource::class,
            self::LEVEL_SECTION => \App\Filament\Resources\HrmsOrgUnits\HrmsOrgSectionResource::class,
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
            self::LEVEL_HEAD => self::LEVEL_WING,
            self::LEVEL_WING => self::LEVEL_SECTION,
            self::LEVEL_SECTION => self::LEVEL_SUB_SECTION_1,
            self::LEVEL_SUB_SECTION_1 => self::LEVEL_SUB_SECTION_2,
            default => null,
        };
    }

    /**
     * @return list<HrmsOrgUnit>
     */
    public static function ancestorChain(HrmsOrgUnit $unit): array
    {
        $chain = [];
        $current = $unit->relationLoaded('parent') ? $unit->parent : $unit->parent()->first();

        while ($current instanceof HrmsOrgUnit) {
            array_unshift($chain, $current);
            $current = $current->relationLoaded('parent') ? $current->parent : $current->parent()->first();
        }

        return $chain;
    }

    public static function viewUrlForUnit(HrmsOrgUnit $unit): string
    {
        return self::resourceClassForLevel($unit->level)::getUrl(
            'view',
            array_merge(['record' => $unit], self::routeParametersForRecord($unit))
        );
    }

    public static function canCreateAtLevel(string $level): bool
    {
        return $level !== self::LEVEL_HEAD;
    }

    /** Only the HQ head node is structurally fixed; wings are CRUD-managed (seeded wings use {@see isCanonicalWing}). */
    public static function isFixedLevel(string $level): bool
    {
        return $level === self::LEVEL_HEAD;
    }

    public static function isCanonicalWing(?HrmsOrgUnit $unit): bool
    {
        if (! $unit || $unit->level !== self::LEVEL_WING) {
            return false;
        }

        return in_array((string) $unit->externalId, self::CANONICAL_WING_EXTERNAL_IDS, true);
    }

    public static function canDeleteUnit(HrmsOrgUnit $unit): bool
    {
        if ($unit->status !== 'active') {
            return false;
        }

        if ($unit->level === self::LEVEL_HEAD) {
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

    public static function suggestWingCode(string $name, ?string $excludeId = null): string
    {
        return self::suggestCodeFromName($name, 'WING', $excludeId);
    }

    public static function suggestCodeFromName(string $name, string $prefix, ?int $excludeId = null): string
    {
        $slug = strtoupper((string) \Illuminate\Support\Str::slug($name, '-'));
        $slug = $slug !== '' ? $slug : 'UNIT';
        $base = $prefix.'-'.$slug;
        $base = substr($base, 0, 40);

        $code = $base;
        $suffix = 2;
        while (HrmsOrgUnit::query()
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where('code', $code)
            ->exists()) {
            $tail = '-'.$suffix;
            $code = substr($base, 0, 40 - strlen($tail)).$tail;
            $suffix++;
        }

        return $code;
    }

    public static function suggestWingExternalId(string $code): string
    {
        $slug = strtolower((string) \Illuminate\Support\Str::slug($code, '-'));

        return 'org-wing-'.($slug !== '' ? $slug : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)));
    }

    public static function uniqueWingExternalId(string $code): string
    {
        return self::uniqueExternalIdForLevel(self::LEVEL_WING, $code);
    }

    public static function uniqueExternalIdForLevel(string $level, string $code): string
    {
        $prefix = match ($level) {
            self::LEVEL_WING => 'org-wing-',
            self::LEVEL_SECTION => 'org-sec-',
            self::LEVEL_SUB_SECTION_1 => 'org-ss1-',
            self::LEVEL_SUB_SECTION_2 => 'org-ss2-',
            default => 'org-node-',
        };

        $slug = strtolower((string) \Illuminate\Support\Str::slug($code, '-'));
        $base = $prefix.($slug !== '' ? $slug : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)));
        $externalId = $base;
        $suffix = 2;

        while (HrmsOrgUnit::query()->where('externalId', $externalId)->exists()) {
            $externalId = $base.'-'.$suffix;
            $suffix++;
        }

        return $externalId;
    }

    public static function headUnitId(): ?int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads')) {
            return HrmsOrgUnit::query()
                ->where('externalId', self::DEFAULT_HEAD_EXTERNAL_ID)
                ->value('id');
        }

        return HrmsOrgHead::query()
            ->where('externalId', self::DEFAULT_HEAD_EXTERNAL_ID)
            ->value('id');
    }

    public static function headUnitName(): string
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads')) {
            return (string) (HrmsOrgHead::query()
                ->where('externalId', self::DEFAULT_HEAD_EXTERNAL_ID)
                ->value('name') ?? '—');
        }

        return (string) (HrmsOrgUnit::query()
            ->where('externalId', self::DEFAULT_HEAD_EXTERNAL_ID)
            ->value('name') ?? '—');
    }

    /** @deprecated Prefer {@see headUnitId()} — unified org_units row when present. */
    public static function headUnit(): ?HrmsOrgUnit
    {
        return HrmsOrgUnit::query()
            ->where('externalId', self::DEFAULT_HEAD_EXTERNAL_ID)
            ->first();
    }

    public static function tierTableForLevel(string $level): ?string
    {
        return match ($level) {
            self::LEVEL_HEAD => 'hrms_org_heads',
            self::LEVEL_WING => 'hrms_org_wings',
            self::LEVEL_SECTION => 'hrms_org_sections',
            self::LEVEL_SUB_SECTION_1 => 'hrms_org_section_1',
            self::LEVEL_SUB_SECTION_2 => 'hrms_org_section_2',
            default => null,
        };
    }

    public static function usesTierTables(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('hrms_org_heads')
            && HrmsOrgHead::query()->exists();
    }
}
