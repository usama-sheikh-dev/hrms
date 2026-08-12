<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Concerns;

use App\Models\HrmsEmployee;
use App\Support\HrmsAttendanceFormOptions;
use Carbon\Carbon;
use Carbon\CarbonInterface;

trait NormalizesAttendancePayload
{
    public function updatedDataEmployeeId(mixed $value): void
    {
        // Employment type / designation drive the employee list. Do not overwrite them.
        if (! filled($value)) {
            return;
        }

        $employeeId = (int) $value;
        $allowedIds = collect(HrmsAttendanceFormOptions::employeeOptions(
            $this->data['employeeTypeId'] ?? null,
            (string) ($this->data['employeeTitle'] ?? ''),
        ))->pluck('id')->map(fn ($id): int => (int) $id);

        if ($allowedIds->isNotEmpty() && ! $allowedIds->contains($employeeId)) {
            $this->data['employeeId'] = '';
        }
    }

    public function updatedDataEmployeeTypeId(): void
    {
        $this->data['employeeTitle'] = '';
        $this->data['employeeId'] = '';
        $this->data['wing'] = '';
    }

    public function updatedDataEmployeeTitle(): void
    {
        $this->clearEmployeeIfOutsideEmploymentFilters();
    }

    protected function clearEmployeeIfOutsideEmploymentFilters(): void
    {
        $employeeId = (int) ($this->data['employeeId'] ?? 0);
        if ($employeeId <= 0) {
            return;
        }

        $allowedIds = collect(HrmsAttendanceFormOptions::employeeOptions(
            $this->data['employeeTypeId'] ?? null,
            (string) ($this->data['employeeTitle'] ?? ''),
        ))->pluck('id')->map(fn ($id): int => (int) $id);

        if ($allowedIds->isEmpty() || ! $allowedIds->contains($employeeId)) {
            $this->data['employeeId'] = '';
        }
    }

    /**
     * Snapshot designation + wing from the employee for attendance sheet storage.
     *
     * @param  array<string, mixed>  $merged
     * @return array<string, mixed>
     */
    protected function syncAttendanceWingFromEmployee(array $merged): array
    {
        $employeeId = (int) ($merged['employeeId'] ?? 0);
        if ($employeeId <= 0) {
            return $merged;
        }

        $employee = HrmsEmployee::query()
            ->with([
                'orgWing:id,name',
                'orgSection:id,name',
                'orgRegionalOffice:id,name',
                'orgSubOffice:id,name',
                'orgHead:id,name',
                'designation:id,name',
                'currentPosting',
            ])
            ->find($employeeId);

        if (! $employee) {
            return $merged;
        }

        if (! filled($merged['employeeName'] ?? null)) {
            $merged['employeeName'] = $employee->full_name;
        }

        $formTitle = trim((string) ($merged['employeeTitle'] ?? ''));
        $designation = $formTitle !== ''
            ? $formTitle
            : trim((string) ($employee->designation?->name ?? ''));
        if ($designation === '' && filled($employee->currentPosting?->designationId)) {
            $designation = trim((string) (
                \App\Models\HrmsDesignation::query()
                    ->whereKey((int) $employee->currentPosting->designationId)
                    ->value('name') ?? ''
            ));
        }
        if ($designation !== '') {
            $merged['employeeTitle'] = $designation;
        }

        $wingName = $this->resolveAttendanceWingLabel($employee);
        if ($wingName !== '') {
            $merged['wing'] = $wingName;
        }

        return $merged;
    }

    protected function resolveAttendanceWingLabel(HrmsEmployee $employee): string
    {
        $direct = trim((string) ($employee->orgWing?->name ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        $postingWingId = (int) ($employee->currentPosting?->orgWingId ?? 0);
        if ($postingWingId > 0) {
            $postingWing = trim((string) (
                \App\Models\HrmsOrgWing::query()->whereKey($postingWingId)->value('name') ?? ''
            ));
            if ($postingWing !== '') {
                return $postingWing;
            }
        }

        foreach ([
            $employee->orgSection?->name,
            $employee->orgRegionalOffice?->name,
            $employee->orgSubOffice?->name,
            $employee->orgHead?->name,
        ] as $label) {
            $label = trim((string) ($label ?? ''));
            if ($label !== '') {
                return $label;
            }
        }

        return '';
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
