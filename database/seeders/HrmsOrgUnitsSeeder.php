<?php

namespace Database\Seeders;

use App\Models\HrmsOrgHead;
use App\Services\Hrms\HrmsOrganogramTierSync;
use Illuminate\Database\Seeder;

/**
 * Seeds HQ organogram tiers when empty.
 * hrms_org_heads uses id only (no externalId / code); FKs use that id.
 */
class HrmsOrgUnitsSeeder extends Seeder
{
    public function run(): void
    {
        if (HrmsOrgHead::query()->exists()) {
            return;
        }

        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');

        app(HrmsOrganogramTierSync::class)->seedTree($tree);
    }
}
