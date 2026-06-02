<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsLeaveRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

final class HrmsLeaveStats
{
    /**
     * @return array{recorded30: int, manual30: int, approved30: int, onLeaveToday: int, headcount: int}
     */
    public static function summarize(Builder $query, int $headcount): array
    {
        $today = Carbon::today();
        $from30 = $today->copy()->subDays(29);

        $rows = (clone $query)->get(['status', 'startDate', 'endDate', 'createdAt', 'entrySource']);

        $last30 = $rows->filter(function (HrmsLeaveRequest $r) use ($from30, $today): bool {
            $recorded = $r->createdAt ?? null;
            if (! $recorded) {
                return false;
            }

            return $recorded->between($from30->startOfDay(), $today->endOfDay());
        });

        $onLeaveToday = $rows->filter(function (HrmsLeaveRequest $r) use ($today): bool {
            if ($r->status !== 'approved' || ! $r->startDate || ! $r->endDate) {
                return false;
            }

            return $today->between($r->startDate->startOfDay(), $r->endDate->endOfDay());
        })->count();

        return [
            'recorded30' => $last30->count(),
            'manual30' => $last30->where('entrySource', 'manual')->count(),
            'approved30' => $last30->where('status', 'approved')->count(),
            'onLeaveToday' => $onLeaveToday,
            'headcount' => $headcount,
        ];
    }
}
