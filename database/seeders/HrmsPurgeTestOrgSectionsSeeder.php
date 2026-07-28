<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes manually created "test" organogram sections (and related children / unified units)
 * so they are not left in shared environments. Safe to re-run.
 */
class HrmsPurgeTestOrgSectionsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_org_sections')) {
            return;
        }

        $removed = $this->purge();

        if ($this->command) {
            $this->command->info("HrmsPurgeTestOrgSectionsSeeder: removed {$removed} test section(s).");
        }
    }

    public function purge(): int
    {
        $sectionIds = DB::table('hrms_org_sections')
            ->where(function ($q): void {
                $q->where('externalId', 'like', '%test%')
                    ->orWhere('code', 'like', '%TEST%')
                    ->orWhere('code', 'like', '%test%')
                    ->orWhere('name', 'like', '%test%')
                    ->orWhere('name', 'like', '%TEST%')
                    ->orWhere('externalId', 'org-sec-sec-test112233')
                    ->orWhere('code', 'SEC-TEST112233');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($sectionIds === []) {
            // Also purge orphaned unified units with test names.
            $this->purgeTestOrgUnits();

            return 0;
        }

        $ddIds = [];
        if (Schema::hasTable('hrms_org_section_1')) {
            $ddIds = DB::table('hrms_org_section_1')
                ->whereIn('sectionId', $sectionIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $adIds = [];
        if ($ddIds !== [] && Schema::hasTable('hrms_org_section_2')) {
            $adIds = DB::table('hrms_org_section_2')
                ->whereIn('section1Id', $ddIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $this->nullEmployeePlacementFks($sectionIds, $ddIds, $adIds);

        if ($adIds !== [] && Schema::hasTable('hrms_org_section_2')) {
            DB::table('hrms_org_section_2')->whereIn('id', $adIds)->delete();
        }
        if ($ddIds !== [] && Schema::hasTable('hrms_org_section_1')) {
            DB::table('hrms_org_section_1')->whereIn('id', $ddIds)->delete();
        }

        DB::table('hrms_org_sections')->whereIn('id', $sectionIds)->delete();

        $this->purgeTestOrgUnits();
        $this->purgeTierMapsForDeletedTiers($sectionIds, $ddIds, $adIds);

        return count($sectionIds);
    }

    /**
     * @param  list<int>  $sectionIds
     * @param  list<int>  $ddIds
     * @param  list<int>  $adIds
     */
    private function nullEmployeePlacementFks(array $sectionIds, array $ddIds, array $adIds): void
    {
        foreach (['hrms_employees', 'hrms_designations', 'hrms_employee_postings'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($sectionIds !== [] && Schema::hasColumn($table, 'orgSectionId')) {
                DB::table($table)->whereIn('orgSectionId', $sectionIds)->update([
                    'orgSectionId' => null,
                    'updatedAt' => now(),
                ]);
            }
            if ($ddIds !== [] && Schema::hasColumn($table, 'orgSubSection1Id')) {
                DB::table($table)->whereIn('orgSubSection1Id', $ddIds)->update([
                    'orgSubSection1Id' => null,
                    'updatedAt' => now(),
                ]);
            }
            if ($adIds !== [] && Schema::hasColumn($table, 'orgSubSection2Id')) {
                DB::table($table)->whereIn('orgSubSection2Id', $adIds)->update([
                    'orgSubSection2Id' => null,
                    'updatedAt' => now(),
                ]);
            }
        }
    }

    private function purgeTestOrgUnits(): void
    {
        if (! Schema::hasTable('hrms_org_units')) {
            return;
        }

        $unitIds = DB::table('hrms_org_units')
            ->where(function ($q): void {
                $q->where('externalId', 'like', '%test%')
                    ->orWhere('code', 'like', '%TEST%')
                    ->orWhere('code', 'like', '%test%')
                    ->orWhere('name', 'like', '%test%')
                    ->orWhere('name', 'like', '%TEST%')
                    ->orWhere('externalId', 'org-sec-sec-test112233')
                    ->orWhere('code', 'SEC-TEST112233');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($unitIds === []) {
            return;
        }

        // Include descendants under test units.
        $allIds = $unitIds;
        $frontier = $unitIds;
        while ($frontier !== []) {
            $children = DB::table('hrms_org_units')
                ->whereIn('parentId', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $new = array_values(array_diff($children, $allIds));
            $allIds = array_values(array_unique(array_merge($allIds, $new)));
            $frontier = $new;
        }

        if (Schema::hasTable('hrms_org_unit_tier_map')) {
            DB::table('hrms_org_unit_tier_map')->whereIn('orgUnitId', $allIds)->delete();
        }

        // Delete deepest children first.
        rsort($allIds);
        DB::table('hrms_org_units')->whereIn('id', $allIds)->delete();
    }

    /**
     * @param  list<int>  $sectionIds
     * @param  list<int>  $ddIds
     * @param  list<int>  $adIds
     */
    private function purgeTierMapsForDeletedTiers(array $sectionIds, array $ddIds, array $adIds): void
    {
        if (! Schema::hasTable('hrms_org_unit_tier_map')) {
            return;
        }

        if ($sectionIds !== []) {
            DB::table('hrms_org_unit_tier_map')
                ->where('level', 'section')
                ->whereIn('tierId', $sectionIds)
                ->delete();
        }
        if ($ddIds !== []) {
            DB::table('hrms_org_unit_tier_map')
                ->where('level', 'sub_section_1')
                ->whereIn('tierId', $ddIds)
                ->delete();
        }
        if ($adIds !== []) {
            DB::table('hrms_org_unit_tier_map')
                ->where('level', 'sub_section_2')
                ->whereIn('tierId', $adIds)
                ->delete();
        }
    }
}
