<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAppointmentTypeCatalog;
use Illuminate\Support\Facades\DB;

/**
 * Reassigns existing employees across canonical appointment types (dashboard demo / QA).
 */
final class HrmsEmployeeTypeDistribution
{
    /**
     * Relative weights for spreading employees when total count differs from the default demo mix.
     *
     * @var array<string, int>
     */
    private const WEIGHTS = [
        'regular' => 35,
        'promotion' => 8,
        'pps_6_months' => 5,
        'pps_1_year' => 10,
        'pps_5_years' => 4,
        'spps' => 3,
        'short_term_expert' => 6,
        'deputation' => 18,
        'acting_charge' => 4,
        'additional_charge' => 3,
        'current_charge' => 3,
        'resource_person' => 3,
    ];

    /**
     * @return array<string, int> code => employees assigned
     */
    public static function distribute(): array
    {
        $codes = HrmsAppointmentTypeCatalog::CANONICAL_CODES;

        $types = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->whereIn('code', $codes)
            ->orderBy('sortOrder')
            ->get()
            ->keyBy('code');

        $missing = array_values(array_diff($codes, $types->keys()->all()));
        if ($missing !== []) {
            throw new \RuntimeException(
                'Missing appointment types in database: '.implode(', ', $missing).'. Run HrmsEmployeeTypesSeeder first.',
            );
        }

        $employeeIds = HrmsEmployee::query()
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $total = count($employeeIds);
        if ($total === 0) {
            throw new \RuntimeException('No employees found to distribute.');
        }

        $targets = self::targetsForTotal($total, $codes);
        $summary = [];
        $offset = 0;

        DB::transaction(function () use ($codes, $types, $employeeIds, $targets, &$summary, &$offset): void {
            foreach ($codes as $code) {
                $count = $targets[$code] ?? 0;
                if ($count <= 0) {
                    $summary[$code] = 0;

                    continue;
                }

                $slice = array_slice($employeeIds, $offset, $count);
                $offset += count($slice);

                if ($slice === []) {
                    $summary[$code] = 0;

                    continue;
                }

                HrmsEmployee::query()
                    ->whereIn('id', $slice)
                    ->update(['employeeTypeId' => (int) $types[$code]->id]);

                $summary[$code] = count($slice);
            }

            if ($offset < count($employeeIds)) {
                $leftover = array_slice($employeeIds, $offset);
                HrmsEmployee::query()
                    ->whereIn('id', $leftover)
                    ->update(['employeeTypeId' => (int) $types['regular']->id]);

                $summary['regular'] = ($summary['regular'] ?? 0) + count($leftover);
            }
        });

        return $summary;
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, int>
     */
    private static function targetsForTotal(int $total, array $codes): array
    {
        $typeCount = count($codes);

        if ($total < $typeCount) {
            $targets = array_fill_keys($codes, 0);
            for ($i = 0; $i < $total; $i++) {
                $targets[$codes[$i]] = 1;
            }

            return $targets;
        }

        $targets = array_fill_keys($codes, 1);
        $remaining = $total - $typeCount;
        $weightSum = array_sum(self::WEIGHTS);

        foreach ($codes as $code) {
            $weight = self::WEIGHTS[$code] ?? 1;
            $targets[$code] += (int) floor($remaining * ($weight / $weightSum));
        }

        while (array_sum($targets) < $total) {
            $targets['regular']++;
        }

        while (array_sum($targets) > $total) {
            $reduced = false;
            foreach (['regular', 'deputation', 'pps_1_year', 'promotion'] as $code) {
                if (($targets[$code] ?? 0) > 1) {
                    $targets[$code]--;
                    $reduced = true;
                    break;
                }
            }
            if (! $reduced) {
                break;
            }
        }

        return $targets;
    }
}
