<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\HrmsEss;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Publishes the full employee training catalogue (all active programs from wireframe list).
 */
class HrmsEssTrainingCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_training_programs')) {
            return;
        }

        HrmsEss::syncWireframeTrainingCatalogue();

        $count = count(HrmsEss::wireframeCataloguePrograms());
        $this->command?->info("HrmsEssTrainingCatalogueSeeder: synced {$count} training program(s) for ESS catalogue.");
    }
}
