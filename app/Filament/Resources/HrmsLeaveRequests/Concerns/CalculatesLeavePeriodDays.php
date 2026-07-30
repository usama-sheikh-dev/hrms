<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Concerns;

use Carbon\Carbon;

trait CalculatesLeavePeriodDays
{
    public function getCalculatedLeaveDaysProperty(): ?int
    {
        $stored = $this->data['totalDays'] ?? null;

        if (is_numeric($stored) && (int) $stored > 0) {
            return (int) $stored;
        }

        return $this->calculateLeaveDaysFromFormDates(
            $this->data['startDate'] ?? null,
            $this->data['endDate'] ?? null,
        );
    }

    public function updatedDataStartDate(): void
    {
        $this->syncTotalDaysFromFormDates();
    }

    public function updatedDataEndDate(): void
    {
        $this->syncTotalDaysFromFormDates();
    }

    protected function syncTotalDaysFromFormDates(): void
    {
        $this->data['totalDays'] = $this->calculateLeaveDaysFromFormDates(
            $this->data['startDate'] ?? null,
            $this->data['endDate'] ?? null,
        );
    }

    protected function calculateLeaveDaysFromFormDates(mixed $start, mixed $end): ?int
    {
        try {
            $from = $this->parseLeaveFormDate($start);
            $to = $this->parseLeaveFormDate($end);

            if ($to->lt($from)) {
                return null;
            }

            return (int) $from->diffInDays($to) + 1;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function parseLeaveFormDate(mixed $value): Carbon
    {
        $s = trim((string) $value);
        if ($s === '') {
            throw new \InvalidArgumentException('Date is required.');
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $s, $m)) {
            return Carbon::createFromFormat('Y-m-d', "{$m[3]}-{$m[2]}-{$m[1]}")->startOfDay();
        }

        return Carbon::parse($s)->startOfDay();
    }
}
