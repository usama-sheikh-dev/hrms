<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\NavttcHqHierarchy;
use Illuminate\Console\Command;

class SyncHrmsOrganogramCommand extends Command
{
    protected $signature = 'hrms:sync-organogram {--fresh : Wipe tier tables and re-seed from scratch}';

    protected $description = 'Sync NAVTTC organogram from seed data (HQ tier tree, regional/sub offices, unified org units)';

    public function handle(HrmsOrganogramTierSync $sync): int
    {
        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');
        $regionalOffices = require database_path('seeders/data/navttc_regional_offices.php');

        if ($this->option('fresh')) {
            $this->warn('Re-seeding organogram from scratch…');
            $sync->seedTree($tree);
        } else {
            $this->info('Upserting HQ organogram nodes…');
            $sync->upsertTree($tree);
        }

        $this->info('Upserting regional / sub offices…');
        $sync->upsertRegionalOffices($regionalOffices);

        $this->info('Upserting regional / sub office wings & sections…');
        $sync->upsertRegionalBranches(\App\Support\NavttcRegionalHierarchy::branches());

        $this->info('Organogram sync complete.');

        $this->info('Syncing designation catalog from hierarchy…');
        NavttcHqHierarchy::syncDesignations();
        $this->info('Designation sync complete.');

        return self::SUCCESS;
    }
}
