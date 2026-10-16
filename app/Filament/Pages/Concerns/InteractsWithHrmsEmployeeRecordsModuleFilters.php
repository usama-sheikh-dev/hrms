<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\HrmsChargeType;
use App\Models\HrmsDeputationOut;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeCharge;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsDeathCaseOptions;
use App\Support\HrmsDisciplinaryPenalties;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsOfficeScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Module-specific filters for Employee Records list pages.
 *
 * @property string $module
 */
trait InteractsWithHrmsEmployeeRecordsModuleFilters
{
    public string $moduleDateFrom = '';

    public string $moduleDateTo = '';

    public string $moduleTextFilter = '';

    public string $moduleSelectFilter = '';

    public string $moduleSelectFilter2 = '';

    public string $moduleFlagFilter = 'all';

    public string $moduleAmountMin = '';

    public string $moduleAmountMax = '';

    protected function resetModuleFilters(): void
    {
        $this->moduleDateFrom = '';
        $this->moduleDateTo = '';
        $this->moduleTextFilter = '';
        $this->moduleSelectFilter = '';
        $this->moduleSelectFilter2 = '';
        $this->moduleFlagFilter = 'all';
        $this->moduleAmountMin = '';
        $this->moduleAmountMax = '';
    }

    protected function hasActiveModuleFilters(): bool
    {
        return trim($this->moduleDateFrom) !== ''
            || trim($this->moduleDateTo) !== ''
            || trim($this->moduleTextFilter) !== ''
            || trim($this->moduleSelectFilter) !== ''
            || trim($this->moduleSelectFilter2) !== ''
            || ($this->moduleFlagFilter !== '' && $this->moduleFlagFilter !== 'all')
            || trim($this->moduleAmountMin) !== ''
            || trim($this->moduleAmountMax) !== '';
    }

    public function updatedModuleDateFrom(): void
    {
        $this->page = 1;
    }

    public function updatedModuleDateTo(): void
    {
        $this->page = 1;
    }

    public function updatedModuleTextFilter(): void
    {
        $this->page = 1;
    }

    public function updatedModuleSelectFilter(): void
    {
        if ($this->module === 'disciplinary') {
            $this->moduleSelectFilter2 = '';
        }
        $this->page = 1;
    }

    public function updatedModuleSelectFilter2(): void
    {
        $this->page = 1;
    }

    public function updatedModuleFlagFilter(): void
    {
        $this->page = 1;
    }

    public function updatedModuleAmountMin(): void
    {
        $this->page = 1;
    }

    public function updatedModuleAmountMax(): void
    {
        $this->page = 1;
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    protected function applyModuleFiltersToQuery(Builder $query): void
    {
        match ($this->module) {
            'posting' => $this->applyPostingFilters($query),
            'deputation' => $this->applyDeputationFilters($query),
            'disciplinary' => $this->applyDisciplinaryFilters($query),
            'medical_reimbursement' => $this->applyMedicalFilters($query),
            'house_requisition' => $this->applyHouseFilters($query),
            'death_case' => $this->applyDeathFilters($query),
            'charges' => $this->applyChargeFilters($query),
            default => null,
        };
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyPostingFilters(Builder $query): void
    {
        // Base list already uses whereHas('postings'). Only add a second
        // whereHas when posting-specific filters are actually set.
        $hasFlag = $this->moduleFlagFilter !== '' && $this->moduleFlagFilter !== 'all';
        $hasSelect = $this->moduleSelectFilter !== '';
        $hasSelect2 = $this->moduleSelectFilter2 !== '';
        $hasDates = trim($this->moduleDateFrom) !== '' || trim($this->moduleDateTo) !== '';

        if (! $hasFlag && ! $hasSelect && ! $hasSelect2 && ! $hasDates) {
            return;
        }

        $query->whereHas('postings', function (Builder $q): void {
            if ($this->moduleFlagFilter === 'current') {
                $q->where('isCurrent', true);
            } elseif ($this->moduleFlagFilter === 'ops') {
                $q->where('opsEnabled', true);
            } elseif ($this->moduleFlagFilter === 'no_ops') {
                $q->where(function (Builder $inner): void {
                    $inner->where('opsEnabled', false)->orWhereNull('opsEnabled');
                });
            }

            if ($this->moduleSelectFilter2 !== '') {
                $q->where('designationId', (int) $this->moduleSelectFilter2);
            }

            if ($this->moduleSelectFilter !== '') {
                $q->where('employeeTypeId', (int) $this->moduleSelectFilter);
            }

            $this->applyDateRangeToRelation($q, 'dateFrom', 'dateTo');
        });
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyDeputationFilters(Builder $query): void
    {
        // Base list already uses whereHas('deputationOuts'). Only add a second
        // whereHas when deputation-specific filters are actually set.
        $hasSelect = $this->moduleSelectFilter !== '';
        $hasSelect2 = $this->moduleSelectFilter2 !== '';
        $hasText = trim($this->moduleTextFilter) !== '';
        $hasDates = trim($this->moduleDateFrom) !== '' || trim($this->moduleDateTo) !== '';

        if (! $hasSelect && ! $hasSelect2 && ! $hasText && ! $hasDates) {
            return;
        }

        $query->whereHas('deputationOuts', function (Builder $q): void {
            if ($this->moduleSelectFilter !== '') {
                $q->where('status', $this->moduleSelectFilter);
            }

            if ($this->moduleSelectFilter2 !== '') {
                $q->where('deputationPeriodYears', (int) $this->moduleSelectFilter2);
            }

            $text = trim($this->moduleTextFilter);
            if ($text !== '') {
                $like = '%'.$text.'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('borrowingDepartment', 'LIKE', $like)
                        ->orWhere('designation', 'LIKE', $like)
                        ->orWhere('payScale', 'LIKE', $like);
                });
            }

            $this->applyDateRangeToRelation($q, 'startDate', 'endDate');
        });
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyDisciplinaryFilters(Builder $query): void
    {
        $query->whereHas('disciplinaryActions', function (Builder $q): void {
            if ($this->moduleSelectFilter !== '') {
                $q->where('penaltyTypeId', (int) $this->moduleSelectFilter);
            }

            if ($this->moduleSelectFilter2 !== '') {
                $q->where('penaltyId', (int) $this->moduleSelectFilter2);
            }

            $text = trim($this->moduleTextFilter);
            if ($text !== '') {
                $like = '%'.$text.'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('authority', 'LIKE', $like)
                        ->orWhere('actionType', 'LIKE', $like)
                        ->orWhere('remarks', 'LIKE', $like);
                });
            }

            $this->applySingleDateRangeToRelation($q, 'actionDate');
        });
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyMedicalFilters(Builder $query): void
    {
        $query->whereHas('medicalReimbursements', function (Builder $q): void {
            $text = trim($this->moduleTextFilter);
            if ($text !== '') {
                $q->where('natureOfTreatment', 'LIKE', '%'.$text.'%');
            }

            if (is_numeric($this->moduleAmountMin)) {
                $q->where('reimbursementAmount', '>=', (float) $this->moduleAmountMin);
            }

            if (is_numeric($this->moduleAmountMax)) {
                $q->where('reimbursementAmount', '<=', (float) $this->moduleAmountMax);
            }

            $this->applySingleDateRangeToRelation($q, 'dateOfLatter');
        });

        if ($this->moduleFlagFilter === 'multiple') {
            $query->has('medicalReimbursements', '>', 1);
        }
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyHouseFilters(Builder $query): void
    {
        $query->whereHas('houseRequisitions', function (Builder $q): void {
            if ($this->moduleSelectFilter !== '') {
                $q->where('typeOfAccommodation', $this->moduleSelectFilter);
            }

            if ($this->moduleSelectFilter2 !== '') {
                $q->where('hiringType', $this->moduleSelectFilter2);
            }

            $text = trim($this->moduleTextFilter);
            if ($text !== '') {
                $like = '%'.$text.'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('nameOfOwner', 'LIKE', $like)
                        ->orWhere('allottedAccommodationAddress', 'LIKE', $like)
                        ->orWhere('hiredHouseAddress', 'LIKE', $like);
                });
            }

            $from = $this->parseFilterDateYmd($this->moduleDateFrom);
            $to = $this->parseFilterDateYmd($this->moduleDateTo);
            if ($from !== null) {
                $q->where(function (Builder $inner) use ($from): void {
                    $inner->whereDate('paidFromDate', '>=', $from)
                        ->orWhereDate('hiringPaidFromDate', '>=', $from)
                        ->orWhereDate('startDateOfLeaseAgreement', '>=', $from);
                });
            }
            if ($to !== null) {
                $q->where(function (Builder $inner) use ($to): void {
                    $inner->whereDate('paidToDate', '<=', $to)
                        ->orWhereDate('hiringPaidToDate', '<=', $to)
                        ->orWhereDate('endDateOfLeaseAgreement', '<=', $to);
                });
            }
        });
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyDeathFilters(Builder $query): void
    {
        $query->whereHas('deathCases', function (Builder $q): void {
            if ($this->moduleSelectFilter !== '') {
                $q->where('deathCauseId', (int) $this->moduleSelectFilter);
            }

            if ($this->moduleFlagFilter === 'with_doc') {
                $q->whereNotNull('documentPath')->where('documentPath', '!=', '');
            } elseif ($this->moduleFlagFilter === 'without_doc') {
                $q->where(function (Builder $inner): void {
                    $inner->whereNull('documentPath')->orWhere('documentPath', '');
                });
            }

            $text = trim($this->moduleTextFilter);
            if ($text !== '') {
                $like = '%'.$text.'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('placeOfDeath', 'LIKE', $like)
                        ->orWhere('deathCertificateNo', 'LIKE', $like)
                        ->orWhere('caseReference', 'LIKE', $like)
                        ->orWhere('remarks', 'LIKE', $like);
                });
            }

            $this->applySingleDateRangeToRelation($q, 'dateOfDeath');
        });
    }

    /**
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    private function applyChargeFilters(Builder $query): void
    {
        $query->whereHas('charges', function (Builder $q): void {
            if ($this->moduleSelectFilter !== '') {
                $q->where('chargeTypeId', (int) $this->moduleSelectFilter);
            }

            if ($this->moduleSelectFilter2 !== '') {
                $q->where('status', $this->moduleSelectFilter2);
            }

            $scope = trim($this->moduleTextFilter);
            if ($scope !== '') {
                $q->where('officeScope', $scope);
            }

            if ($this->moduleFlagFilter === 'active') {
                $today = Carbon::today()->toDateString();
                $q->where('status', HrmsEmployeeCharge::STATUS_ACTIVE)
                    ->where(function (Builder $inner) use ($today): void {
                        $inner->whereNull('endDate')->orWhereDate('endDate', '>=', $today);
                    });
            }

            $this->applyDateRangeToRelation($q, 'startDate', 'endDate');
        });
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $q
     */
    private function applyDateRangeToRelation(Builder $q, string $fromCol, string $toCol): void
    {
        $from = $this->parseFilterDateYmd($this->moduleDateFrom);
        $to = $this->parseFilterDateYmd($this->moduleDateTo);

        if ($from !== null) {
            $q->whereDate($fromCol, '>=', $from);
        }
        if ($to !== null) {
            $q->where(function (Builder $inner) use ($to, $toCol, $fromCol): void {
                $inner->whereDate($toCol, '<=', $to)
                    ->orWhere(function (Builder $open) use ($to, $toCol, $fromCol): void {
                        $open->whereNull($toCol)->whereDate($fromCol, '<=', $to);
                    });
            });
        }
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $q
     */
    private function applySingleDateRangeToRelation(Builder $q, string $column): void
    {
        $from = $this->parseFilterDateYmd($this->moduleDateFrom);
        $to = $this->parseFilterDateYmd($this->moduleDateTo);

        if ($from !== null) {
            $q->whereDate($column, '>=', $from);
        }
        if ($to !== null) {
            $q->whereDate($column, '<=', $to);
        }
    }

    protected function parseFilterDateYmd(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value) === 1) {
                return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
            }

            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function moduleSelectOptions(): array
    {
        $options = [['id' => '', 'name' => $this->moduleSelectPlaceholder()]];

        if ($this->module === 'posting') {
            $query = HrmsEmployeeType::query()
                ->active()
                ->listed()
                ->orderBy('sortOrder')
                ->orderBy('name');

            $allowed = HrmsAdPortalAccess::managedEmploymentTypeCodes();
            if ($allowed !== null) {
                $query->whereIn('code', $allowed);
            }

            foreach ($query->get(['id', 'name']) as $type) {
                $options[] = [
                    'id' => (string) $type->id,
                    'name' => (string) $type->name,
                ];
            }

            return $options;
        }

        $map = match ($this->module) {
            'deputation' => HrmsDeputationOut::statusOptions(),
            'disciplinary' => HrmsDisciplinaryPenalties::typeOptions(),
            'house_requisition' => HrmsHouseRequisitionOptions::accommodationTypeOptions(),
            'death_case' => HrmsDeathCaseOptions::causeOptions(),
            'charges' => HrmsChargeType::selectOptions(),
            default => [],
        };

        foreach ($map as $id => $name) {
            $options[] = ['id' => (string) $id, 'name' => (string) $name];
        }

        return $options;
    }

    public function moduleSelect2Placeholder(): string
    {
        return match ($this->module) {
            'posting' => __('All posting designations'),
            'deputation' => __('All periods'),
            'disciplinary' => __('All penalties'),
            'house_requisition' => __('All hiring types'),
            'charges' => __('All charge statuses'),
            default => __('All'),
        };
    }

    public function moduleFlagPlaceholder(): string
    {
        return match ($this->module) {
            'posting' => __('All postings'),
            'medical_reimbursement' => __('All claims'),
            'death_case' => __('All documents'),
            'charges' => __('All charges'),
            default => __('All'),
        };
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function moduleSelect2Options(): array
    {
        return once(function (): array {
            return $this->buildModuleSelect2Options();
        });
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function buildModuleSelect2Options(): array
    {
        $options = [['id' => '', 'name' => $this->moduleSelect2Placeholder()]];

        if ($this->module === 'posting') {
            foreach (HrmsDesignation::query()->active()->withNonEmptyName()->orderBy('name')->get(['id', 'name']) as $d) {
                $options[] = ['id' => (string) $d->id, 'name' => (string) $d->name];
            }
        } elseif ($this->module === 'deputation') {
            foreach (HrmsDeputationOut::periodYearOptions() as $years => $label) {
                $options[] = ['id' => (string) $years, 'name' => (string) $label];
            }
        } elseif ($this->module === 'disciplinary') {
            $typeId = $this->moduleSelectFilter !== '' ? $this->moduleSelectFilter : null;
            foreach (HrmsDisciplinaryPenalties::penaltyOptions($typeId) as $id => $name) {
                $options[] = ['id' => (string) $id, 'name' => (string) $name];
            }
        } elseif ($this->module === 'house_requisition') {
            foreach (HrmsHouseRequisitionOptions::hiringTypeOptions() as $id => $name) {
                $options[] = ['id' => (string) $id, 'name' => (string) $name];
            }
        } elseif ($this->module === 'charges') {
            foreach ([
                HrmsEmployeeCharge::STATUS_ACTIVE => __('Active'),
                HrmsEmployeeCharge::STATUS_COMPLETED => __('Completed'),
                HrmsEmployeeCharge::STATUS_CANCELLED => __('Cancelled'),
            ] as $id => $name) {
                $options[] = ['id' => $id, 'name' => $name];
            }
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function moduleFlagOptions(): array
    {
        return match ($this->module) {
            'posting' => [
                ['id' => 'all', 'name' => __('All postings')],
                ['id' => 'current', 'name' => __('Current only')],
                ['id' => 'ops', 'name' => __('OPS enabled')],
                ['id' => 'no_ops', 'name' => __('OPS not enabled')],
            ],
            'medical_reimbursement' => [
                ['id' => 'all', 'name' => __('All claims')],
                ['id' => 'multiple', 'name' => __('Multiple claims')],
            ],
            'death_case' => [
                ['id' => 'all', 'name' => __('All documents')],
                ['id' => 'with_doc', 'name' => __('With document')],
                ['id' => 'without_doc', 'name' => __('Without document')],
            ],
            'charges' => [
                ['id' => 'all', 'name' => __('All charges')],
                ['id' => 'active', 'name' => __('Active charges only')],
            ],
            default => [
                ['id' => 'all', 'name' => __('All')],
            ],
        };
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function moduleOfficeScopeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All office scopes')]];
        foreach (HrmsOfficeScope::postingDropdownOptions() as $option) {
            $options[] = [
                'id' => (string) ($option['id'] ?? ''),
                'name' => (string) ($option['name'] ?? ''),
            ];
        }

        return $options;
    }

    public function moduleSelectPlaceholder(): string
    {
        return match ($this->module) {
            'posting' => __('All posting emp. types'),
            'deputation' => __('All deputation statuses'),
            'disciplinary' => __('All penalty types'),
            'house_requisition' => __('All accommodation types'),
            'death_case' => __('All causes'),
            'charges' => __('All charge types'),
            default => __('All'),
        };
    }

    public function moduleTextPlaceholder(): string
    {
        return match ($this->module) {
            'deputation' => __('Search dept, designation…'),
            'disciplinary' => __('Search authority…'),
            'medical_reimbursement' => __('Search nature of treatment…'),
            'house_requisition' => __('Search owner, address…'),
            'death_case' => __('Search place, certificate…'),
            default => __('Search…'),
        };
    }

    public function showModuleSelectFilter(): bool
    {
        return in_array($this->module, [
            'posting', 'deputation', 'disciplinary', 'house_requisition', 'death_case', 'charges',
        ], true);
    }

    public function showModuleSelect2Filter(): bool
    {
        return in_array($this->module, [
            'posting', 'deputation', 'disciplinary', 'house_requisition', 'charges',
        ], true);
    }

    public function showModuleFlagFilter(): bool
    {
        return in_array($this->module, [
            'posting', 'medical_reimbursement', 'death_case', 'charges',
        ], true);
    }

    public function showModuleTextFilter(): bool
    {
        return in_array($this->module, [
            'deputation', 'disciplinary', 'medical_reimbursement', 'house_requisition', 'death_case',
        ], true);
    }

    public function showModuleDateRange(): bool
    {
        return in_array($this->module, [
            'posting', 'deputation', 'disciplinary', 'medical_reimbursement',
            'house_requisition', 'death_case', 'charges',
        ], true);
    }

    public function showModuleAmountRange(): bool
    {
        return $this->module === 'medical_reimbursement';
    }

    public function showModuleOfficeScopeFilter(): bool
    {
        return $this->module === 'charges';
    }
}
