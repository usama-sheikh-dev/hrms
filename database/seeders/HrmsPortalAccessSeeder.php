<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Hrms\HrmsOpsPortalAccessService;
use App\Support\HrmsOpsPortalGrant;
use Illuminate\Database\Seeder;

/**
 * Backfill OPS portal grants for logins that already hold active OPS roles.
 * Safe to re-run — skips logins that already have an active grant.
 */
class HrmsPortalAccessSeeder extends Seeder
{
    public function run(): void
    {
        if (! HrmsOpsPortalGrant::tableReady()) {
            $this->command?->warn('HrmsPortalAccessSeeder skipped: hrms_portal_access table missing. Run migrations first.');

            return;
        }

        $created = app(HrmsOpsPortalAccessService::class)->backfillFromActiveOpsRoles();

        $this->command?->info("OPS portal access grants ready (created/reactivated: {$created}).");
    }
}
