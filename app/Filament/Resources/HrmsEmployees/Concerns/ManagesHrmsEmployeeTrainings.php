<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeTraining;
use Carbon\Carbon;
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
            'locationType' => '',
            'organizedBy' => '',
            'countryCity' => '',
            'dateFrom' => '',
            'dateTo' => '',
        ];

        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public function removeTrainingRow(string $key): void
    {
        unset($this->trainingRows[$key]);

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    public function hydrateTrainingsFromEmployee(HrmsEmployee $employee): void
    {
        $this->trainingRows = [];

        $trainings = $employee->relationLoaded('trainings')
            ? $employee->trainings
            : $employee->trainings()->orderByDesc('dateFrom')->orderByDesc('id')->get();

        foreach ($trainings as $training) {
            $key = 'tr_'.Str::lower(Str::random(8));
            $this->trainingRows[$key] = [
                'dbId' => (string) $training->id,
                'title' => (string) ($training->title ?? ''),
                'locationType' => (string) ($training->locationType ?: ''),
                'organizedBy' => (string) ($training->organizedBy ?? ''),
                'countryCity' => (string) ($training->countryCity ?? ''),
                'dateFrom' => $this->formatTrainingDateForForm($training->dateFrom),
                'dateTo' => $this->formatTrainingDateForForm($training->dateTo),
            ];
        }
    }

    protected function validateTrainingRows(): void
    {
        foreach ($this->trainingRows as $key => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $organizedBy = trim((string) ($row['organizedBy'] ?? ''));
            $countryCity = trim((string) ($row['countryCity'] ?? ''));
            $fromRaw = trim((string) ($row['dateFrom'] ?? ''));
            $toRaw = trim((string) ($row['dateTo'] ?? ''));
            $locationType = trim((string) ($row['locationType'] ?? ''));

            if ($title === '' && $organizedBy === '' && $countryCity === '' && $fromRaw === '' && $toRaw === '') {
                continue;
            }

            if ($title === '') {
                $this->addError('trainingRows.'.$key.'.title', __('Title is required for a training row.'));
            }

            if ($locationType !== '' && ! array_key_exists($locationType, HrmsEmployeeTraining::locationTypeOptions())) {
                $this->addError('trainingRows.'.$key.'.locationType', __('Select Local or Foreign.'));
            }

            $from = $this->parseTrainingDateInput($fromRaw);
            $to = $this->parseTrainingDateInput($toRaw);

            if ($from !== null && $to !== null && $to < $from) {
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
            $from = $this->parseTrainingDateInput($row['dateFrom'] ?? null);
            $to = $this->parseTrainingDateInput($row['dateTo'] ?? null);
            $locationType = trim((string) ($row['locationType'] ?? ''));

            if ($title === '' && $organizedBy === '' && $countryCity === '' && $from === null && $to === null) {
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
                'dateFrom' => $from,
                'dateTo' => $to,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            // Create-only More pages never update prior rows — only insert.
            $canUpdateExisting = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
                ? $this->shouldReplaceExistingModuleRecordsOnSave()
                : true;

            if ($canUpdateExisting && $dbId !== '' && ctype_digit($dbId)) {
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

        // Edit accordion: form is the full set — remove rows the user deleted in the UI.
        // More create-only: never wipe trainings that were not on this empty form.
        $shouldReplace = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : true;

        if ($shouldReplace) {
            $deleteQuery = HrmsEmployeeTraining::query()->where('employeeId', $employeeId);
            if ($keptIds !== []) {
                $deleteQuery->whereNotIn('id', $keptIds);
            }
            $deleteQuery->delete();
        }
    }

    protected function formatTrainingDateForForm(mixed $date): string
    {
        if (method_exists($this, 'formatPostingDateForForm')) {
            return (string) $this->formatPostingDateForForm($date);
        }

        if (! filled($date)) {
            return '';
        }

        try {
            if ($date instanceof \Carbon\CarbonInterface) {
                return $date->format('d-m-Y');
            }

            return Carbon::parse((string) $date)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    protected function parseTrainingDateInput(mixed $value): ?string
    {
        if (method_exists($this, 'parsePostingDateInput')) {
            return $this->parsePostingDateInput($value);
        }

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
