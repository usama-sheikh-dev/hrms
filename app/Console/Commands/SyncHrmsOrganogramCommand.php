<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\NavttcHqHierarchy;
use Illuminate\Console\Command;

class SyncHrmsOrganogramCommand extends Command
{
    protected $signature = 'hrms:sync-organogram {--fresh : Wipe tier tables and re-seed from scratch}';

    protected $description = 'Sync NAVTTC HQ organogram from seed data (tier tables + unified org units)';

    public function handle(HrmsOrganogramTierSync $sync): int
    {
        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');

        if ($this->option('fresh')) {
            $this->warn('Re-seeding organogram from scratch…');
            $sync->seedTree($tree);
        } else {
            $this->info('Upserting organogram nodes…');
            $sync->upsertTree($tree);
        }

        $this->info('Organogram sync complete.');

        $this->info('Syncing designation catalog from hierarchy…');
        NavttcHqHierarchy::syncDesignations();
        $this->info('Designation sync complete.');

        return self::SUCCESS;
    }
}
