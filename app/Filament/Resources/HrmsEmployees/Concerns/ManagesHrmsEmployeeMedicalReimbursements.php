<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Support\HrmsMedicalReimbursementOptions;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeMedicalReimbursements
{
    /**
     * @var array<string, array{dbId: string, reimbursementAmount: string, dateOfLatter: string, natureOfTreatment: string}>
     */
    public array $medicalReimbursementRows = [];

    public function addMedicalReimbursementRow(): void
    {
        $key = 'mr_'.Str::lower(Str::random(8));
        $this->medicalReimbursementRows[$key] = [
            'dbId' => '',
            'reimbursementAmount' => '',
            'dateOfLatter' => '',
            'natureOfTreatment' => '',
        ];

        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public function removeMedicalReimbursementRow(string $key): void
    {
        unset($this->medicalReimbursementRows[$key]);

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    public function hydrateMedicalReimbursementsFromEmployee(HrmsEmployee $employee): void
    {
        $this->medicalReimbursementRows = [];

        $rows = $employee->relationLoaded('medicalReimbursements')
            ? $employee->medicalReimbursements
            : $employee->medicalReimbursements()->orderByDesc('dateOfLatter')->orderByDesc('id')->get();

        foreach ($rows as $row) {
            $key = 'mr_'.Str::lower(Str::random(8));
            $this->medicalReimbursementRows[$key] = [
                'dbId' => (string) $row->id,
                'reimbursementAmount' => filled($row->reimbursementAmount)
                    ? (string) $row->reimbursementAmount
                    : '',
                'dateOfLatter' => method_exists($this, 'formatPostingDateForForm')
                    ? (string) $this->formatPostingDateForForm($row->dateOfLatter)
                    : '',
                'natureOfTreatment' => (string) ($row->natureOfTreatment ?: ''),
            ];
        }
    }

    protected function validateMedicalReimbursementRows(): void
    {
        $natureKeys = array_keys(HrmsMedicalReimbursementOptions::natureOfTreatmentOptions());

        foreach ($this->medicalReimbursementRows as $key => $row) {
            $amount = trim((string) ($row['reimbursementAmount'] ?? ''));
            $dateRaw = trim((string) ($row['dateOfLatter'] ?? ''));
            $nature = trim((string) ($row['natureOfTreatment'] ?? ''));

            if ($amount === '' && $dateRaw === '' && $nature === '') {
                continue;
            }

            if ($amount === '' || ! is_numeric($amount) || (float) $amount < 0) {
                $this->addError(
                    'medicalReimbursementRows.'.$key.'.reimbursementAmount',
                    __('Re-imbursement Amount is required.')
                );
            }

            if ($nature === '' || ! in_array($nature, $natureKeys, true)) {
                $this->addError(
                    'medicalReimbursementRows.'.$key.'.natureOfTreatment',
                    __('Nature of Treatment is required.')
                );
            }

            if ($dateRaw !== '' && method_exists($this, 'parsePostingDateInput')) {
                $parsed = $this->parsePostingDateInput($dateRaw);
                if ($parsed === null) {
                    $this->addError(
                        'medicalReimbursementRows.'.$key.'.dateOfLatter',
                        __('Enter a valid Date of Latter.')
                    );
                }
            }
        }

        if ($this->medicalReimbursementRows === []) {
            $this->addError('medicalReimbursementRows', __('Add at least one medical reimbursement.'));
        }
    }

    protected function syncMedicalReimbursementsForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];

        foreach ($this->medicalReimbursementRows as $row) {
            $amount = trim((string) ($row['reimbursementAmount'] ?? ''));
            $nature = trim((string) ($row['natureOfTreatment'] ?? ''));
            $dateRaw = trim((string) ($row['dateOfLatter'] ?? ''));

            if ($amount === '' && $nature === '' && $dateRaw === '') {
                continue;
            }

            if ($amount === '' || $nature === '') {
                continue;
            }

            $date = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($dateRaw !== '' ? $dateRaw : null)
                : null;

            $payload = [
                'employeeId' => $employeeId,
                'reimbursementAmount' => $amount,
                'dateOfLatter' => $date,
                'natureOfTreatment' => $nature,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            $canUpdateExisting = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
                ? $this->shouldReplaceExistingModuleRecordsOnSave()
                : true;

            if ($canUpdateExisting && $dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeMedicalReimbursement::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeMedicalReimbursement::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        $shouldReplace = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : true;

        if ($shouldReplace) {
            $deleteQuery = HrmsEmployeeMedicalReimbursement::query()->where('employeeId', $employeeId);
            if ($keptIds !== []) {
                $deleteQuery->whereNotIn('id', $keptIds);
            }
            $deleteQuery->delete();
        }
    }
}
