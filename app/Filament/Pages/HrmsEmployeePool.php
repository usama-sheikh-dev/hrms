<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsCodedListSorting;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsEmployeePoolCriteria;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lists employees with no active posting (never posted, or posting expired).
 */
class HrmsEmployeePool extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Employee Pool';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_EMPLOYEE_POOL;

    protected static ?string $slug = HrmsRouting::PAGE_EMPLOYEE_POOL;

    protected string $view = 'filament.pages.hrms-employee-pool.index';

    public string $listSearch = '';

    public string $designationFilter = '';

    public string $statusFilter = 'all';

    public string $employmentTypeFilter = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public int $tableRecordsPerPage = 10;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_EMPLOYEE_POOL;
    }

    public static function canAccess(): bool
    {
        return HrmsEmployeeResource::canViewAny();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Employee Pool');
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

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'breadcrumbLabel' => __('Employee Pool'),
            'boxTitle' => __('Employee Pool'),
        ];
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsEmployee::query()
            ->with([
                'designation.payScale',
                'employeeType',
            ])
            ->withCount('postings');

        HrmsEmployeePoolCriteria::constrainQuery($query);
        HrmsAdPortalAccess::constrainEmployeesQuery($query);

        $this->applyEmploymentTypeFilterToQuery($query);
        $this->applyStatusFilterToQuery($query);
        $this->applyListSearchToQuery($query);
        $this->applyDesignationFilterToQuery($query);
        $this->applySortToQuery($query);

        return $query->paginate(
            max(1, (int) $this->tableRecordsPerPage),
            ['*'],
            'page',
            max(1, $this->page),
        );
    }

    /**
     * Deep-link to the employee view with the Posting accordion focused.
     */
    public function postingUrlForEmployee(HrmsEmployee $employee): ?string
    {
        if (! HrmsEmployeeResource::canView($employee)) {
            return null;
        }

        $sectionKey = HrmsEmployeeModuleCatalog::viewSectionKey('posting');
        if ($sectionKey === null) {
            return HrmsEmployeeResource::getUrl('view', ['record' => $employee]);
        }

        return HrmsEmployeeModuleCatalog::urlWithModule(
            HrmsEmployeeResource::getUrl('view', ['record' => $employee]),
            $sectionKey,
        );
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['empNumber', 'createdAt', 'id'], true) ? 'desc' : 'asc';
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
        $this->page = max(1, (int) $page);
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

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedDesignationFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedEmploymentTypeFilter(): void
    {
        $this->designationFilter = '';
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->designationFilter = '';
        $this->employmentTypeFilter = '';
        $this->statusFilter = 'all';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function designationFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Designations')]];
        $seenNames = [];

        $query = HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->orderBy('name')
            ->orderBy('id');

        $typeCode = $this->resolvedEmploymentTypeCode();
        if ($typeCode !== null) {
            $typeId = HrmsEmployeeType::query()->where('code', $typeCode)->value('id');
            if ($typeId === null) {
                return $options;
            }

            $query->where('employeeTypeId', (int) $typeId);
        }

        foreach ($query->get(['id', 'name']) as $designation) {
            $name = trim((string) $designation->name);
            if ($name === '') {
                continue;
            }

            if (HrmsNavttcRoleLevels::excludeFromDesignationFilter($name)) {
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
     * @return array<int, array{id: string, name: string}>
     */
    public function employmentTypeFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('Employment Types')]];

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
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyListSearchToQuery(Builder $query): void
    {
        $term = trim($this->listSearch);
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';
        $compact = preg_replace('/\s+/', '', $term) ?? $term;
        $compactLike = '%'.$compact.'%';

        $query->where(function (Builder $q) use ($like, $compactLike, $compact): void {
            $q->where('hrms_employees.fullName', 'LIKE', $like)
                ->orWhere('hrms_employees.email', 'LIKE', $like)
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
                    "REPLACE(COALESCE(hrms_employees.cnic, ''), '-', '') LIKE ?",
                    [str_replace('-', '', $compactLike)],
                )->orWhereRaw(
                    "REPLACE(COALESCE(hrms_employees.phone, ''), '-', '') LIKE ?",
                    [str_replace('-', '', $compactLike)],
                );
            }

            $q->orWhereHas('designation', function (Builder $designation) use ($like): void {
                $designation->where('name', 'LIKE', $like);
            })->orWhereHas('employeeType', function (Builder $type) use ($like): void {
                $type->where('name', 'LIKE', $like);
            });
        });
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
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

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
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

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmploymentTypeFilterToQuery(Builder $query): void
    {
        $code = $this->resolvedEmploymentTypeCode();
        if ($code === null) {
            return;
        }

        $query->whereHas(
            'employeeType',
            fn (Builder $typeQuery): Builder => $typeQuery->where('hrms_employee_types.code', $code),
        );
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applySortToQuery(Builder $query): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        // Prefer subqueries over joins so withCount('postings') is not wiped by select().
        if ($this->sortColumn === 'designation') {
            $query->orderBy(
                HrmsDesignation::query()
                    ->select('name')
                    ->whereColumn('hrms_designations.id', 'hrms_employees.designationId')
                    ->limit(1),
                $dir,
            );
        } elseif ($this->sortColumn === 'employeeType') {
            $query->orderBy(
                HrmsEmployeeType::query()
                    ->select('name')
                    ->whereColumn('hrms_employee_types.id', 'hrms_employees.employeeTypeId')
                    ->limit(1),
                $dir,
            );
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy('hrms_employees.isActive', $dir === 'asc' ? 'desc' : 'asc')
                ->orderBy('hrms_employees.status', $dir);
        } elseif ($this->sortColumn === 'poolReason') {
            $query->orderBy('postings_count', $dir);
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['empNumber'], true)) {
            HrmsCodedListSorting::byPrefixedCode(
                $query,
                $this->sortColumn,
                $dir,
                'hrms_employees',
            );
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['email', 'fullName', 'bioEmpId'], true)) {
            $query->orderBy('hrms_employees.'.$this->sortColumn, $dir);
        } else {
            $query->orderBy('hrms_employees.fullName', 'asc')
                ->orderBy('hrms_employees.id', 'asc');
        }
    }

    protected function resolvedEmploymentTypeCode(): ?string
    {
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(trim($this->employmentTypeFilter))
            ?? trim($this->employmentTypeFilter);
        if ($code === '') {
            return null;
        }

        if (! HrmsAdPortalAccess::canManageEmploymentTypeCode($code)) {
            return null;
        }

        return $code;
    }
}
