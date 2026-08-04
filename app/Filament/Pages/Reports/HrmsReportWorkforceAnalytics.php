<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsReportCatalog;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class HrmsReportWorkforceAnalytics extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    protected static ?string $title = 'Employee Analytics';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.workforce-analytics';

    public ?int $detailEmployeeId = null;

    public bool $showExportColumns = false;

    public bool $filtersApplied = false;

    public string $openExportSection = '';

    /** @var list<string> */
    public array $selectedExportColumns = [];

    /** Location picks (when regional / sub). */
    /** @var list<string> */
    public array $orgRegionalOfficeFilters = [];

    /** @var list<string> */
    public array $orgSubOfficeFilters = [];

    /** Dynamic drill-down checkboxes. */
    /** @var list<string> */
    public array $orgWingFilters = [];

    public string $postNameFilter = '';

    public string $bpsBandFilter = '';

    public string $appointmentModeFilter = '';

    public string $centreFilter = '';

    public string $genderFilter = '';

    public string $qualificationFilter = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    protected function employeeListQuery(): Builder
    {
        $query = HrmsEmployee::query()
            ->with(['employeeType', 'designation', 'orgRegionalOffice', 'hrQualification']);

        HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query);

        if ($this->postNameFilter !== '') {
            $designationIds = HrmsEmployeeReportFilterCatalog::designationIdsMatchingPosts([$this->postNameFilter]);

            $query->where(function (Builder $q) use ($designationIds): void {
                if ($designationIds !== []) {
                    $q->whereIn('designationId', $designationIds);
                } else {
                    $q->whereRaw('0 = 1');
                }
            });
        }

        if ($this->bpsBandFilter !== '') {
            HrmsEmployeeReportFilterCatalog::applyBpsBandFilters($query, [$this->bpsBandFilter]);
        }

        if ($this->appointmentModeFilter !== '') {
            $typeCodes = HrmsEmployeeReportFilterCatalog::employeeTypeCodesForFilter([$this->appointmentModeFilter]);

            if ($typeCodes === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('employeeType', fn (Builder $q): Builder => $q->whereIn('code', $typeCodes));
            }
        }

        if ($this->centreFilter !== '') {
            if ($this->centreFilter === 'hq') {
                $query->whereNull('orgRegionalOfficeId');
            } else {
                $query->where('orgRegionalOfficeId', (int) $this->centreFilter);
            }
        }

        if ($this->genderFilter !== '') {
            $query->where('gender', strtolower(trim($this->genderFilter)));
        }

        if ($this->qualificationFilter !== '') {
            $query->where('qualificationId', (int) $this->qualificationFilter);
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('fullName', 'LIKE', $search)
                    ->orWhere('employeeCode', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->orderBy($table.'.fullName', $dir);
        } elseif ($this->sortColumn === 'employeeCode') {
            $query->orderBy($table.'.employeeCode', $dir);
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy($table.'.status', $dir);
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_desig_sort', 'emp_desig_sort.id', '=', $table.'.designationId')
                ->orderBy('emp_desig_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'employmentType') {
            $query->leftJoin('hrms_employee_types as emp_type_sort', 'emp_type_sort.id', '=', $table.'.employeeTypeId')
                ->orderBy('emp_type_sort.name', $dir)
                ->select($table.'.*');
        } else {
            $query->orderBy($table.'.fullName');
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getEmployeeListRecords(): LengthAwarePaginator
    {
        return $this->employeeListQuery()
            ->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function resetFilters(): void
    {
        $this->resetAttendanceListFilters();
        $this->postNameFilter = '';
        $this->bpsBandFilter = '';
        $this->appointmentModeFilter = '';
        $this->centreFilter = '';
        $this->genderFilter = '';
        $this->qualificationFilter = '';
        $this->detailEmployeeId = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function updatedTableSearch(): void
    {
        $this->detailEmployeeId = null;
        $this->page = 1;
    }

    public function updatedPostNameFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedBpsBandFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedAppointmentModeFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedCentreFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedGenderFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedQualificationFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    protected function onEmployeeAnalyticsFilterChanged(): void
    {
        $this->detailEmployeeId = null;
        $this->page = 1;
    }

    public function openEmployeeDetail(int $employeeId): void
    {
        $this->detailEmployeeId = $employeeId;
    }

    public function closeEmployeeDetail(): void
    {
        $this->detailEmployeeId = null;
    }

    public function getDetailEmployee(): ?HrmsEmployee
    {
        if ($this->detailEmployeeId === null) {
            return null;
        }

        return HrmsEmployee::query()
            ->with([
                'employeeType',
                'designation',
                'hrQualification',
                'orgHead',
                'orgRegionalOffice',
                'orgSubOffice',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
            ])
            ->tap(fn (Builder $query): Builder => HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query))
            ->find($this->detailEmployeeId);
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->employeeListQuery()->get()->map(fn (HrmsEmployee $employee): array => [
            $employee->employeeCode,
            $employee->full_name,
            HrmsEmployeeReportFilterCatalog::centreLabel($employee),
            $employee->designation?->name ?? '',
            HrmsEmployeeReportFilterCatalog::bpsLabel($employee),
            HrmsEmployeeReportFilterCatalog::appointmentModeLabel($employee),
            $employee->employeeType?->name ?? '',
            ucfirst((string) $employee->status),
            $employee->email ?? '',
        ])->all();

        return $this->downloadCsv(
            'employee-analytics-'.now()->format('Y-m-d').'.csv',
            [
                __('Employee Code'),
                __('Employee'),
                __('Centre'),
                __('Designation'),
                __('BPS'),
                __('Mode of appointment'),
                __('Employment type'),
                __('Status'),
                __('Email'),
            ],
            $rows,
        );
    }

    protected function hasEmployeeAnalyticsFiltersActive(): bool
    {
        return filled($this->tableSearch)
            || filled($this->sortColumn)
            || $this->postNameFilter !== ''
            || $this->bpsBandFilter !== ''
            || $this->appointmentModeFilter !== ''
            || $this->centreFilter !== ''
            || $this->genderFilter !== ''
            || $this->qualificationFilter !== '';
    }

    /**
     * @param  list<array{id: string, name: string}>  $options
     * @return list<array{id: string, name: string}>
     */
    protected function withAllOption(array $options, string $allLabel): array
    {
        return array_merge(
            [['id' => '', 'name' => $allLabel]],
            $options,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $genderOptions = HrmsEmployeeReportFilterCatalog::genderOptions();
        // genderOptions already includes an "All genders" empty option
        if ($genderOptions === [] || (($genderOptions[0]['id'] ?? null) !== '')) {
            $genderOptions = $this->withAllOption($genderOptions, __('All genders'));
        }

        return [
            'postNameOptions' => $this->withAllOption(
                HrmsEmployeeReportFilterCatalog::postNameOptions(),
                __('All posts'),
            ),
            'bpsBandOptions' => $this->withAllOption(
                HrmsEmployeeReportFilterCatalog::bpsBandOptions(),
                __('All BPS bands'),
            ),
            'appointmentModeOptions' => $this->withAllOption(
                HrmsEmployeeReportFilterCatalog::appointmentModeOptions(),
                __('All Employee types'),
            ),
            'centreOptions' => $this->withAllOption(
                HrmsEmployeeReportFilterCatalog::centreOptions(),
                __('All centres'),
            ),
            'genderOptions' => $genderOptions,
            'qualificationOptions' => $this->withAllOption(
                HrmsEmployeeReportFilterCatalog::qualificationOptions(),
                __('All qualifications'),
            ),
            'showFiltersReset' => $this->hasEmployeeAnalyticsFiltersActive(),
        ];
    }
}
