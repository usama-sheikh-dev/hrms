<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hrms\HrmsAttendanceHistoryReplicator;
use Illuminate\Console\Command;

final class SeedHrmsAttendanceHistoryCommand extends Command
{
    protected $signature = 'hrms:seed-attendance-history
                            {--template=2026-06-17 : Source sheet date to clone}
                            {--months=2026-02,2026-03,2026-04,2026-05 : Comma-separated YYYY-MM months}
                            {--include-weekends : Also clone onto Saturdays and Sundays}';

    protected $description = 'Clone an existing attendance sheet day onto prior months (dummy history data)';

    public function handle(): int
    {
        $templateDate = (string) $this->option('template');
        $months = array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) $this->option('months')),
        )));

        if ($months === []) {
            $this->error('Provide at least one month via --months=YYYY-MM,...');

            return self::FAILURE;
        }

        try {
            $result = HrmsAttendanceHistoryReplicator::replicate(
                $templateDate,
                $months,
                ! (bool) $this->option('include-weekends'),
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Attendance history seeded.');
        $this->line('Template date: '.$templateDate.' ('.$result['templateRows'].' rows)');
        $this->line('Months: '.implode(', ', $months));
        $this->line('Dates written: '.$result['dates']);
        $this->line('Rows inserted: '.$result['inserted']);
        if ($result['skippedDuplicates'] > 0) {
            $this->line('Skipped duplicates: '.$result['skippedDuplicates']);
        }

        return self::SUCCESS;
    }
}
