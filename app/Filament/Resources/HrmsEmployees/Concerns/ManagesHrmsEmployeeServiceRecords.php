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
        $previous = [];
        if ($this->serviceRecordRows !== []) {
            $previous = (array) end($this->serviceRecordRows);
            reset($this->serviceRecordRows);
        }

        $key = 'sr_'.Str::lower(Str::random(8));
        $this->serviceRecordRows[$key] = [
            'dbId' => '',
            // Prefill from the last row so the user only changes what differs.
            'sanctionedDesignation' => (string) ($previous['sanctionedDesignation'] ?? ''),
            'workingAsDesignation' => (string) ($previous['workingAsDesignation'] ?? ''),
            'dateFrom' => (string) ($previous['dateFrom'] ?? ''),
            'dateTo' => (string) ($previous['dateTo'] ?? ''),
            'isCurrent' => false,
        ];

        // Avoid a second Livewire round-trip; init dates after this remorph.
        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public function removeServiceRecord(string $key): void
    {
        unset($this->serviceRecordRows[$key]);

        // Edit Employee is a heavy Livewire page — skip full HTML remorph so Remove
        // feels instant. The client removes the row from the DOM after this returns.
        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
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
        $messages = [];

        foreach ($this->serviceRecordRows as $key => $row) {
            $sanctioned = trim((string) ($row['sanctionedDesignation'] ?? ''));
            $working = trim((string) ($row['workingAsDesignation'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));
            $isCurrent = (bool) ($row['isCurrent'] ?? false);

            // Skip completely blank rows (Current posting alone still counts as started).
            if ($sanctioned === '' && $working === '' && $from === '' && $to === '' && ! $isCurrent) {
                continue;
            }

            if ($sanctioned === '') {
                $messages['serviceRecordRows.'.$key.'.sanctionedDesignation'] = __('Designation is required.');
            }

            if ($working === '') {
                $messages['serviceRecordRows.'.$key.'.workingAsDesignation'] = __('Working as is required.');
            }

            $fromDate = $this->parseServiceRecordDate($from);
            $toDate = $this->parseServiceRecordDate($to);

            if ($from === '') {
                $messages['serviceRecordRows.'.$key.'.dateFrom'] = __('From date is required.');
            } elseif ($fromDate === null) {
                $messages['serviceRecordRows.'.$key.'.dateFrom'] = __('Enter a valid date (dd-mm-yyyy).');
            }

            if ($to === '') {
                $messages['serviceRecordRows.'.$key.'.dateTo'] = __('To date is required.');
            } elseif ($toDate === null) {
                $messages['serviceRecordRows.'.$key.'.dateTo'] = __('Enter a valid date (dd-mm-yyyy).');
            }

            if ($fromDate !== null && $toDate !== null && $toDate < $fromDate) {
                $messages['serviceRecordRows.'.$key.'.dateTo'] = __('End date must be on or after start date.');
            }
        }

        if ($messages !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages($messages);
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
            $canUpdateExisting = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
                ? $this->shouldReplaceExistingModuleRecordsOnSave()
                : (bool) ($this->employeeModulesInline ?? false);

            if ($canUpdateExisting && $dbId !== '' && ctype_digit($dbId)) {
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

        // Create-only More page: append only. If the new row is marked current, clear
        // isCurrent on older rows without deleting them.
        $shouldReplace = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : (bool) ($this->employeeModulesInline ?? false);

        if ($shouldReplace) {
            HrmsEmployeeServiceRecord::query()
                ->where('employeeId', $employeeId)
                ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
                ->delete();
        } elseif ($hasCurrent && $keptIds !== []) {
            HrmsEmployeeServiceRecord::query()
                ->where('employeeId', $employeeId)
                ->whereNotIn('id', $keptIds)
                ->where('isCurrent', true)
                ->update(['isCurrent' => false]);
        }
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
