<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsDeputationOut;
use App\Models\HrmsEmployee;
use App\Support\HrmsAdPortalAccess;
use Carbon\Carbon;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeDeputationOuts
{
    /**
     * @var array<string, array{
     *     dbId: string,
     *     borrowingDepartment: string,
     *     payScale: string,
     *     designation: string,
     *     deputationPeriodYears: string,
     *     startDate: string,
     *     endDate: string
     * }>
     */
    public array $deputationRows = [];

    public function addDeputationRow(): void
    {
        abort_unless(HrmsAdPortalAccess::canAccessDeputation(), 403);

        $key = 'dep_'.Str::lower(Str::random(8));
        $this->deputationRows[$key] = [
            'dbId' => '',
            'borrowingDepartment' => '',
            'payScale' => '',
            'designation' => '',
            'deputationPeriodYears' => '',
            'startDate' => '',
            'endDate' => '',
        ];

        $this->js('window.initHrmsFlatpickrDates?.(document)');
    }

    public function removeDeputationRow(string $key): void
    {
        abort_unless(HrmsAdPortalAccess::canAccessDeputation(), 403);

        unset($this->deputationRows[$key]);

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    public function updatedDeputationRows(mixed $value, ?string $key = null): void
    {
        if (! is_string($key) || $key === '') {
            return;
        }

        $parts = explode('.', $key);
        if (count($parts) < 2) {
            return;
        }

        [$rowKey, $field] = $parts;
        if (! isset($this->deputationRows[$rowKey]) || ! is_array($this->deputationRows[$rowKey])) {
            return;
        }

        if ($field === 'startDate') {
            $parsed = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($this->deputationRows[$rowKey]['startDate'] ?? null)
                : null;
            $this->deputationRows[$rowKey]['startDate'] = method_exists($this, 'formatPostingDateForForm')
                ? (string) $this->formatPostingDateForForm($parsed)
                : (string) ($this->deputationRows[$rowKey]['startDate'] ?? '');
            $this->syncDeputationRowEndDate($rowKey);
            $this->dispatch('hrms-flatpickr-refresh');

            return;
        }

        if ($field === 'deputationPeriodYears') {
            $this->syncDeputationRowEndDate($rowKey);
        }
    }

    public function hydrateDeputationOutsFromEmployee(HrmsEmployee $employee): void
    {
        $this->deputationRows = [];

        $rows = $employee->relationLoaded('deputationOuts')
            ? $employee->deputationOuts
            : $employee->deputationOuts()->orderByDesc('startDate')->orderByDesc('id')->get();

        foreach ($rows as $row) {
            $key = 'dep_'.Str::lower(Str::random(8));
            $this->deputationRows[$key] = [
                'dbId' => (string) $row->id,
                'borrowingDepartment' => (string) ($row->borrowingDepartment ?? ''),
                'payScale' => (string) ($row->payScale ?? ''),
                'designation' => (string) ($row->designation ?? ''),
                'deputationPeriodYears' => filled($row->deputationPeriodYears)
                    ? (string) $row->deputationPeriodYears
                    : '',
                'startDate' => method_exists($this, 'formatPostingDateForForm')
                    ? (string) $this->formatPostingDateForForm($row->startDate)
                    : '',
                'endDate' => method_exists($this, 'formatPostingDateForForm')
                    ? (string) $this->formatPostingDateForForm($row->endDate)
                    : '',
            ];
        }
    }

    protected function syncDeputationRowEndDate(string $rowKey): void
    {
        if (! isset($this->deputationRows[$rowKey]) || ! is_array($this->deputationRows[$rowKey])) {
            return;
        }

        $start = method_exists($this, 'parsePostingDateInput')
            ? $this->parsePostingDateInput($this->deputationRows[$rowKey]['startDate'] ?? null)
            : null;
        $years = (int) ($this->deputationRows[$rowKey]['deputationPeriodYears'] ?? 0);

        if (! $start || $years < 1) {
            $this->deputationRows[$rowKey]['endDate'] = '';

            return;
        }

        $this->deputationRows[$rowKey]['endDate'] = Carbon::parse($start)
            ->addYears($years)
            ->format('d-m-Y');
    }

    protected function validateDeputationRows(): void
    {
        if ($this->deputationRows === []) {
            $this->addError('deputationRows', __('Add at least one Deputation Out record.'));

            return;
        }

        foreach ($this->deputationRows as $key => $row) {
            $borrowing = trim((string) ($row['borrowingDepartment'] ?? ''));
            $payScale = trim((string) ($row['payScale'] ?? ''));
            $designation = trim((string) ($row['designation'] ?? ''));
            $years = trim((string) ($row['deputationPeriodYears'] ?? ''));
            $startRaw = trim((string) ($row['startDate'] ?? ''));
            $endRaw = trim((string) ($row['endDate'] ?? ''));

            if (
                $borrowing === ''
                && $payScale === ''
                && $designation === ''
                && $years === ''
                && $startRaw === ''
                && $endRaw === ''
            ) {
                continue;
            }

            if ($borrowing === '') {
                $this->addError('deputationRows.'.$key.'.borrowingDepartment', __('Borrowing department is required.'));
            }
            if ($payScale === '') {
                $this->addError('deputationRows.'.$key.'.payScale', __('Pay scale is required.'));
            }
            if ($designation === '') {
                $this->addError('deputationRows.'.$key.'.designation', __('Designation is required.'));
            }
            if ($years === '' || (int) $years < 1) {
                $this->addError('deputationRows.'.$key.'.deputationPeriodYears', __('Deputation Out Period is required.'));
            }

            $start = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($startRaw !== '' ? $startRaw : null)
                : null;
            if ($start === null) {
                $this->addError('deputationRows.'.$key.'.startDate', __('Start Date is required.'));
            }

            $this->syncDeputationRowEndDate((string) $key);
            $end = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($this->deputationRows[$key]['endDate'] ?? null)
                : null;
            if ($end === null) {
                $this->addError('deputationRows.'.$key.'.endDate', __('End Date is required.'));
            } elseif ($start !== null && $end < $start) {
                $this->addError('deputationRows.'.$key.'.endDate', __('The End Date must be on or after the Start Date.'));
            }
        }
    }

    /**
     * @return array{keptIds: list<int>, createdStarts: list<string>}
     */
    protected function syncDeputationOutsForEmployee(HrmsEmployee $employee): array
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];
        $createdStarts = [];

        $canUpdateExisting = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : true;

        foreach ($this->deputationRows as $row) {
            $borrowing = trim((string) ($row['borrowingDepartment'] ?? ''));
            $payScale = trim((string) ($row['payScale'] ?? ''));
            $designation = trim((string) ($row['designation'] ?? ''));
            $years = (int) ($row['deputationPeriodYears'] ?? 0);
            $start = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($row['startDate'] ?? null)
                : null;
            $end = method_exists($this, 'parsePostingDateInput')
                ? $this->parsePostingDateInput($row['endDate'] ?? null)
                : null;

            if (
                $borrowing === ''
                && $payScale === ''
                && $designation === ''
                && $years < 1
                && $start === null
                && $end === null
            ) {
                continue;
            }

            if ($borrowing === '' || $payScale === '' || $designation === '' || $years < 1 || $start === null || $end === null) {
                continue;
            }

            $payload = [
                'employeeId' => $employeeId,
                'borrowingDepartment' => $borrowing,
                'payScale' => $payScale,
                'designation' => $designation,
                'deputationPeriodYears' => $years,
                'startDate' => $start,
                'endDate' => $end,
                'status' => 'active',
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));

            if ($canUpdateExisting && $dbId !== '' && ctype_digit($dbId)) {
                HrmsDeputationOut::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                if (
                    method_exists($this, 'deputationDuplicateExists')
                    && $this->deputationDuplicateExists($employeeId, $designation, $start, $end)
                ) {
                    continue;
                }

                $created = HrmsDeputationOut::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
                $createdStarts[] = $start;
            }
        }

        $shouldReplace = method_exists($this, 'shouldReplaceExistingModuleRecordsOnSave')
            ? $this->shouldReplaceExistingModuleRecordsOnSave()
            : true;

        if ($shouldReplace) {
            $deleteQuery = HrmsDeputationOut::query()->where('employeeId', $employeeId);
            if ($keptIds !== []) {
                $deleteQuery->whereNotIn('id', $keptIds);
            }
            $deleteQuery->delete();
        }

        return [
            'keptIds' => $keptIds,
            'createdStarts' => $createdStarts,
        ];
    }
}
