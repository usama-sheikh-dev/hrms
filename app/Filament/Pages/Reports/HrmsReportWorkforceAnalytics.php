<?php



declare(strict_types=1);



namespace App\Filament\Pages\Reports;



use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;

use App\Models\HrmsEmployee;

use App\Support\Hrms;

use App\Support\HrmsEmployeeReportFilterCatalog;

use App\Support\HrmsReportCatalog;

use Filament\Pages\Page;

use Filament\Panel;

use Illuminate\Database\Eloquent\Builder;

use Illuminate\Pagination\LengthAwarePaginator;



class HrmsReportWorkforceAnalytics extends Page

{

    use InteractsWithHrmsAttendanceListFilters;

    use InteractsWithHrmsFilamentTheme;

    use InteractsWithHrmsReportPage;



    protected static ?string $title = 'Employee Analytics';



    protected static bool $shouldRegisterNavigation = false;



    protected string $view = 'filament.pages.hrms-reports.workforce-analytics';



    public string $searchInput = '';

    public ?int $detailEmployeeId = null;

    /** @var list<string> */
    public array $postNameFilters = [];



    /** @var list<string> */

    public array $bpsBandFilters = [];



    /** @var list<string> */

    public array $appointmentModeFilters = [];



    /** @var list<string> */

    public array $centreFilters = [];



    public string $genderFilter = '';



    /** @var list<string> */

    public array $qualificationFilters = [];



    /** @var list<string> */

    public array $appliedPostNameFilters = [];



    /** @var list<string> */

    public array $appliedBpsBandFilters = [];



    /** @var list<string> */

    public array $appliedAppointmentModeFilters = [];



    /** @var list<string> */

    public array $appliedCentreFilters = [];



    public string $appliedGenderFilter = '';



    /** @var list<string> */

    public array $appliedQualificationFilters = [];



    public static function getSlug(?Panel $panel = null): string

    {

        return HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS;

    }



    public static function canAccess(): bool

    {

        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');

    }



    public function applyFilters(): void

    {
        $this->tableSearch = trim($this->searchInput);

        $this->appliedPostNameFilters = $this->postNameFilters;

        $this->appliedBpsBandFilters = $this->bpsBandFilters;

        $this->appliedAppointmentModeFilters = $this->appointmentModeFilters;

        $this->appliedCentreFilters = $this->centreFilters;

        $this->appliedGenderFilter = $this->genderFilter;

        $this->appliedQualificationFilters = $this->qualificationFilters;

        $this->detailEmployeeId = null;
        $this->page = 1;

    }



    /**

     * @return Builder<HrmsEmployee>

     */

    protected function employeeListQuery(): Builder

    {

        $query = HrmsEmployee::query()

            ->with(['employeeType', 'designation', 'manager', 'orgRegionalOffice', 'hrQualification']);



        if ($this->appliedPostNameFilters !== []) {

            $designationIds = HrmsEmployeeReportFilterCatalog::designationIdsMatchingPosts($this->appliedPostNameFilters);

            $query->where(function (Builder $q) use ($designationIds): void {

                if ($designationIds !== []) {

                    $q->whereIn('designationId', $designationIds);

                } else {

                    $q->whereRaw('0 = 1');

                }

            });

        }



        if ($this->appliedBpsBandFilters !== []) {

            $roleCodes = HrmsEmployeeReportFilterCatalog::roleLevelCodesMatchingBands($this->appliedBpsBandFilters);

            $designationIds = HrmsEmployeeReportFilterCatalog::designationIdsMatchingBands($this->appliedBpsBandFilters);



            $query->where(function (Builder $q) use ($roleCodes, $designationIds): void {

                $applied = false;



                if ($roleCodes !== []) {

                    $q->whereIn('roleLevelCode', $roleCodes);

                    $applied = true;

                }



                if ($designationIds !== []) {

                    if ($applied) {

                        $q->orWhereIn('designationId', $designationIds);

                    } else {

                        $q->whereIn('designationId', $designationIds);

                        $applied = true;

                    }

                }



                if (! $applied) {

                    $q->whereRaw('0 = 1');

                }

            });

        }



        if ($this->appliedAppointmentModeFilters !== []) {

            $typeCodes = HrmsEmployeeReportFilterCatalog::appointmentTypeCodesForModes($this->appliedAppointmentModeFilters);

            $categories = HrmsEmployeeReportFilterCatalog::appointmentCategoriesForModes($this->appliedAppointmentModeFilters);



            if ($typeCodes === [] && $categories === []) {

                $query->whereRaw('0 = 1');

            } else {

                $query->whereHas('employeeType', function (Builder $q) use ($typeCodes, $categories): void {

                    $q->where(function (Builder $inner) use ($typeCodes, $categories): void {

                        if ($typeCodes !== []) {

                            $inner->orWhereIn('code', $typeCodes);

                        }



                        if ($categories !== []) {

                            $inner->orWhereIn('category', $categories);

                        }

                    });

                });

            }

        }



        if ($this->appliedCentreFilters !== []) {

            $query->where(function (Builder $q): void {

                foreach ($this->appliedCentreFilters as $centre) {

                    if ($centre === 'hq') {

                        $q->orWhereNull('orgRegionalOfficeId');

                    } else {

                        $q->orWhere('orgRegionalOfficeId', (int) $centre);

                    }

                }

            });

        }



        if ($this->appliedGenderFilter !== '') {

            $query->where('gender', strtolower(trim($this->appliedGenderFilter)));

        }



        if ($this->appliedQualificationFilters !== []) {

            $qualificationIds = array_map('intval', $this->appliedQualificationFilters);

            $query->whereIn('qualificationId', $qualificationIds);

        }



        if ($this->tableSearch !== '') {

            $search = '%'.$this->tableSearch.'%';

            $query->where(function (Builder $q) use ($search): void {

                $q->where('firstName', 'LIKE', $search)

                    ->orWhere('lastName', 'LIKE', $search)

                    ->orWhere('employeeCode', 'LIKE', $search)

                    ->orWhere('email', 'LIKE', $search);

            });

        }



        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        $table = (new HrmsEmployee)->getTable();



        if ($this->sortColumn === 'employee') {

            $query->orderBy($table.'.lastName', $dir)->orderBy($table.'.firstName', $dir);

        } elseif ($this->sortColumn === 'employeeCode') {

            $query->orderBy($table.'.employeeCode', $dir);

        } elseif ($this->sortColumn === 'status') {

            $query->orderBy($table.'.status', $dir);

        } elseif ($this->sortColumn === 'designation') {

            $query->leftJoin('hrms_designations as emp_desig_sort', 'emp_desig_sort.id', '=', $table.'.designationId')

                ->orderBy('emp_desig_sort.name', $dir)

                ->select($table.'.*');

        } elseif ($this->sortColumn === 'manager') {

            $query->leftJoin('hrms_employees as emp_mgr_sort', 'emp_mgr_sort.id', '=', $table.'.managerId')

                ->orderBy('emp_mgr_sort.lastName', $dir)

                ->orderBy('emp_mgr_sort.firstName', $dir)

                ->select($table.'.*');

        } elseif ($this->sortColumn === 'employmentType') {

            $query->leftJoin('hrms_employee_types as emp_type_sort', 'emp_type_sort.id', '=', $table.'.employeeTypeId')

                ->orderBy('emp_type_sort.name', $dir)

                ->select($table.'.*');

        } else {

            $query->orderBy($table.'.lastName')->orderBy($table.'.firstName');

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

        $this->searchInput = '';

        $this->postNameFilters = [];

        $this->bpsBandFilters = [];

        $this->appointmentModeFilters = [];

        $this->centreFilters = [];

        $this->genderFilter = '';

        $this->qualificationFilters = [];

        $this->appliedPostNameFilters = [];

        $this->appliedBpsBandFilters = [];

        $this->appliedAppointmentModeFilters = [];

        $this->appliedCentreFilters = [];

        $this->appliedGenderFilter = '';

        $this->appliedQualificationFilters = [];

        $this->detailEmployeeId = null;
        $this->page = 1;

    }



    public function updatedTableSearch(): void

    {

        // Search runs only when the user clicks Search.

    }

    public function updatedSearchInput(): void
    {
        $this->tableSearch = trim($this->searchInput);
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
            ->with(['employeeType', 'designation', 'manager', 'orgRegionalOffice'])
            ->find($this->detailEmployeeId);
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse

    {

        $rows = $this->employeeListQuery()->get()->map(fn (HrmsEmployee $employee): array => [

            $employee->employeeCode,

            trim($employee->firstName.' '.$employee->lastName),

            HrmsEmployeeReportFilterCatalog::centreLabel($employee),

            $employee->designation?->name ?? '',

            HrmsEmployeeReportFilterCatalog::bpsLabel($employee),

            HrmsEmployeeReportFilterCatalog::appointmentModeLabel($employee),

            $employee->employeeType?->name ?? '',

            $employee->manager

                ? trim($employee->manager->firstName.' '.$employee->manager->lastName)

                : '',

            $employee->manager?->employeeCode ?? '',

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

                __('Reporting manager'),

                __('Manager code'),

                __('Status'),

                __('Email'),

            ],

            $rows,

        );

    }



    protected function advancedFiltersActiveCount(): int

    {

        return count($this->postNameFilters)

            + count($this->bpsBandFilters)

            + count($this->appointmentModeFilters)

            + count($this->centreFilters)

            + ($this->genderFilter !== '' ? 1 : 0)

            + count($this->qualificationFilters);

    }



    /**

     * @return array<string, mixed>

     */

    protected function getViewData(): array

    {

        return [

            'postNameOptions' => HrmsEmployeeReportFilterCatalog::postNameOptions(),

            'bpsBandOptions' => HrmsEmployeeReportFilterCatalog::bpsBandOptions(),

            'appointmentModeOptions' => HrmsEmployeeReportFilterCatalog::appointmentModeOptions(),

            'centreOptions' => HrmsEmployeeReportFilterCatalog::centreOptions(),

            'genderOptions' => HrmsEmployeeReportFilterCatalog::genderOptions(),

            'qualificationOptions' => HrmsEmployeeReportFilterCatalog::qualificationOptions(),

            'advancedFiltersActiveCount' => $this->advancedFiltersActiveCount(),

        ];

    }

}

