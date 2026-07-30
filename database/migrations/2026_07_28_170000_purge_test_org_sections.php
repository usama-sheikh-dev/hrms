<?php

declare(strict_types=1);

/**
 * Remove test organogram sections (e.g. SEC-TEST112233 / test112233) from tier + unified tables.
 */

use Database\Seeders\HrmsPurgeTestOrgSectionsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new HrmsPurgeTestOrgSectionsSeeder)->purge();
    }

    public function down(): void
    {
        // Non-reversible cleanup.
    }
};
