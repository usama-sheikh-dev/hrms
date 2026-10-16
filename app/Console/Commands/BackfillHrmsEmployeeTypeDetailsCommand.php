<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsEmployee;
use App\Support\HrmsEmployeeTypeDetailWriter;
use Illuminate\Console\Command;

class BackfillHrmsEmployeeTypeDetailsCommand extends Command
{
    protected $signature = 'hrms:backfill-employee-type-details
                            {--dry-run : Count rows that would be upserted without writing}';

    protected $description = 'Backfill normalized employee type-detail rows from hrms_employees.';

    public function handle(HrmsEmployeeTypeDetailWriter $writer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $counts = [
            'scanned' => 0,
            'regular' => 0,
            'deputation_in' => 0,
            'contract_spps' => 0,
            'contract_psdp' => 0,
            'resource_person' => 0,
            'short_term' => 0,
            'skipped' => 0,
        ];

        HrmsEmployee::query()->orderBy('id')->chunkById(100, function ($employees) use ($writer, $dryRun, &$counts): void {
            foreach ($employees as $employee) {
                $counts['scanned']++;
                $detailKey = $writer->detailKeyForEmployee($employee);

                if ($detailKey === null) {
                    $counts['skipped']++;

                    continue;
                }

                $counts[$detailKey]++;
                if (! $dryRun) {
                    $writer->syncFromEmployeeForm($employee, []);
                }
            }
        });

        $this->table(
            ['Type', $dryRun ? 'Would upsert' : 'Upserted'],
            [
                ['Regular', $counts['regular']],
                ['Deputation In', $counts['deputation_in']],
                ['Contract (SPPS)', $counts['contract_spps']],
                ['Contract (PSDP)', $counts['contract_psdp']],
                ['Resource Person', $counts['resource_person']],
                ['Short Term', $counts['short_term']],
                ['Skipped (unknown type)', $counts['skipped']],
                ['Scanned', $counts['scanned']],
            ],
        );

        $this->info($dryRun ? 'Dry run only — no rows were written.' : 'Employee type-detail backfill completed.');

        return self::SUCCESS;
    }
}
