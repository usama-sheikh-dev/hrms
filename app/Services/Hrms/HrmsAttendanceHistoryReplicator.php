<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clones a single-day attendance sheet snapshot onto other calendar dates.
 */
final class HrmsAttendanceHistoryReplicator
{
    /**
     * @param  list<string>  $months  YYYY-MM values
     * @return array{inserted: int, dates: int, skippedDuplicates: int, templateRows: int}
     */
    public static function replicate(
        string $templateDate,
        array $months,
        bool $weekdaysOnly = true,
    ): array {
        if (! Schema::hasTable('hrms_attendance')) {
            throw new \RuntimeException('hrms_attendance table is missing.');
        }

        $templateRows = HrmsAttendance::query()
            ->whereDate('attendanceDate', $templateDate)
            ->orderBy('id')
            ->get();

        if ($templateRows->isEmpty()) {
            throw new \RuntimeException("No attendance rows found for template date {$templateDate}.");
        }

        $inserted = 0;
        $datesTouched = 0;
        $skippedDuplicates = 0;
        $now = now();

        foreach ($months as $month) {
            $month = trim($month);
            if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
                throw new \InvalidArgumentException("Invalid month format [{$month}]; use YYYY-MM.");
            }

            $cursor = Carbon::parse($month.'-01')->startOfDay();
            $end = $cursor->copy()->endOfMonth();

            while ($cursor->lte($end)) {
                if ($weekdaysOnly && $cursor->isWeekend()) {
                    $cursor->addDay();

                    continue;
                }

                $dateStr = $cursor->toDateString();
                $existingNames = DB::table('hrms_attendance')
                    ->whereDate('attendanceDate', $dateStr)
                    ->pluck('employeeName')
                    ->map(fn ($name): string => mb_strtolower(trim((string) $name)))
                    ->flip()
                    ->all();

                $batch = [];
                $dateInserted = 0;

                foreach ($templateRows as $row) {
                    $nameKey = mb_strtolower(trim((string) $row->employeeName));
                    if ($nameKey !== '' && isset($existingNames[$nameKey])) {
                        $skippedDuplicates++;

                        continue;
                    }

                    $batch[] = [
                        'employeeId' => $row->employeeId,
                        'employeeName' => $row->employeeName,
                        'employeeTitle' => $row->employeeTitle,
                        'wing' => $row->wing,
                        'attendanceDate' => $dateStr,
                        'checkInTime' => $row->checkInTime,
                        'checkOutTime' => $row->checkOutTime,
                        'totalHours' => $row->totalHours,
                        'attendanceTypeId' => $row->attendanceTypeId,
                        'checkInNote' => $row->checkInNote,
                        'checkOutNote' => $row->checkOutNote,
                        'markedBy' => $row->markedBy,
                        'createdAt' => $now,
                        'updatedAt' => $now,
                    ];

                    if (count($batch) >= 250) {
                        DB::table('hrms_attendance')->insert($batch);
                        $inserted += count($batch);
                        $dateInserted += count($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    DB::table('hrms_attendance')->insert($batch);
                    $inserted += count($batch);
                    $dateInserted += count($batch);
                }

                if ($dateInserted > 0) {
                    $datesTouched++;
                }

                $cursor->addDay();
            }
        }

        return [
            'inserted' => $inserted,
            'dates' => $datesTouched,
            'skippedDuplicates' => $skippedDuplicates,
            'templateRows' => $templateRows->count(),
        ];
    }
}
