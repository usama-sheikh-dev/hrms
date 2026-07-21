<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeTraining;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeTrainings
{
    /**
     * @var array<string, array{dbId: string, title: string, locationType: string, organizedBy: string, countryCity: string, dateFrom: string, dateTo: string}>
     */
    public array $trainingRows = [];

    public function addTrainingRow(): void
    {
        $key = 'tr_'.Str::lower(Str::random(8));
        $this->trainingRows[$key] = [
            'dbId' => '',
            'title' => '',
            'locationType' => HrmsEmployeeTraining::LOCATION_LOCAL,
            'organizedBy' => '',
            'countryCity' => '',
            'dateFrom' => '',
            'dateTo' => '',
        ];
    }

    public function removeTrainingRow(string $key): void
    {
        unset($this->trainingRows[$key]);
    }

    public function hydrateTrainingsFromEmployee(HrmsEmployee $employee): void
    {
        $this->trainingRows = [];

        $trainings = $employee->relationLoaded('trainings')
            ? $employee->trainings
            : $employee->trainings()->orderByDesc('dateFrom')->get();

        foreach ($trainings as $training) {
            $key = 'tr_'.Str::lower(Str::random(8));
            $this->trainingRows[$key] = [
                'dbId' => (string) $training->id,
                'title' => (string) ($training->title ?? ''),
                'locationType' => (string) ($training->locationType ?: HrmsEmployeeTraining::LOCATION_LOCAL),
                'organizedBy' => (string) ($training->organizedBy ?? ''),
                'countryCity' => (string) ($training->countryCity ?? ''),
                'dateFrom' => $training->dateFrom?->format('Y-m-d') ?? '',
                'dateTo' => $training->dateTo?->format('Y-m-d') ?? '',
            ];
        }
    }

    protected function validateTrainingRows(): void
    {
        foreach ($this->trainingRows as $key => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $organizedBy = trim((string) ($row['organizedBy'] ?? ''));
            $countryCity = trim((string) ($row['countryCity'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));
            $locationType = trim((string) ($row['locationType'] ?? ''));

            if ($title === '' && $organizedBy === '' && $countryCity === '' && $from === '' && $to === '') {
                continue;
            }

            if ($title === '') {
                $this->addError('trainingRows.'.$key.'.title', __('Title is required for a training row.'));
            }

            if ($locationType !== '' && ! array_key_exists($locationType, HrmsEmployeeTraining::locationTypeOptions())) {
                $this->addError('trainingRows.'.$key.'.locationType', __('Select Local or Foreign.'));
            }

            if ($from !== '' && $to !== '' && $to < $from) {
                $this->addError('trainingRows.'.$key.'.dateTo', __('To date must be on or after From date.'));
            }
        }
    }

    protected function syncTrainingsForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];

        foreach ($this->trainingRows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $organizedBy = trim((string) ($row['organizedBy'] ?? ''));
            $countryCity = trim((string) ($row['countryCity'] ?? ''));
            $from = trim((string) ($row['dateFrom'] ?? ''));
            $to = trim((string) ($row['dateTo'] ?? ''));
            $locationType = trim((string) ($row['locationType'] ?? ''));

            if ($title === '' && $organizedBy === '' && $countryCity === '' && $from === '' && $to === '') {
                continue;
            }

            if ($title === '') {
                continue;
            }

            $payload = [
                'employeeId' => $employeeId,
                'title' => $title,
                'locationType' => $locationType !== '' ? $locationType : null,
                'organizedBy' => $organizedBy !== '' ? $organizedBy : null,
                'countryCity' => $countryCity !== '' ? $countryCity : null,
                'dateFrom' => $from !== '' ? $from : null,
                'dateTo' => $to !== '' ? $to : null,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeTraining::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeTraining::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        HrmsEmployeeTraining::query()
            ->where('employeeId', $employeeId)
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }
}
