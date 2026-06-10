<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use Carbon\Carbon;

final class HrmsAttendanceDemoImportRows
{
    /**
     * Build import rows for the attendance Excel template (Data sheet).
     *
     * @return list<list<string>>
     */
    public static function build(int $employeeLimit = 10, int $weekdayCount = 5): array
    {
        $codes = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->whereNotNull('employeeCode')
            ->where('employeeCode', '!=', '')
            ->orderBy('employeeCode')
            ->limit($employeeLimit)
            ->pluck('employeeCode')
            ->map(static fn (mixed $code): string => trim((string) $code))
            ->filter()
            ->values()
            ->all();

        if (count($codes) < $employeeLimit) {
            for ($index = 1; $index <= $employeeLimit; $index++) {
                $codes[] = sprintf('DEMO-E%02d', $index);
            }

            $codes = array_values(array_unique($codes));
            $codes = array_slice($codes, 0, $employeeLimit);
        }

        $dates = self::recentWeekdays($weekdayCount);

        /** @var list<array{0: string, 1: string, 2: string, 3: string, 4: string}> $patterns */
        $patterns = [
            ['9:00 AM', '5:00 PM', 'present', '', ''],
            ['9:10 AM', '5:10 PM', 'present', '', ''],
            ['9:35 AM', '5:35 PM', 'late', 'Traffic on route', ''],
            ['', '', 'absent', '', ''],
            ['8:00 AM', '4:00 PM', 'present', '', ''],
        ];

        $rows = [];
        $patternIndex = 0;

        foreach ($codes as $code) {
            foreach ($dates as $date) {
                $pattern = $patterns[$patternIndex % count($patterns)];
                $rows[] = [
                    $code,
                    $date,
                    $pattern[0],
                    $pattern[1],
                    $pattern[2],
                    $pattern[3],
                    $pattern[4],
                ];
                $patternIndex++;
            }
        }

        return $rows;
    }

    /**
     * @return list<string> Y-m-d dates, oldest first
     */
    private static function recentWeekdays(int $count): array
    {
        $dates = [];
        $cursor = Carbon::today();

        while (count($dates) < $count) {
            if ($cursor->isWeekday()) {
                $dates[] = $cursor->format('Y-m-d');
            }

            $cursor = $cursor->copy()->subDay();
        }

        return array_reverse($dates);
    }
}
