<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Concerns;

trait NormalizesLeavePayload
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mergeLivewireLeaveData(array $data): array
    {
        $livewire = $this->data ?? [];
        $merged = array_merge($data, is_array($livewire) ? $livewire : []);

        if (method_exists($this, 'calculateLeaveDaysFromFormDates')) {
            $totalDays = $this->calculateLeaveDaysFromFormDates(
                $merged['startDate'] ?? null,
                $merged['endDate'] ?? null,
            );
            if ($totalDays !== null) {
                $merged['totalDays'] = $totalDays;
            }
        }

        return $merged;
    }
}
