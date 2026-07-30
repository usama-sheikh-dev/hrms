<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeServiceRecord;
use Carbon\Carbon;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeServiceRecords
{
    /**
     * @var array<string, array{dbId: string, sanctionedDesignation: string, workingAsDesignation: string, dateFrom: string, dateTo: string, isCurrent: bool}>
     */
    public array $serviceRecordRows = [];

    public function addServiceRecord(): void
    {
        $key = 'sr_'.Str::lower(Str::random(8));
        $this->serviceRecordRows[$key] = [
            'dbId' => '',
            'sanctionedDesignation' => '',
            'workingAsDesignation' => '',
            'dateFrom' => '',
            'dateTo' => '',
            'isCurrent' => false,
        ];

        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function removeServiceRecord(string $key): void
    {
        unset($this->serviceRecordRows[$key]);
    }

    public function hydrateServiceRecordsFromEmployee(HrmsEmployee $employee): void
    {
        $this->serviceRecordRows = [];

        $records = $employee->relationLoaded('serviceRecords')
            ? $employee->serviceRecords
            : $employee->serviceRecords()->get();

        foreach ($records as $record) {
            $key = 'sr_'.Str::lower(Str::random(8));
            $this->serviceRecordRows[$key] = [
                'dbId' => (string) $record->id,
                'sanctionedDesignation' => (string) ($record->sanctionedDesignation ?? ''),
                'workingAsDesignation' => (string) ($record->workingAsDesignation ?? ''),
                'dateFrom' => $record->dateFrom?->format('d-m-Y') ?? '',
                'dateTo' => $record->dateTo?->format('d-m-Y') ?? '',
                'isCurrent' => (bool) $record->isCurrent,
            ];
        }
    }

    protected function validateServiceRecords(): void
    {
        foreach ($this->serviceRecordRows as $key => $row) {
            $sanctioned = trim((string) ($row['sanctionedDesignation'] ?? ''));
            $working = trim((string) ($row['workingAsDesignation'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));

            if ($sanctioned === '' && $working === '' && $from === '' && $to === '') {
                continue;
            }

            if ($sanctioned === '') {
                $this->addError('serviceRecordRows.'.$key.'.sanctionedDesignation', __('Designation is required for a service record row.'));
            }

            $fromDate = $this->parseServiceRecordDate($from);
            $toDate = $this->parseServiceRecordDate($to);

            if ($from !== '' && $fromDate === null) {
                $this->addError('serviceRecordRows.'.$key.'.dateFrom', __('Enter a valid date (dd-mm-yyyy).'));
            }

            if ($to !== '' && $toDate === null) {
                $this->addError('serviceRecordRows.'.$key.'.dateTo', __('Enter a valid date (dd-mm-yyyy).'));
            }

            if ($fromDate !== null && $toDate !== null && $toDate < $fromDate) {
                $this->addError('serviceRecordRows.'.$key.'.dateTo', __('End date must be on or after start date.'));
            }
        }
    }

    protected function syncServiceRecordsForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];
        $hasCurrent = false;

        foreach ($this->serviceRecordRows as $row) {
            $sanctioned = trim((string) ($row['sanctionedDesignation'] ?? ''));
            $working = trim((string) ($row['workingAsDesignation'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));

            if ($sanctioned === '' && $working === '' && $from === '' && $to === '') {
                continue;
            }

            $isCurrent = (bool) ($row['isCurrent'] ?? false);
            if ($isCurrent) {
                if ($hasCurrent) {
                    $isCurrent = false;
                } else {
                    $hasCurrent = true;
                }
            }

            $payload = [
                'employeeId' => $employeeId,
                'sanctionedDesignation' => $sanctioned !== '' ? $sanctioned : null,
                'workingAsDesignation' => $working !== '' ? $working : null,
                'dateFrom' => $this->parseServiceRecordDate($from),
                'dateTo' => $this->parseServiceRecordDate($to),
                'isCurrent' => $isCurrent,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeServiceRecord::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeServiceRecord::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        HrmsEmployeeServiceRecord::query()
            ->where('employeeId', $employeeId)
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    protected function parseServiceRecordDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
