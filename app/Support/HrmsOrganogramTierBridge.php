<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use Illuminate\Support\Facades\DB;

final class HrmsOrganogramTierBridge
{
    public static function tierIdForOrgUnitId(int $orgUnitId): ?int
    {
        $tierId = DB::table('hrms_org_unit_tier_map')
            ->where('orgUnitId', $orgUnitId)
            ->value('tierId');

        return $tierId !== null ? (int) $tierId : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function applyOrgUnitHierarchyToPlacement(array &$data, HrmsOrgUnit $unit): void
    {
        $current = $unit;

        while ($current instanceof HrmsOrgUnit) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$current->level] ?? null;
            $tierId = self::tierIdForOrgUnitId((int) $current->id);

            if ($field && $tierId) {
                $data[$field] = $tierId;
            }

            if (! $current->parentId) {
                break;
            }

            $current = HrmsOrgUnit::query()->find($current->parentId);
        }
    }

    /**
     * Fill wing / section / head from the deepest selected tier id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function enrichPlacementFromTierIds(array $data): array
    {
        if (! HrmsOrganogram::usesTierTables()) {
            return $data;
        }

        if (filled($data['orgSubSection2Id'] ?? null)) {
            $ss2 = HrmsOrgSection2::query()->find((int) $data['orgSubSection2Id']);
            if ($ss2) {
                $data['orgSubSection1Id'] = $ss2->section1Id;
            }
        }

        if (filled($data['orgSubSection1Id'] ?? null)) {
            $ss1 = HrmsOrgSection1::query()->find((int) $data['orgSubSection1Id']);
            if ($ss1) {
                $data['orgSectionId'] = $ss1->sectionId;
            }
        }

        if (filled($data['orgSectionId'] ?? null)) {
            $section = HrmsOrgSection::query()->find((int) $data['orgSectionId']);
            if ($section) {
                $data['orgWingId'] = $section->wingId;
            }
        }

        if (filled($data['orgWingId'] ?? null)) {
            $wing = HrmsOrgWing::query()->find((int) $data['orgWingId']);
            if ($wing) {
                $data['orgHeadId'] = $wing->headId ?? HrmsOrganogram::headUnitId();
                $data['orgRegionalOfficeId'] = $wing->regionalOfficeId;
                $data['orgSubOfficeId'] = $wing->subOfficeId;
            }
        }

        if (filled($data['orgSubOfficeId'] ?? null)) {
            $so = HrmsOrgSubOffice::query()->find((int) $data['orgSubOfficeId']);
            if ($so) {
                $data['orgRegionalOfficeId'] = $so->regionalOfficeId;
            }
        }

        if (blank($data['orgHeadId'] ?? null)) {
            $data['orgHeadId'] = HrmsOrganogram::headUnitId();
        }

        return $data;
    }

    /**
     * @return array<int, string>
     */
    public static function tierOptionsForParent(
        string $childLevel,
        int $parentTierId,
        ?string $filterRoleCode,
    ): array {
        if (! HrmsOrganogram::usesTierTables()) {
            return [];
        }

        return match ($childLevel) {
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()
                ->active()
                ->where('headId', $parentTierId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgWing $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgWing $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()
                ->active()
                ->where('wingId', $parentTierId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgSection $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()
                ->active()
                ->where('sectionId', $parentTierId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection1 $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgSection1 $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()
                ->active()
                ->where('section1Id', $parentTierId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection2 $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgSection2 $unit): array => [$unit->id => $unit->name])
                ->all(),
            default => [],
        };
    }

    public static function tierNameForLevel(string $level, int $tierId): ?string
    {
        return match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->whereKey($tierId)->value('name'),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->whereKey($tierId)->value('name'),
            default => null,
        };
    }
}
