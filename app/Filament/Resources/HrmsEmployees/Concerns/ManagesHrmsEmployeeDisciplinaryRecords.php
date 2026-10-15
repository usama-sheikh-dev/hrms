<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Support\HrmsDisciplinaryPenalties;
use Carbon\Carbon;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeDisciplinaryRecords
{
    /**
     * @var array<string, array{dbId: string, penaltyType: string, penalty: string, dateOfPenalty: string, authority: string, remarks: string}>
     */
    public array $disciplinaryRows = [];

    public function addDisciplinaryRow(): void
    {
        $key = 'dp_'.Str::lower(Str::random(8));
        $this->disciplinaryRows[$key] = [
            'dbId' => '',
            'penaltyType' => '',
            'penalty' => '',
            'dateOfPenalty' => '',
            'authority' => '',
            'remarks' => '',
        ];

        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function removeDisciplinaryRow(string $key): void
    {
        unset($this->disciplinaryRows[$key]);
    }

    public function updatedDisciplinaryRows(mixed $value, ?string $key = null): void
    {
        if ($key === null || ! str_ends_with($key, '.penaltyType')) {
            return;
        }

        $rowKey = explode('.', $key)[0];
        if (! isset($this->disciplinaryRows[$rowKey])) {
            return;
        }

        $penalty = (string) ($this->disciplinaryRows[$rowKey]['penalty'] ?? '');
        $type = (string) ($this->disciplinaryRows[$rowKey]['penaltyType'] ?? '');

        if ($penalty !== '' && ! HrmsDisciplinaryPenalties::isValidPenaltyForType($type, $penalty)) {
            $this->disciplinaryRows[$rowKey]['penalty'] = '';
        }
    }

    public function hydrateDisciplinaryFromEmployee(HrmsEmployee $employee): void
    {
        $this->disciplinaryRows = [];

        $rows = $employee->relationLoaded('disciplinaryActions')
            ? $employee->disciplinaryActions
            : $employee->disciplinaryActions()->orderByDesc('actionDate')->get();

        foreach ($rows as $row) {
            $key = 'dp_'.Str::lower(Str::random(8));
            $penaltyType = filled($row->penaltyTypeId) ? (string) $row->penaltyTypeId : '';
            $penalty = filled($row->penaltyId) ? (string) $row->penaltyId : '';

            if ($penalty !== '' && $penaltyType !== '' && ! HrmsDisciplinaryPenalties::isValidPenaltyForType($penaltyType, $penalty)) {
                $penalty = '';
            }

            $this->disciplinaryRows[$key] = [
                'dbId' => (string) $row->id,
                'penaltyType' => $penaltyType,
                'penalty' => $penalty,
                'dateOfPenalty' => $row->actionDate?->format('d-m-Y') ?? '',
                'authority' => (string) ($row->authority ?? ''),
                'remarks' => (string) ($row->remarks ?? ''),
            ];
        }
    }

    protected function validateDisciplinaryRows(): void
    {
        $validTypeIds = HrmsDisciplinaryPenalties::activeTypeIds();

        foreach ($this->disciplinaryRows as $key => $row) {
            $type = trim((string) ($row['penaltyType'] ?? ''));
            $penalty = trim((string) ($row['penalty'] ?? ''));
            $date = trim((string) ($row['dateOfPenalty'] ?? ''));
            $authority = trim((string) ($row['authority'] ?? ''));
            $remarks = trim((string) ($row['remarks'] ?? ''));

            if ($type === '' && $penalty === '' && $date === '' && $authority === '' && $remarks === '') {
                continue;
            }

            if ($type === '' || ! in_array($type, $validTypeIds, true)) {
                $this->addError('disciplinaryRows.'.$key.'.penaltyType', __('Select Major or Minor.'));
            }

            if ($penalty === '' || ! HrmsDisciplinaryPenalties::isValidPenaltyForType($type, $penalty)) {
                $this->addError('disciplinaryRows.'.$key.'.penalty', __('Select a valid penalty.'));
            }

            if ($date === '') {
                $this->addError('disciplinaryRows.'.$key.'.dateOfPenalty', __('Date of Penalty is required.'));
            } elseif ($this->parseDisciplinaryDate($date) === null) {
                $this->addError('disciplinaryRows.'.$key.'.dateOfPenalty', __('Enter a valid date (dd-mm-yyyy).'));
            }
        }
    }

    protected function syncDisciplinaryForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];

        foreach ($this->disciplinaryRows as $row) {
            $type = trim((string) ($row['penaltyType'] ?? ''));
            $penalty = trim((string) ($row['penalty'] ?? ''));
            $date = trim((string) ($row['dateOfPenalty'] ?? ''));
            $authority = trim((string) ($row['authority'] ?? ''));
            $remarks = trim((string) ($row['remarks'] ?? ''));

            if ($type === '' && $penalty === '' && $date === '' && $authority === '' && $remarks === '') {
                continue;
            }

            $parsedDate = $this->parseDisciplinaryDate($date);
            if ($penalty === '' || $type === '' || $parsedDate === null) {
                continue;
            }

            if (! HrmsDisciplinaryPenalties::isValidPenaltyForType($type, $penalty)) {
                continue;
            }

            $penaltyTypeId = (int) $type;
            $penaltyId = (int) $penalty;

            $payload = [
                'employeeId' => $employeeId,
                'penaltyTypeId' => $penaltyTypeId,
                'penaltyId' => $penaltyId,
                'actionType' => HrmsDisciplinaryPenalties::penaltyLabel($penaltyId),
                'severity' => HrmsDisciplinaryPenalties::typeLabel($penaltyTypeId),
                'actionDate' => $parsedDate,
                'authority' => $authority !== '' ? $authority : null,
                'remarks' => $remarks !== '' ? $remarks : null,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            $canUpdateExisting = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
                ? $this->shouldReplaceExistingModuleRecordsOnSave()
                : true;

            if ($canUpdateExisting && $dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeDisciplinaryAction::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeDisciplinaryAction::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        $shouldReplace = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : true;

        if ($shouldReplace) {
            HrmsEmployeeDisciplinaryAction::query()
                ->where('employeeId', $employeeId)
                ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
                ->delete();
        }
    }

    protected function parseDisciplinaryDate(?string $value): ?string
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
