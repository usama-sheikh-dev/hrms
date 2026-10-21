<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\HrmsSanctionedStrengths\Concerns\ManagesHrmsSanctionedStrengthAllocations;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phase 1–2: RO/SO pickers and S.S. allocation resolve use tier PKs
 * (no dependency on a pre-built hrms_org_units mirror for listing options).
 */
class HrmsOrganogramTierBranchOptionsTest extends TestCase
{
    public function test_database_is_baseline_test(): void
    {
        $this->assertSame('nvqf_hrms_baseline_test', DB::connection()->getDatabaseName());
    }

    public function test_regional_and_sub_office_options_use_tier_ids(): void
    {
        $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
            ['name' => 'RO (PHPUnit Tier Options)'],
            ['sortOrder' => 90, 'isFixed' => false, 'status' => 'active'],
        );
        $so = HrmsOrgSubOffice::query()->updateOrCreate(
            [
                'regionalOfficeId' => $ro->id,
                'name' => 'SO (PHPUnit Tier Options)',
            ],
            ['sortOrder' => 90, 'isFixed' => false, 'status' => 'active'],
        );

        $roIds = array_column(HrmsOfficeScope::wingRegionalBranchOptions(), 'id');
        $soIds = array_column(HrmsOfficeScope::wingSubOfficeBranchOptions(), 'id');

        $this->assertContains((string) $ro->id, $roIds);
        $this->assertContains((string) $so->id, $soIds);
    }

    public function test_sanctioned_strength_placement_resolves_tier_ids_directly(): void
    {
        $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
            ['name' => 'RO (PHPUnit SS Placement)'],
            ['sortOrder' => 91, 'isFixed' => false, 'status' => 'active'],
        );
        $so = HrmsOrgSubOffice::query()->updateOrCreate(
            [
                'regionalOfficeId' => $ro->id,
                'name' => 'SO (PHPUnit SS Placement)',
            ],
            ['sortOrder' => 91, 'isFixed' => false, 'status' => 'active'],
        );

        $resolver = new class
        {
            use ManagesHrmsSanctionedStrengthAllocations;

            public function test(string $scope, ?int $tierId): array
            {
                return $this->resolveAllocationPlacement($scope, $tierId, HrmsOrganogram::headUnitId());
            }
        };

        $roPlacement = $resolver->test(HrmsOfficeScope::REGIONAL_OFFICE, (int) $ro->id);
        $soPlacement = $resolver->test(HrmsOfficeScope::SUB_OFFICE, (int) $so->id);

        $this->assertSame(HrmsOfficeScope::REGIONAL_OFFICE, $roPlacement['officeScope']);
        $this->assertSame((int) $ro->id, (int) $roPlacement['orgRegionalOfficeId']);
        $this->assertNull($roPlacement['orgSubOfficeId']);

        $this->assertSame(HrmsOfficeScope::SUB_OFFICE, $soPlacement['officeScope']);
        $this->assertSame((int) $so->id, (int) $soPlacement['orgSubOfficeId']);
        $this->assertSame((int) $ro->id, (int) $soPlacement['orgRegionalOfficeId']);
    }

    public function test_wing_options_for_regional_branch_read_from_tier_wings(): void
    {
        $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
            ['name' => 'RO (PHPUnit Wing Cascade)'],
            ['sortOrder' => 93, 'isFixed' => false, 'status' => 'active'],
        );

        $officeId = HrmsOfficeScope::officeIdForScope(HrmsOfficeScope::REGIONAL_OFFICE);

        $wing = HrmsOrgWing::query()->updateOrCreate(
            [
                'regionalOfficeId' => $ro->id,
                'subOfficeId' => null,
                'departmentId' => HrmsOrgWing::query()->whereNotNull('departmentId')->value('departmentId'),
            ],
            [
                'headId' => null,
                'officeId' => $officeId,
                'sortOrder' => 93,
                'isFixed' => false,
                'status' => 'active',
            ],
        );

        if (! filled($wing->departmentId)) {
            $this->markTestSkipped('No department available to attach a regional wing.');
        }

        $options = HrmsOrganogramTierBridge::orgUnitWingOptionsForBranchUiScope(
            HrmsOfficeScope::REGIONAL_OFFICE,
            (int) $ro->id,
        );

        $this->assertNotEmpty($options);
        $this->assertTrue($options->has((int) $wing->id));
    }
}
