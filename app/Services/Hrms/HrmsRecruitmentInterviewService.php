<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsInterview;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class HrmsRecruitmentInterviewService
{
    public function slotMinutes(): int
    {
        $m = (int) config('hrms.recruitment_interview_slot_minutes', 60);

        return max(15, min(480, $m));
    }

    /**
     * @throws InvalidArgumentException when another scheduled interview for this interviewer overlaps the slot window
     */
    public function assertNoInterviewerConflict(
        int $interviewerId,
        CarbonInterface $scheduledAt,
        ?int $ignoreInterviewId = null,
    ): void {
        $start = Carbon::instance($scheduledAt)->seconds(0);
        $end = (clone $start)->addMinutes($this->slotMinutes());

        $query = HrmsInterview::query()
            ->where('interviewerId', $interviewerId)
            ->where('status', 'scheduled')
            ->orderBy('scheduledAt');

        if ($ignoreInterviewId !== null) {
            $query->where('id', '!=', $ignoreInterviewId);
        }

        foreach ($query->cursor(['id', 'scheduledAt']) as $existing) {
            $eStart = Carbon::instance($existing->scheduledAt)->seconds(0);
            $eEnd = (clone $eStart)->addMinutes($this->slotMinutes());
            if ($start->lt($eEnd) && $end->gt($eStart)) {
                throw new InvalidArgumentException(
                    'This interviewer already has a scheduled interview that overlaps this time slot.'
                );
            }
        }
    }
}
