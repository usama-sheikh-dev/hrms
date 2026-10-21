<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Support\HrmsDashboardMetrics;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\NavttcHqHierarchy;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guards migration progress toward tier-primary organogram (Phases 3–7).
 */
class HrmsOrganogramTierMigrationProgressTest extends TestCase
{
    public function test_uses_tier_tables_when_schema_exists_even_without_requiring_live_head_row_semantics(): void
    {
        $this->assertSame('nvqf_hrms_baseline_test', DB::connection()->getDatabaseName());
        $this->assertTrue(HrmsOrganogram::usesTierTables());
        $this->assertSame(HrmsOrgHead::class, HrmsOrganogram::modelClassForLevel(HrmsOrganogram::LEVEL_HEAD));
        $this->assertSame(
            \App\Models\HrmsOrgRegionalOffice::class,
            HrmsOrganogram::modelClassForLevel(HrmsOrganogram::LEVEL_REGIONAL_OFFICE),
        );
    }

    public function test_head_unit_id_comes_from_tier_heads_table(): void
    {
        $tierHeadId = HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->value('id');
        if (! $tierHeadId) {
            $this->markTestSkipped('No head row in baseline test DB.');
        }

        HrmsOrganogram::clearRuntimeCaches();
        $this->assertSame((int) $tierHeadId, (int) HrmsOrganogram::headUnitId());
    }

    public function test_dashboard_organogram_matrix_runs_against_tier_tables(): void
    {
        $chart = HrmsDashboardMetrics::organizationByOfficeAndRole();

        $this->assertArrayHasKey('labels', $chart);
        $this->assertArrayHasKey('series', $chart);
        $this->assertContains('Head', $chart['labels']);
        $this->assertContains('DGs', $chart['labels']);
    }

    public function test_regional_office_create_appears_in_tier_picker_without_org_units_prerequisite(): void
    {
        $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
            ['name' => 'RO (Migration Progress Test)'],
            ['sortOrder' => 88, 'isFixed' => false, 'status' => 'active'],
        );

        $ids = array_column(HrmsOfficeScope::wingRegionalBranchOptions(), 'id');
        $this->assertContains((string) $ro->id, $ids);
    }

    public function test_navttc_wing_resolve_prefers_tier_without_failing(): void
    {
        $wing = NavttcHqHierarchy::resolveWingModel('org-wing-af');
        // May be null only if no fixed wings exist; otherwise should be a wing model.
        if (\App\Models\HrmsOrgWing::query()->where('isFixed', true)->exists()) {
            $this->assertNotNull($wing);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_tier_models_expose_virtual_level_and_soft_inactive_helpers(): void
    {
        $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
            ['name' => 'RO (Level Trait Test)'],
            ['sortOrder' => 87, 'isFixed' => false, 'status' => 'active'],
        );

        $this->assertSame(HrmsOrganogram::LEVEL_REGIONAL_OFFICE, HrmsOrganogram::levelForRecord($ro));
        $this->assertSame(HrmsOrganogram::LEVEL_REGIONAL_OFFICE, $ro->level);
        $this->assertIsBool($ro->hasActiveChildren());
    }
}
