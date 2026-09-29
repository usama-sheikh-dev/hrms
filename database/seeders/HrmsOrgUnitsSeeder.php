<?php

namespace Database\Seeders;

use App\Models\HrmsOrgHead;
use App\Services\Hrms\HrmsOrganogramTierSync;
use Illuminate\Database\Seeder;

/**
 * Seeds HQ organogram tiers when empty.
 * Head / wing tiers use id FKs only (no externalId / code on those tables).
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
