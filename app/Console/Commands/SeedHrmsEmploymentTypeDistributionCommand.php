<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hrms\HrmsEmployeeTypeDistribution;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Console\Command;

final class SeedHrmsEmploymentTypeDistributionCommand extends Command
{
    protected $signature = 'hrms:seed-employment-type-distribution';

    protected $description = 'Spread existing employees across all Employee types for dashboard chart demo data';

    public function handle(): int
    {
        try {
            $summary = HrmsEmployeeTypeDistribution::distribute();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Employee counts distributed across Employee types.');
        $this->newLine();

        $rows = [];
        foreach (HrmsEmployeeTypeCatalog::CANONICAL_CODES as $code) {
            $rows[] = [$code, $summary[$code] ?? 0];
        }

        $this->table(['Type code', 'Employee'], $rows);
        $this->line('Total: '.array_sum($summary));

        return self::SUCCESS;
    }
}
