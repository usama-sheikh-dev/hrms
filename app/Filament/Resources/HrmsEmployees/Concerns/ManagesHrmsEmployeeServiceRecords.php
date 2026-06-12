<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeePosting;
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
    }

    public function removeServiceRecord(string $key): void
    {
        unset($this->serviceRecordRows[$key]);
    }

    public function hydrateServiceRecordsFromEmployee(HrmsEmployee $employee): void
    {
        $this->serviceRecordRows = [];

        foreach ($employee->postings as $posting) {
            $key = 'sr_'.Str::lower(Str::random(8));
            $this->serviceRecordRows[$key] = [
                'dbId' => (string) $posting->id,
                'sanctionedDesignation' => (string) ($posting->sanctionedDesignation ?? ''),
                'workingAsDesignation' => (string) ($posting->workingAsDesignation ?? ''),
                'dateFrom' => $posting->dateFrom?->format('Y-m-d') ?? '',
                'dateTo' => $posting->dateTo?->format('Y-m-d') ?? '',
                'isCurrent' => (bool) $posting->isCurrent,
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
                $this->addError('serviceRecordRows.'.$key.'.sanctionedDesignation', __('Sanctioned designation is required for a service record row.'));
            }

            if ($from !== '' && $to !== '' && $to < $from) {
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
                'dateFrom' => $from !== '' ? $from : null,
                'dateTo' => $to !== '' ? $to : null,
                'isCurrent' => $isCurrent,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeePosting::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeePosting::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        HrmsEmployeePosting::query()
            ->where('employeeId', $employeeId)
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }
}
