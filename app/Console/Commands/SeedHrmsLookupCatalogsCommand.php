<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

/**
 * Convenience alias for the final DatabaseSeeder keep-list.
 *
 * Run: php artisan hrms:seed-lookup-catalogs
 * Same as: php artisan db:seed
 */
class SeedHrmsLookupCatalogsCommand extends Command
{
    protected $signature = 'hrms:seed-lookup-catalogs
                            {--dry-run : List seeders that would run without executing them}';

    protected $description = 'Seed approved HRMS RBAC + lookup catalogs (delegates to DatabaseSeeder)';

    public function handle(): int
    {
        if ($this->option('dry-run')) {
            $this->info('Would run DatabaseSeeder (final keep-list):');
            $this->newLine();
            $this->line('  RBAC: Permissions, Roles, RolePermissions, PortalUsers');
            $this->line('  Lookups: Offices, EmployeeTypes, OrgTypes, InactiveReasons,');
            $this->line('           Qualifications, Relationships, AccommodationTypes,');
            $this->line('           AccommodationAllottedBy, HiringTypes, JobAppointmentModes,');
            $this->line('           JobExperienceLevels, KnowledgeArticleCategories,');
            $this->line('           ChargeTypes, PenaltyCatalog, DeathCause,');
            $this->line('           AttendanceTypes, LeaveTypes');
            $this->newLine();
            $this->comment('Dry run only — nothing was seeded.');

            return self::SUCCESS;
        }

        $this->info('Running DatabaseSeeder (final keep-list)…');
        $this->call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        return self::SUCCESS;
    }
}
