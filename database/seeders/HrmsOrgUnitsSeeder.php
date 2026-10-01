<?php

namespace Database\Seeders;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgUnit;
use App\Services\Hrms\HrmsOrganogramTierSync;
use Illuminate\Database\Seeder;

/**
 * Seeds HQ organogram tiers.
 * Empty DB: full tree seed + unified mirror rebuild.
 * Partial DB: upserts missing tier nodes only (does not wipe existing organogram).
 */
class HrmsOrgUnitsSeeder extends Seeder
{
    public function run(): void
    {
        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');
        $sync = app(HrmsOrganogramTierSync::class);

        if (! HrmsOrgHead::query()->exists()) {
            $sync->seedTree($tree);
            $this->command?->info('Organogram: seeded HQ tree (first run).');

            return;
        }

        $created = $sync->seedMissingFromTree($tree);

        if ($created > 0 && ! HrmsOrgUnit::query()->exists()) {
            $sync->rebuildUnifiedOrgUnits();
        }

        $this->command?->info($created > 0
            ? "Organogram: added {$created} missing tier node(s)."
            : 'Organogram: all seed nodes already present.');
    }
}
