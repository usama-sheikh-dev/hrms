<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\InteractsWithHrmsEmployeeRecordsModuleFilters;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeCharge;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsCodedListSorting;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeeRecordsTable;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsReportPrintBrowser;
use App\Support\HrmsRouting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lists module records (one table row per record) for one Employee Records card.
 */
class HrmsEmployeeRecordsModule extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsEmployeeRecordsModuleFilters;
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_EMPLOYEE_RECORDS_MODULE;

    protected static ?string $slug = HrmsRouting::PAGE_EMPLOYEE_RECORDS_MODULE;

    protected string $view = 'filament.pages.hrms-employee-records.module-list';

    #[Locked]
    public string $module = '';

    public string $searchInput = '';

    public string $employmentTypeFilter = '';

    public string $officeTypeFilter = '';

    public string $orgRegionalOfficeFilter = '';

    public string $orgSubOfficeFilter = '';

    public string $designationFilter = '';

    public string $payScaleFilter = '';

    public string $orgHeadFilter = '';

    public string $wingFilter = '';

    public string $directorFilter = '';

    public string $deputyDirectorFilter = '';

    public string $assistantDirectorFilter = '';

    public string $statusFilter = 'all';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public int $tableRecordsPerPage = 10;

    public bool $isExporting = false;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_EMPLOYEE_RECORDS_MODULE;
    }

    public static function canAccess(): bool
    {
        return HrmsEmployeeResource::canViewAny();
    }

    public function mount(string $module): void
    {
        $module = trim($module);
        abort_unless(HrmsEmployeeModuleCatalog::isOrgWideActionKey($module), 404);
        abort_unless(HrmsEmployeeModuleCatalog::isOrgWideAvailable($module), 403);

        $this->module = $module;
    }

    public function getTitle(): string|Htmlable
    {
        return HrmsEmployeeModuleCatalog::title($this->module);
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<int, string>
     */
    public function getPageClasses(): array
    {
        return ['fi-resource-list-records-page'];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        return $this->filteredModuleRecordsQuery()->paginate(
            max(1, (int) $this->tableRecordsPerPage),
            ['*'],
            'page',
            max(1, $this->page),
        );
    }

    /**
     * Record-centric list query: one row per module record (not per employee).
     *
     * @return Builder<Model>
     */
    protected function filteredModuleRecordsQuery(): Builder
    {
        $modelClass = HrmsEmployeeRecordsTable::recordModelClass($this->module);
        abort_unless(filled($modelClass), 404);

        /** @var Builder<Model> $query */
        $query = $modelClass::query()
            ->with(HrmsEmployeeRecordsTable::recordEagerLoads($this->module));

        $query->whereHas('employee', function (Builder $employeeQuery): void {
            // House / Medical: Admin + AD-II see workforce-wide rows (module ownership).
            if (in_array($this->module, ['house_requisition', 'medical_reimbursement'], true)) {
                HrmsAdPortalAccess::constrainEmployeesQueryForHouseOrMedical($employeeQuery, $this->module);
            } else {
                HrmsAdPortalAccess::constrainEmployeesQuery($employeeQuery);
            }

            if ($this->showSharedProfileFilters()) {
                $this->applyEmploymentTypeFilterToQuery($employeeQuery);
                $this->applyDesignationFilterToQuery($employeeQuery);
                $this->applyStatusFilterToQuery($employeeQuery);
            }

            // Non-posting pay scale filters the employee designation.
            if ($this->showSharedProfileFilters() && $this->module !== 'posting') {
                $this->applyPayScaleFilterToQuery($employeeQuery);
            }

            if ($this->showOfficeLocationFilters()) {
                $this->applyOfficeFiltersToQuery($employeeQuery);
            }

            if ($this->showOrgHierarchyFilters()) {
                $this->applyOrgHierarchyFiltersToQuery($employeeQuery);
            }
        });

        // Posting pay scale filters the posting designation (on the record itself).
        if ($this->module === 'posting') {
            $this->applyPostingPayScaleFilterToRecordQuery($query);
        }

        $this->applyModuleFiltersToRecordQuery($query);
        $this->applySearchToRecordQuery($query);
        $this->applySortToRecordQuery($query);

        return $query;
    }

    /**
     * @return Builder<HrmsEmployee>
     *
     * @deprecated Kept for any legacy callers; lists use {@see filteredModuleRecordsQuery()}.
     */
    protected function filteredEmployeesQuery(): Builder
    {
        $relation = HrmsEmployeeModuleCatalog::orgWideRelation($this->module);
        abort_unless(filled($relation), 404);

        $query = HrmsEmployee::query()
            ->with(HrmsEmployeeRecordsTable::withRelations($this->module))
            ->whereHas($relation);

        $this->applyModuleCounts($query);

        if (in_array($this->module, ['house_requisition', 'medical_reimbursement'], true)) {
            HrmsAdPortalAccess::constrainEmployeesQueryForHouseOrMedical($query, $this->module);
        } else {
            HrmsAdPortalAccess::constrainEmployeesQuery($query);
        }

        if ($this->showSharedProfileFilters()) {
            $this->applyEmploymentTypeFilterToQuery($query);
            $this->applyDesignationFilterToQuery($query);
            $this->applyStatusFilterToQuery($query);
        }
        if ($this->showSharedProfileFilters() || $this->module === 'posting') {
            $this->applyPayScaleFilterToQuery($query);
        }
        if ($this->showOfficeLocationFilters()) {
            $this->applyOfficeFiltersToQuery($query);
        }
        if ($this->showOrgHierarchyFilters()) {
            $this->applyOrgHierarchyFiltersToQuery($query);
        }
        $this->applyModuleFiltersToQuery($query);
        $this->applySearchToQuery($query);
        $this->applySortToQuery($query);

        return $query;
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyModuleCounts(Builder $query): void
    {
        match ($this->module) {
            // Posting / Deputation / Disciplinary lists no longer show a count column — skip withCount.
            'disciplinary' => null,
            // Medical: Claims / Total Amount columns removed — skip aggregates.
            'medical_reimbursement' => null,
            // House: Records column removed — skip withCount.
            'house_requisition' => null,
            'charges' => $query
                ->withCount('charges')
                ->withCount([
                    'charges as charges_active_count' => function (Builder $q): void {
                        $today = Carbon::today()->toDateString();
                        $q->where('status', HrmsEmployeeCharge::STATUS_ACTIVE)
                            ->where(function (Builder $inner) use ($today): void {
                                $inner->whereNull('endDate')->orWhereDate('endDate', '>=', $today);
                            });
                    },
                ]),
            default => null,
        };
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function sharedColumns(): array
    {
        return HrmsEmployeeRecordsTable::sharedColumns($this->module);
    }

    /**
     * Posting / Deputation use slim identity columns — hide matching shared profile filters.
     */
    public function showSharedProfileFilters(): bool
    {
        return ! in_array($this->module, ['posting', 'deputation'], true);
    }

    /**
     * Office type / regional / sub-office filters (employee posting location).
     * Hidden on modules that do not filter by NAVTTC office.
     */
    public function showOfficeLocationFilters(): bool
    {
        return ! in_array($this->module, [
            'deputation', 'disciplinary', 'medical_reimbursement', 'house_requisition', 'death_case',
        ], true);
    }

    /**
     * Employee status filter sits with module filters (not the profile row).
     */
    public function showStatusInModuleFilterRow(): bool
    {
        return in_array($this->module, ['disciplinary', 'medical_reimbursement', 'death_case'], true);
    }

    /**
     * Head → Wing → Director → DD → AD organogram filters are not shown on Employee Records.
     */
    public function showOrgHierarchyFilters(): bool
    {
        return false;
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function moduleColumns(): array
    {
        return HrmsEmployeeRecordsTable::moduleColumns($this->module);
    }

    /**
     * @return array{
     *     shared: array<string, string>,
     *     module: array<string, string>,
     *     employee: HrmsEmployee|null,
     *     recordId: int|string|null
     * }
     */
    public function rowDataForRecord(Model $record): array
    {
        $employee = $record->employee instanceof HrmsEmployee ? $record->employee : null;

        return [
            'shared' => $employee
                ? HrmsEmployeeRecordsTable::sharedValues($employee)
                : [
                    'name' => '—',
                    'empNumber' => '—',
                    'bioEmpId' => '—',
                    'email' => '—',
                    'designation' => '—',
                    'payScale' => '—',
                    'employeeType' => '—',
                    'employeeTypeCode' => '',
                    'wing' => '—',
                    'office' => '—',
                    'status' => '—',
                    'statusActive' => '0',
                ],
            'module' => HrmsEmployeeRecordsTable::valuesForRecord($this->module, $record),
            'employee' => $employee,
            'recordId' => $record->getKey(),
        ];
    }

    /**
     * @return array{shared: array<string, string>, module: array<string, string>}
     *
     * @deprecated Use {@see rowDataForRecord()} for list rows.
     */
    public function rowDataFor(HrmsEmployee $employee): array
    {
        return [
            'shared' => HrmsEmployeeRecordsTable::sharedValues($employee),
            'module' => HrmsEmployeeRecordsTable::moduleValues($this->module, $employee),
        ];
    }

    /**
     * Unpaginated module records for PDF / Excel.
     *
     * @return \Illuminate\Support\Collection<int, Model>
     */
    protected function exportModuleRecords(): \Illuminate\Support\Collection
    {
        return $this->filteredModuleRecordsQuery()->limit(5000)->get();
    }

    protected function applyEmploymentTypeFilterToQuery(Builder $query): void
    {
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(trim($this->employmentTypeFilter))
            ?? trim($this->employmentTypeFilter);
        if ($code === '') {
            return;
        }

        $typeId = HrmsEmployeeType::query()->where('code', $code)->value('id');
        if ($typeId === null) {
            return;
        }

        $query->where('hrms_employees.employeeTypeId', (int) $typeId);
    }

    protected function applyOfficeFiltersToQuery(Builder $query): void
    {
        HrmsEmployeeReportFilterCatalog::applyOfficeTypeFilter($query, $this->officeTypeFilter);

        if ($this->orgRegionalOfficeFilter !== '') {
            $query->where('hrms_employees.orgRegionalOfficeId', (int) $this->orgRegionalOfficeFilter);
        }

        if ($this->orgSubOfficeFilter !== '') {
            $query->where('hrms_employees.orgSubOfficeId', (int) $this->orgSubOfficeFilter);
        }
    }

    protected function applyDesignationFilterToQuery(Builder $query): void
    {
        if ($this->designationFilter === '') {
            return;
        }

        $selected = HrmsDesignation::query()->find((int) $this->designationFilter);
        if ($selected) {
            $matchingIds = HrmsDesignation::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $selected->name))])
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $query->whereIn(
                'hrms_employees.designationId',
                $matchingIds !== [] ? $matchingIds : [(int) $selected->id],
            );

            return;
        }

        $query->where('hrms_employees.designationId', (int) $this->designationFilter);
    }

    protected function applyPayScaleFilterToQuery(Builder $query): void
    {
        $bps = trim($this->payScaleFilter);
        if ($bps === '') {
            return;
        }

        $matchPayScale = static function (Builder $pq) use ($bps): void {
            $pq->where('name', $bps)
                ->orWhere('name', 'LIKE', $bps.'%');
        };

        if ($this->module === 'posting') {
            $query->whereHas('postings', function (Builder $q) use ($matchPayScale): void {
                $q->whereHas('designation', function (Builder $dq) use ($matchPayScale): void {
                    $dq->whereHas('payScale', $matchPayScale);
                });
            });

            return;
        }

        $query->whereHas('designation', function (Builder $q) use ($matchPayScale): void {
            $q->whereHas('payScale', $matchPayScale);
        });
    }

    protected function applyOrgHierarchyFiltersToQuery(Builder $query): void
    {
        if ($this->orgHeadFilter !== '') {
            $query->where('hrms_employees.orgHeadId', (int) $this->orgHeadFilter);
        }

        if ($this->wingFilter !== '') {
            $query->where('hrms_employees.orgWingId', (int) $this->wingFilter);
        }

        if ($this->directorFilter !== '') {
            $query->where('hrms_employees.directorId', (int) $this->directorFilter);
        }

        if ($this->deputyDirectorFilter !== '') {
            $query->where('hrms_employees.deputyDirectorId', (int) $this->deputyDirectorFilter);
        }

        if ($this->assistantDirectorFilter !== '') {
            $query->where('hrms_employees.assistantDirectorId', (int) $this->assistantDirectorFilter);
        }
    }

    /**
     * Clear organogram filters below the level that just changed.
     */
    protected function clearOrgHierarchyBelow(string $parentLevel): void
    {
        if ($parentLevel === 'head') {
            $this->wingFilter = '';
            $this->directorFilter = '';
            $this->deputyDirectorFilter = '';
            $this->assistantDirectorFilter = '';

            return;
        }

        if ($parentLevel === 'wing') {
            $this->directorFilter = '';
            $this->deputyDirectorFilter = '';
            $this->assistantDirectorFilter = '';

            return;
        }

        if ($parentLevel === 'director') {
            $this->deputyDirectorFilter = '';
            $this->assistantDirectorFilter = '';

            return;
        }

        if ($parentLevel === 'dd') {
            $this->assistantDirectorFilter = '';
        }
    }

    protected function applyStatusFilterToQuery(Builder $query): void
    {
        if ($this->statusFilter === 'active') {
            $query->where('hrms_employees.isActive', true)
                ->where('hrms_employees.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where(function (Builder $statusQuery): void {
                $statusQuery->where('hrms_employees.isActive', false)
                    ->orWhere('hrms_employees.status', '!=', 'active');
            });
        }
    }

    protected function applySearchToQuery(Builder $query): void
    {
        $term = trim($this->searchInput);
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';
        $compact = preg_replace('/\s+/', '', $term) ?? $term;
        $compactLike = '%'.$compact.'%';

        $query->where(function (Builder $q) use ($like, $compactLike, $compact): void {
            $q->where('hrms_employees.fullName', 'LIKE', $like)
                ->orWhere('hrms_employees.email', 'LIKE', $like)
                ->orWhere('hrms_employees.employeeCode', 'LIKE', $like)
                ->orWhere('hrms_employees.empNumber', 'LIKE', $like)
                ->orWhere('hrms_employees.bioEmpId', 'LIKE', $like)
                ->orWhere('hrms_employees.phone', 'LIKE', $like)
                ->orWhere('hrms_employees.cnic', 'LIKE', $like)
                ->orWhere('hrms_employees.fatherName', 'LIKE', $like);

            if ($compact !== '') {
                $q->orWhereRaw(
                    "REPLACE(REPLACE(COALESCE(hrms_employees.empNumber, ''), ' ', ''), '.', '') LIKE ?",
                    [str_replace('.', '', $compactLike)],
                )->orWhereRaw(
                    "REPLACE(COALESCE(hrms_employees.empNumber, ''), ' ', '') LIKE ?",
                    [$compactLike],
                )->orWhereRaw(
                    "REPLACE(COALESCE(hrms_employees.employeeCode, ''), ' ', '') LIKE ?",
                    [$compactLike],
                )->orWhereRaw(
                    "REPLACE(COALESCE(hrms_employees.cnic, ''), '-', '') LIKE ?",
                    [str_replace('-', '', $compactLike)],
                );
            }

            $q->orWhereHas('designation', function (Builder $designation) use ($like): void {
                $designation->where('name', 'LIKE', $like);
            })->orWhereHas('employeeType', function (Builder $type) use ($like): void {
                $type->where('name', 'LIKE', $like);
            });

            // Deputation list: one search box also matches borrowing dept / designation / pay scale.
            if ($this->module === 'deputation') {
                $q->orWhereHas('deputationOuts', function (Builder $dep) use ($like): void {
                    $dep->where(function (Builder $inner) use ($like): void {
                        $inner->where('borrowingDepartment', 'LIKE', $like)
                            ->orWhere('designation', 'LIKE', $like)
                            ->orWhere('payScale', 'LIKE', $like);
                    });
                });
            }

            // Disciplinary list: one search box also matches authority / action type / remarks.
            if ($this->module === 'disciplinary') {
                $q->orWhereHas('disciplinaryActions', function (Builder $disc) use ($like): void {
                    $disc->where(function (Builder $inner) use ($like): void {
                        $inner->where('authority', 'LIKE', $like)
                            ->orWhere('actionType', 'LIKE', $like)
                            ->orWhere('remarks', 'LIKE', $like);
                    });
                });
            }

            // Medical reimbursement: one search box matches nature of treatment and amounts.
            if ($this->module === 'medical_reimbursement') {
                $q->orWhereHas('medicalReimbursements', function (Builder $med) use ($like, $term): void {
                    $med->where(function (Builder $inner) use ($like, $term): void {
                        $inner->where('natureOfTreatment', 'LIKE', $like);

                        // Single amount: "1500" / "1,500.00"
                        $amount = str_replace([',', ' '], '', $term);
                        if (is_numeric($amount)) {
                            $inner->orWhere('reimbursementAmount', (float) $amount)
                                ->orWhereRaw('CAST(reimbursementAmount AS CHAR) LIKE ?', [$like]);
                        }

                        // Range: "1000-5000" or "1000..5000"
                        if (preg_match('/^\s*([\d.,]+)\s*(?:-|\\.\\.)\s*([\d.,]+)\s*$/', $term, $m)) {
                            $min = (float) str_replace([',', ' '], '', $m[1]);
                            $max = (float) str_replace([',', ' '], '', $m[2]);
                            if ($min > $max) {
                                [$min, $max] = [$max, $min];
                            }
                            $inner->orWhereBetween('reimbursementAmount', [$min, $max]);
                        }
                    });
                });
            }
        });
    }

    public function mainSearchPlaceholder(): string
    {
        return match ($this->module) {
            'deputation' => __('Search name, dept, designation…'),
            'disciplinary' => __('Search name, authority…'),
            'medical_reimbursement' => __('Search name, treatment, amount…'),
            'house_requisition' => __('Search name, owner, address…'),
            'death_case' => __('Search name, place, certificate…'),
            default => __('Search name, file no, email…'),
        };
    }

    public function mainSearchTitle(): string
    {
        return match ($this->module) {
            'deputation' => __('Search by name, file number, email, borrowing department, deputation designation, or pay scale'),
            'disciplinary' => __('Search by name, file number, email, authority, action type, or remarks'),
            'medical_reimbursement' => __('Search by name, file number, email, nature of treatment, or amount (e.g. 1500 or 1000-5000)'),
            'house_requisition' => __('Search by name, file number, email, owner, or address'),
            'death_case' => __('Search by name, file number, email, place of death, certificate no., or case reference'),
            default => __('Search by name, file number, employee code, email, phone, CNIC, designation, or employment type'),
        };
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applyPostingPayScaleFilterToRecordQuery(Builder $query): void
    {
        $bps = trim($this->payScaleFilter);
        if ($bps === '') {
            return;
        }

        $query->whereHas('designation', function (Builder $dq) use ($bps): void {
            $dq->whereHas('payScale', function (Builder $pq) use ($bps): void {
                $pq->where('name', $bps)->orWhere('name', 'LIKE', $bps.'%');
            });
        });
    }

    /**
     * Search on record-centric lists: employee identity fields OR module record fields.
     *
     * @param  Builder<Model>  $query
     */
    protected function applySearchToRecordQuery(Builder $query): void
    {
        $term = trim($this->searchInput);
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';
        $compact = preg_replace('/\s+/', '', $term) ?? $term;
        $compactLike = '%'.$compact.'%';

        $query->where(function (Builder $outer) use ($like, $compactLike, $compact, $term): void {
            $outer->whereHas('employee', function (Builder $q) use ($like, $compactLike, $compact): void {
                $q->where(function (Builder $emp) use ($like, $compactLike, $compact): void {
                    $emp->where('fullName', 'LIKE', $like)
                        ->orWhere('email', 'LIKE', $like)
                        ->orWhere('employeeCode', 'LIKE', $like)
                        ->orWhere('empNumber', 'LIKE', $like)
                        ->orWhere('bioEmpId', 'LIKE', $like)
                        ->orWhere('phone', 'LIKE', $like)
                        ->orWhere('cnic', 'LIKE', $like)
                        ->orWhere('fatherName', 'LIKE', $like);

                    if ($compact !== '') {
                        $emp->orWhereRaw(
                            "REPLACE(REPLACE(COALESCE(empNumber, ''), ' ', ''), '.', '') LIKE ?",
                            [str_replace('.', '', $compactLike)],
                        )->orWhereRaw(
                            "REPLACE(COALESCE(empNumber, ''), ' ', '') LIKE ?",
                            [$compactLike],
                        )->orWhereRaw(
                            "REPLACE(COALESCE(employeeCode, ''), ' ', '') LIKE ?",
                            [$compactLike],
                        )->orWhereRaw(
                            "REPLACE(COALESCE(cnic, ''), '-', '') LIKE ?",
                            [str_replace('-', '', $compactLike)],
                        );
                    }

                    $emp->orWhereHas('designation', function (Builder $designation) use ($like): void {
                        $designation->where('name', 'LIKE', $like);
                    })->orWhereHas('employeeType', function (Builder $type) use ($like): void {
                        $type->where('name', 'LIKE', $like);
                    });
                });
            });

            if ($this->module === 'deputation') {
                $outer->orWhere(function (Builder $dep) use ($like): void {
                    $dep->where('borrowingDepartment', 'LIKE', $like)
                        ->orWhere('designation', 'LIKE', $like)
                        ->orWhere('payScale', 'LIKE', $like);
                });
            }

            if ($this->module === 'disciplinary') {
                $outer->orWhere(function (Builder $disc) use ($like): void {
                    $disc->where('authority', 'LIKE', $like)
                        ->orWhere('actionType', 'LIKE', $like)
                        ->orWhere('remarks', 'LIKE', $like);
                });
            }

            if ($this->module === 'medical_reimbursement') {
                $outer->orWhere(function (Builder $med) use ($like, $term): void {
                    $med->where('natureOfTreatment', 'LIKE', $like);

                    $amount = str_replace([',', ' '], '', $term);
                    if (is_numeric($amount)) {
                        $med->orWhere('reimbursementAmount', (float) $amount)
                            ->orWhereRaw('CAST(reimbursementAmount AS CHAR) LIKE ?', [$like]);
                    }

                    if (preg_match('/^\s*([\d.,]+)\s*(?:-|\\.\\.)\s*([\d.,]+)\s*$/', $term, $m)) {
                        $min = (float) str_replace([',', ' '], '', $m[1]);
                        $max = (float) str_replace([',', ' '], '', $m[2]);
                        if ($min > $max) {
                            [$min, $max] = [$max, $min];
                        }
                        $med->orWhereBetween('reimbursementAmount', [$min, $max]);
                    }
                });
            }

            if ($this->module === 'house_requisition') {
                $outer->orWhere(function (Builder $house) use ($like): void {
                    $house->where('nameOfOwner', 'LIKE', $like)
                        ->orWhere('allottedAccommodationAddress', 'LIKE', $like)
                        ->orWhere('hiredHouseAddress', 'LIKE', $like);
                });
            }

            if ($this->module === 'death_case') {
                $outer->orWhere(function (Builder $death) use ($like): void {
                    $death->where('placeOfDeath', 'LIKE', $like)
                        ->orWhere('deathCertificateNo', 'LIKE', $like)
                        ->orWhere('caseReference', 'LIKE', $like);
                });
            }
        });
    }

    /**
     * Sort via correlated subqueries (avoids joins that break pagination counts).
     *
     * @param  Builder<Model>  $query
     */
    protected function applySortToRecordQuery(Builder $query): void
    {
        $table = $query->getModel()->getTable();
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if (! filled($this->sortColumn)) {
            HrmsEmployeeRecordsTable::applyDefaultRecordOrdering($query, $this->module);

            return;
        }

        $empCol = static fn (string $column) => HrmsEmployee::query()
            ->select($column)
            ->whereColumn('hrms_employees.id', $table.'.employeeId')
            ->limit(1);

        if ($this->sortColumn === 'wing') {
            $query->orderBy(
                HrmsEmployee::query()
                    ->select('hrms_org_departements.name')
                    ->leftJoin('hrms_org_wings', 'hrms_org_wings.id', '=', 'hrms_employees.orgWingId')
                    ->leftJoin('hrms_org_departements', 'hrms_org_departements.id', '=', 'hrms_org_wings.departmentId')
                    ->whereColumn('hrms_employees.id', $table.'.employeeId')
                    ->limit(1),
                $dir,
            );
        } elseif ($this->sortColumn === 'designation') {
            $query->orderBy(
                HrmsEmployee::query()
                    ->select('hrms_designations.name')
                    ->leftJoin('hrms_designations', 'hrms_designations.id', '=', 'hrms_employees.designationId')
                    ->whereColumn('hrms_employees.id', $table.'.employeeId')
                    ->limit(1),
                $dir,
            );
        } elseif ($this->sortColumn === 'employeeType') {
            $query->orderBy(
                HrmsEmployee::query()
                    ->select('hrms_employee_types.name')
                    ->leftJoin('hrms_employee_types', 'hrms_employee_types.id', '=', 'hrms_employees.employeeTypeId')
                    ->whereColumn('hrms_employees.id', $table.'.employeeId')
                    ->limit(1),
                $dir,
            );
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy($empCol('isActive'), $dir === 'asc' ? 'desc' : 'asc')
                ->orderBy($empCol('status'), $dir);
        } elseif (in_array($this->sortColumn, ['employeeCode', 'empNumber', 'bioEmpId', 'email', 'fullName'], true)) {
            $query->orderBy($empCol($this->sortColumn), $dir);
        }

        // Stable tie-breaker so equal employee fields keep a consistent record order.
        HrmsEmployeeRecordsTable::applyDefaultRecordOrdering($query, $this->module);
    }

    protected function applySortToQuery(Builder $query): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'wing') {
            $query->leftJoin('hrms_org_wings as er_wing', 'er_wing.id', '=', 'hrms_employees.orgWingId')
                ->leftJoin('hrms_org_departements as er_wing_dept', 'er_wing_dept.id', '=', 'er_wing.departmentId')
                ->orderBy('er_wing_dept.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as er_desig', 'er_desig.id', '=', 'hrms_employees.designationId')
                ->orderBy('er_desig.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'employeeType') {
            $query->leftJoin('hrms_employee_types as er_etype', 'er_etype.id', '=', 'hrms_employees.employeeTypeId')
                ->orderBy('er_etype.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy('hrms_employees.isActive', $dir === 'asc' ? 'desc' : 'asc')
                ->orderBy('hrms_employees.status', $dir);
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['employeeCode', 'empNumber'], true)) {
            HrmsCodedListSorting::byPrefixedCode(
                $query,
                $this->sortColumn,
                $dir,
                'hrms_employees',
            );
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['email', 'fullName', 'bioEmpId'], true)) {
            $query->orderBy('hrms_employees.'.$this->sortColumn, $dir);
        } else {
            HrmsCodedListSorting::newestFirst($query, 'hrms_employees');
        }
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['employeeCode', 'empNumber', 'bioEmpId'], true) ? 'desc' : 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        if ($this->sortColumn === $column) {
            return $this->sortDirection;
        }

        return null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function updatedSearchInput(): void
    {
        $this->page = 1;
    }

    public function updatedEmploymentTypeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedOfficeTypeFilter(): void
    {
        if ($this->officeTypeFilter !== HrmsOfficeScope::REGIONAL_OFFICE
            && $this->officeTypeFilter !== HrmsOfficeScope::SUB_OFFICE
        ) {
            $this->orgRegionalOfficeFilter = '';
        }
        if ($this->officeTypeFilter !== HrmsOfficeScope::SUB_OFFICE) {
            $this->orgSubOfficeFilter = '';
        }
        $this->orgHeadFilter = '';
        $this->clearOrgHierarchyBelow('head');
        $this->page = 1;
    }

    public function updatedOrgRegionalOfficeFilter(): void
    {
        $this->orgSubOfficeFilter = '';
        $this->orgHeadFilter = '';
        $this->clearOrgHierarchyBelow('head');
        $this->page = 1;
    }

    public function updatedOrgSubOfficeFilter(): void
    {
        $this->orgHeadFilter = '';
        $this->clearOrgHierarchyBelow('head');
        $this->page = 1;
    }

    public function updatedDesignationFilter(): void
    {
        $this->page = 1;
    }

    public function updatedPayScaleFilter(): void
    {
        $this->page = 1;
    }

    public function updatedOrgHeadFilter(): void
    {
        $this->clearOrgHierarchyBelow('head');
        $this->page = 1;
    }

    public function updatedWingFilter(): void
    {
        $this->clearOrgHierarchyBelow('wing');
        $this->page = 1;
    }

    public function updatedDirectorFilter(): void
    {
        $this->clearOrgHierarchyBelow('director');
        $this->page = 1;
    }

    public function updatedDeputyDirectorFilter(): void
    {
        $this->clearOrgHierarchyBelow('dd');
        $this->page = 1;
    }

    public function updatedAssistantDirectorFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->searchInput = '';
        $this->employmentTypeFilter = '';
        $this->officeTypeFilter = '';
        $this->orgRegionalOfficeFilter = '';
        $this->orgSubOfficeFilter = '';
        $this->designationFilter = '';
        $this->payScaleFilter = '';
        $this->orgHeadFilter = '';
        $this->wingFilter = '';
        $this->directorFilter = '';
        $this->deputyDirectorFilter = '';
        $this->assistantDirectorFilter = '';
        $this->statusFilter = 'all';
        $this->resetModuleFilters();
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function hasActiveFilters(): bool
    {
        $active = trim($this->searchInput) !== ''
            || $this->hasActiveModuleFilters()
            || filled($this->sortColumn);

        if ($this->showOfficeLocationFilters()) {
            $active = $active
                || trim($this->officeTypeFilter) !== ''
                || trim($this->orgRegionalOfficeFilter) !== ''
                || trim($this->orgSubOfficeFilter) !== '';
        }

        if ($this->showOrgHierarchyFilters()) {
            $active = $active
                || trim($this->orgHeadFilter) !== ''
                || trim($this->wingFilter) !== ''
                || trim($this->directorFilter) !== ''
                || trim($this->deputyDirectorFilter) !== ''
                || trim($this->assistantDirectorFilter) !== '';
        }

        if ($this->showSharedProfileFilters()) {
            $active = $active
                || trim($this->employmentTypeFilter) !== ''
                || trim($this->designationFilter) !== ''
                || ($this->statusFilter !== '' && $this->statusFilter !== 'all');
        }

        if ($this->showSharedProfileFilters() || $this->module === 'posting') {
            $active = $active || trim($this->payScaleFilter) !== '';
        }

        return $active;
    }

    public function showRegionalOfficeFilter(): bool
    {
        return in_array($this->officeTypeFilter, [
            HrmsOfficeScope::REGIONAL_OFFICE,
            HrmsOfficeScope::SUB_OFFICE,
        ], true);
    }

    public function showSubOfficeFilter(): bool
    {
        return $this->officeTypeFilter === HrmsOfficeScope::SUB_OFFICE;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function employmentTypeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All employment types')]];

        $query = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name');

        $allowed = HrmsAdPortalAccess::managedEmploymentTypeCodes();
        if ($allowed !== null) {
            $query->whereIn('code', $allowed);
        }

        foreach ($query->get(['code', 'name']) as $type) {
            $code = trim((string) $type->code);
            if ($code === '') {
                continue;
            }
            $options[] = [
                'id' => $code,
                'name' => (string) $type->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function officeTypeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All office types')]];
        foreach (HrmsOfficeScope::postingDropdownOptions() as $option) {
            $options[] = [
                'id' => (string) ($option['id'] ?? ''),
                'name' => (string) ($option['name'] ?? ''),
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function orgRegionalOfficeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All regional offices')]];
        foreach (HrmsEmployeeReportFilterCatalog::orgRegionalOfficeOptions() as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function orgSubOfficeOptions(): array
    {
        $regionalIds = $this->orgRegionalOfficeFilter !== ''
            ? [$this->orgRegionalOfficeFilter]
            : [];
        $options = [['id' => '', 'name' => __('All sub offices')]];
        foreach (HrmsEmployeeReportFilterCatalog::orgSubOfficeOptions($regionalIds) as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function designationOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Designations')]];
        $seenNames = [];

        foreach (HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']) as $designation) {
            $name = trim((string) $designation->name);
            if ($name === '' || HrmsNavttcRoleLevels::excludeFromDesignationFilter($name)) {
                continue;
            }

            $label = trim(HrmsNavttcRoleLevels::designationDisplayName($designation));
            if ($label === '') {
                continue;
            }

            $nameKey = mb_strtolower($label);
            if (isset($seenNames[$nameKey])) {
                continue;
            }
            $seenNames[$nameKey] = true;

            $options[] = [
                'id' => (string) $designation->id,
                'name' => $label,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function payScaleOptions(): array
    {
        return once(function (): array {
            $options = [['id' => '', 'name' => __('All Pay Scales')]];
            foreach (
                HrmsPayScale::query()
                    ->active()
                    ->orderBy('sortOrder')
                    ->orderBy('name')
                    ->pluck('name') as $name
            ) {
                $name = trim((string) $name);
                if ($name === '') {
                    continue;
                }
                $options[] = ['id' => $name, 'name' => $name];
            }

            return $options;
        });
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function orgHeadOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Heads')]];
        foreach (HrmsEmployeeReportFilterCatalog::orgHeadOptions() as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function wingOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Wings')]];
        $headIds = $this->orgHeadFilter !== '' ? [$this->orgHeadFilter] : [];
        $regionalIds = ($this->showRegionalOfficeFilter() && $this->orgRegionalOfficeFilter !== '')
            ? [$this->orgRegionalOfficeFilter]
            : [];
        $subIds = ($this->showSubOfficeFilter() && $this->orgSubOfficeFilter !== '')
            ? [$this->orgSubOfficeFilter]
            : [];

        if ($this->officeTypeFilter !== ''
            && in_array($this->officeTypeFilter, [
                HrmsOfficeScope::REGIONAL_OFFICE,
                HrmsOfficeScope::SUB_OFFICE,
            ], true)
        ) {
            $rows = HrmsEmployeeReportFilterCatalog::orgWingOptionsForOfficeType(
                $this->officeTypeFilter,
                $this->showRegionalOfficeFilter()
                    ? ($this->orgRegionalOfficeFilter !== '' ? [$this->orgRegionalOfficeFilter] : [])
                    : [],
                $this->showSubOfficeFilter()
                    ? ($this->orgSubOfficeFilter !== '' ? [$this->orgSubOfficeFilter] : [])
                    : [],
            );
        } elseif ($this->officeTypeFilter !== '' && $headIds === []) {
            $rows = HrmsEmployeeReportFilterCatalog::orgWingOptionsForOfficeType($this->officeTypeFilter);
        } else {
            $rows = HrmsEmployeeReportFilterCatalog::orgWingOptions($headIds, $regionalIds, $subIds);
        }

        foreach ($rows as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function directorOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Directors')]];
        $wingIds = $this->wingFilter !== '' ? [$this->wingFilter] : [];
        foreach (HrmsEmployeeReportFilterCatalog::orgSectionOptions($wingIds) as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function deputyDirectorOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Deputy Directors')]];
        $sectionIds = $this->directorFilter !== '' ? [$this->directorFilter] : [];
        foreach (HrmsEmployeeReportFilterCatalog::orgSubSection1Options($sectionIds) as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function assistantDirectorOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Assistant Directors')]];
        $ddIds = $this->deputyDirectorFilter !== '' ? [$this->deputyDirectorFilter] : [];
        foreach (HrmsEmployeeReportFilterCatalog::orgSubSection2Options($ddIds) as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function statusOptions(): array
    {
        return [
            ['id' => 'all', 'name' => __('All Status')],
            ['id' => 'active', 'name' => __('Active')],
            ['id' => 'inactive', 'name' => __('Inactive')],
        ];
    }

    /**
     * Open the employee module page (Add/edit for House/Medical managers) or View accordion.
     */
    public function moduleUrlForEmployee(HrmsEmployee $employee): ?string
    {
        $user = auth()->user();

        // §6: Admin / AD-II manage House & Medical — open the dedicated module page (not View-only).
        if ($this->module === 'house_requisition'
            && HrmsAdPortalAccess::canMutateHouseRequisitionForEmployee($employee, $user)) {
            return HrmsEmployeeResource::getUrl('module', [
                'record' => $employee,
                'module' => 'house_requisition',
            ]);
        }

        if ($this->module === 'medical_reimbursement'
            && HrmsAdPortalAccess::canMutateMedicalReimbursementForEmployee($employee, $user)) {
            return HrmsEmployeeResource::getUrl('module', [
                'record' => $employee,
                'module' => 'medical_reimbursement',
            ]);
        }

        if (! HrmsEmployeeResource::canView($employee)) {
            return null;
        }

        $sectionKey = HrmsEmployeeModuleCatalog::viewSectionKey($this->module);
        if ($sectionKey === null) {
            return null;
        }

        return HrmsEmployeeModuleCatalog::urlWithModule(
            HrmsEmployeeResource::getUrl('view', ['record' => $employee]),
            $sectionKey,
        );
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    protected function exportPayload(): array
    {
        $sharedCols = HrmsEmployeeRecordsTable::exportSharedColumns($this->module);
        $moduleCols = $this->moduleColumns();
        $headers = array_merge(
            array_map(static fn (array $c): string => (string) $c['label'], $sharedCols),
            array_map(static fn (array $c): string => (string) $c['label'], $moduleCols),
        );

        $rows = [];
        foreach ($this->exportModuleRecords() as $record) {
            $data = $this->rowDataForRecord($record);
            $row = [];
            foreach ($sharedCols as $col) {
                $row[] = (string) ($data['shared'][$col['key']] ?? '');
            }
            foreach ($moduleCols as $col) {
                $row[] = (string) ($data['module'][$col['key']] ?? '');
            }
            $rows[] = $row;
        }

        return [$headers, $rows];
    }

    public function exportExcel(): StreamedResponse
    {
        abort_unless(Hrms::canDownloadGeneratedExports(auth()->user()), 403);

        [$headers, $rows] = $this->exportPayload();
        $this->isExporting = true;
        $slug = $this->module !== '' ? $this->module : 'records';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
            $this->isExporting = false;
        }, 'employee-records-'.$slug.'-'.now()->format('Y-m-d_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(): StreamedResponse
    {
        abort_unless(Hrms::canDownloadGeneratedExports(auth()->user()), 403);

        $this->isExporting = true;
        [$headers, $rows] = $this->exportPayload();
        $title = __('Employee Records').' — '.HrmsEmployeeModuleCatalog::title($this->module);
        $slug = $this->module !== '' ? $this->module : 'records';

        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            [
                'mode' => 'pdf',
                'title' => $title,
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'headers' => $headers,
                'rows' => $rows,
                'emptyMessage' => __('No employees have records for this module.'),
            ],
        )->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
            $this->isExporting = false;
        }, 'employee-records-'.$slug.'-'.now()->format('Y-m-d_His').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    #[Renderless]
    public function printReport(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(auth()->user()), 403);

        try {
            [$headers, $rows] = $this->exportPayload();
            $title = __('Employee Records').' — '.HrmsEmployeeModuleCatalog::title($this->module);

            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                [
                    'mode' => 'print',
                    'title' => $title,
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'headers' => $headers,
                    'rows' => $rows,
                    'emptyMessage' => __('No employees have records for this module.'),
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'module' => $this->module,
            'moduleTitle' => HrmsEmployeeModuleCatalog::title($this->module),
            'hubUrl' => HrmsEmployeeRecords::getUrl(),
            'hubLabel' => __('Employee Records'),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'showRegionalOffice' => $this->showRegionalOfficeFilter(),
            'showSubOffice' => $this->showSubOfficeFilter(),
            'canExport' => Hrms::canDownloadGeneratedExports(auth()->user()),
            'sharedColumns' => $this->sharedColumns(),
            'moduleColumns' => $this->moduleColumns(),
        ];
    }
}
