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

    public static function parentLevelFor(string $level): ?string
    {
        return self::PARENT_LEVEL[$level] ?? null;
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
