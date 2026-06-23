<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeTrainingRecord;
use App\Support\HrmsEmployeeRecordStorage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

trait ManagesHrmsEmployeeTrainingRecords
{
    /**
     * @var array<string, array{dbId: string, title: string, provider: string, trainingType: string, startDate: string, endDate: string, duration: string, status: string, notes: string, existingCertificatePath: string, existingCertificateName: string}>
     */
    public array $trainingRecordRows = [];

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $trainingCertificateFiles = [];

    public function addTrainingRecord(): void
    {
        $key = 'tr_'.Str::lower(Str::random(8));
        $this->trainingRecordRows[$key] = [
            'dbId' => '',
            'title' => '',
            'provider' => '',
            'trainingType' => '',
            'startDate' => '',
            'endDate' => '',
            'duration' => '',
            'status' => 'completed',
            'notes' => '',
            'existingCertificatePath' => '',
            'existingCertificateName' => '',
        ];
        $this->trainingCertificateFiles[$key] = null;
    }

    public function removeTrainingRecord(string $key): void
    {
        unset($this->trainingRecordRows[$key], $this->trainingCertificateFiles[$key]);
    }

    public function hydrateTrainingRecordsFromEmployee(HrmsEmployee $employee): void
    {
        $this->trainingRecordRows = [];
        $this->trainingCertificateFiles = [];

        foreach ($employee->trainingRecords as $record) {
            $key = 'tr_'.Str::lower(Str::random(8));
            $certPath = (string) ($record->certificatePath ?? '');
            $this->trainingRecordRows[$key] = [
                'dbId' => (string) $record->id,
                'title' => (string) ($record->title ?? ''),
                'provider' => (string) ($record->provider ?? ''),
                'trainingType' => (string) ($record->trainingType ?? ''),
                'startDate' => $record->startDate?->format('Y-m-d') ?? '',
                'endDate' => $record->endDate?->format('Y-m-d') ?? '',
                'duration' => (string) ($record->duration ?? ''),
                'status' => (string) ($record->status ?? 'completed'),
                'notes' => (string) ($record->notes ?? ''),
                'existingCertificatePath' => $certPath,
                'existingCertificateName' => $certPath !== '' ? basename($certPath) : '',
            ];
            $this->trainingCertificateFiles[$key] = null;
        }
    }

    protected function validateTrainingRecords(): void
    {
        foreach ($this->trainingRecordRows as $key => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $provider = trim((string) ($row['provider'] ?? ''));
            $from = trim((string) ($row['startDate'] ?? ''));
            $to = trim((string) ($row['endDate'] ?? ''));

            if ($title === '' && $provider === '' && $from === '' && $to === '') {
                continue;
            }

            if ($title === '') {
                $this->addError('trainingRecordRows.'.$key.'.title', __('Training title is required for a training record row.'));
            }

            if ($from !== '' && $to !== '' && $to < $from) {
                $this->addError('trainingRecordRows.'.$key.'.endDate', __('End date must be on or after start date.'));
            }
        }
    }

    protected function syncTrainingRecordsForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];

        foreach ($this->trainingRecordRows as $key => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $provider = trim((string) ($row['provider'] ?? ''));
            $from = trim((string) ($row['startDate'] ?? ''));
            $to = trim((string) ($row['endDate'] ?? ''));

            if ($title === '' && $provider === '' && $from === '' && $to === '') {
                continue;
            }

            $existingPath = trim((string) ($row['existingCertificatePath'] ?? ''));
            $certPath = HrmsEmployeeRecordStorage::storeCertificate(
                $employeeId,
                $this->trainingCertificateFiles[$key] ?? null,
                $existingPath !== '' ? $existingPath : null,
            );

            $payload = [
                'employeeId' => $employeeId,
                'title' => $title,
                'provider' => trim((string) ($row['provider'] ?? '')) ?: null,
                'trainingType' => trim((string) ($row['trainingType'] ?? '')) ?: null,
                'startDate' => $from !== '' ? $from : null,
                'endDate' => $to !== '' ? $to : null,
                'duration' => trim((string) ($row['duration'] ?? '')) ?: null,
                'status' => trim((string) ($row['status'] ?? 'completed')) ?: 'completed',
                'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                'certificatePath' => $certPath,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeTrainingRecord::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeTrainingRecord::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        $toDelete = HrmsEmployeeTrainingRecord::query()
            ->where('employeeId', $employeeId)
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->get();

        foreach ($toDelete as $record) {
            HrmsEmployeeRecordStorage::deleteIfExists($record->certificatePath);
            $record->delete();
        }
    }
}
