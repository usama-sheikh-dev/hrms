<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Concerns;

use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

trait NormalizesAttendancePayload
{
    public function updatedDataEmployeeId(mixed $value): void
    {
        if (! filled($value)) {
            return;
        }

        $employee = HrmsEmployee::query()
            ->with(['orgWing', 'designation'])
            ->find((int) $value);

        if (! $employee) {
            return;
        }

        if ($employee->orgWing?->name) {
            $this->data['wing'] = $employee->orgWing->name;
        }

        if ($employee->designation?->name) {
            $this->data['employeeTitle'] = $employee->designation->name;
        }
    }

    public function updatedDataWing(): void
    {
        $this->data['employeeTitle'] = '';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mergeLivewireAttendanceData(array $data): array
    {
        $livewire = $this->data ?? [];

        return array_merge($data, is_array($livewire) ? $livewire : []);
    }

    /**
     * @param  array<string, mixed>  $merged
     * @return array<string, mixed>
     */
    protected function normalizeAttendanceTimesAndDate(array $merged): array
    {
        if (isset($merged['attendanceDate'])) {
            $merged['attendanceDate'] = $this->parseAttendanceDateToYmd($merged['attendanceDate']);
        }

        foreach (['checkInTime', 'checkOutTime'] as $key) {
            $v = $merged[$key] ?? null;
            if ($v === null || $v === '') {
                $merged[$key] = null;

                continue;
            }
            if (is_string($v) && preg_match('/^\d{2}:\d{2}$/', $v)) {
                $merged[$key] = $v.':00';
            }
        }

        return $merged;
    }

    protected function parseAttendanceDateToYmd(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        $s = trim((string) $value);

        if ($s === '') {
            return '';
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $s, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return Carbon::parse($s)->format('Y-m-d');
    }
}
