<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeProfileDownload;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsProject;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsEmployeeInactiveReasonOptions;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Validation\Rule;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

class ListHrmsEmployees extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsEmployeeProfileDownload;

    protected static string $resource = HrmsEmployeeResource::class;

    protected string $view = 'filament.resources.hrms.employees.list-hrms-employees';

    public string $listSearch = '';

    public string $designationFilter = '';

    public string $statusFilter = 'all';

    /** Project filter when employment type is project-scoped (PSDP / SPPS / Short Term). */
    #[Url(as: 'projectFilter', except: '')]
    public string $projectFilter = '';

    /** Employment-type code from AD sidebar (?employmentType=regular). */
    #[Url(as: 'employmentType')]
    public string $employmentTypeFilter = '';

    /** Optional AD focus banner (?focus=house_requisition|medical_reimbursement). */
    #[Url(as: 'focus')]
    public string $actionFocus = '';

    /** Joining date from filter (dd-mm-yyyy). */
    public string $dateFrom = '';

    /** Joining date to filter (dd-mm-yyyy). */
    public string $dateTo = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $alertType = '';

    public string $alertMessage = '';

    public bool $showInactiveModal = false;

    public ?int $inactiveModalEmployeeId = null;

    public string $inactiveModalEmployeeLabel = '';

    /** @var array{reasonId: string, reasonOther: string, inactiveDate: string} */
    public array $inactiveForm = [
        'reasonId' => '',
        'reasonOther' => '',
        'inactiveDate' => '',
    ];

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        $this->activeTab = null;
        $this->isTableReordering = false;

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }
        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('error');
            session()->forget('error');
        }

        $this->hydrateJoiningDateFiltersFromRequest();
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsEmployee::query()
            ->with([
                'orgWing',
                'designation',
                'employeeType',
                'contractPsdp.project:id,name',
                'contractSpps.project:id,name',
                'shortTermDetail.project:id,name',
                'domicileProvince',
                'hrQualification',
            ]);

        HrmsAdPortalAccess::constrainEmployeesQuery($query);

        $this->applyEmploymentTypeFilterToQuery($query);

        $this->applyJoiningDateFilterToQuery($query);

        $this->applyStatusFilterToQuery($query);

        $this->applyListSearchToQuery($query);

        if ($this->usesProjectEmploymentType() && filled($this->projectFilter)) {
            \App\Support\HrmsEmployeeTypeDetail::constrainProjectId($query, (int) $this->projectFilter);
        }

        if ($this->designationFilter !== '') {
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
            } else {
                $query->where('hrms_employees.designationId', (int) $this->designationFilter);
            }
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        if ($this->sortColumn === 'wing') {
            $query->leftJoin('hrms_org_wings as emp_list_wing', 'emp_list_wing.id', '=', 'hrms_employees.orgWingId')
                ->leftJoin(
                    'hrms_org_departements as emp_list_wing_dept',
                    'emp_list_wing_dept.id',
                    '=',
                    'emp_list_wing.departmentId',
                )
                ->orderBy('emp_list_wing_dept.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_list_desig', 'emp_list_desig.id', '=', 'hrms_employees.designationId')
                ->orderBy('emp_list_desig.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'project' && $this->usesProjectEmploymentType()) {
            $typeCode = $this->resolvedEmploymentTypeCode();
            $detailTable = match ($typeCode) {
                HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP,
                HrmsEmployeeTypeCatalog::CODE_CONTRACT_2_LEGACY,
                HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY => 'hrms_employee_contract_psdp',
                HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS,
                HrmsEmployeeTypeCatalog::CODE_CONTRACT_1_LEGACY => 'hrms_employee_contract_spps',
                HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => 'hrms_employee_short_term',
                default => null,
            };

            if ($detailTable !== null) {
                $query->leftJoin($detailTable.' as emp_list_type_detail', 'emp_list_type_detail.employeeId', '=', 'hrms_employees.id')
                    ->leftJoin('hrms_projects as emp_list_project', 'emp_list_project.id', '=', 'emp_list_type_detail.projectId')
                    ->orderBy('emp_list_project.name', $dir)
                    ->select('hrms_employees.*');
            } else {
                \App\Support\HrmsCodedListSorting::newestFirst($query, 'hrms_employees');
            }
        } elseif ($this->sortColumn === 'employeeType') {
            $query->leftJoin('hrms_employee_types as emp_list_etype', 'emp_list_etype.id', '=', 'hrms_employees.employeeTypeId')
                ->orderBy('emp_list_etype.name', $dir)
                ->select('hrms_employees.*');
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy('hrms_employees.isActive', $dir === 'asc' ? 'desc' : 'asc')
                ->orderBy('hrms_employees.status', $dir);
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['employeeCode', 'empNumber'], true)) {
            \App\Support\HrmsCodedListSorting::byPrefixedCode(
                $query,
                $this->sortColumn,
                $dir,
                'hrms_employees',
            );
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['email', 'joiningDate', 'fullName', 'bioEmpId'], true)) {
            $query->orderBy('hrms_employees.'.$this->sortColumn, $dir);
        } else {
            // Newest employees first (create order).
            \App\Support\HrmsCodedListSorting::newestFirst($query, 'hrms_employees');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['employeeCode', 'empNumber', 'bioEmpId', 'joiningDate', 'createdAt', 'id'], true) ? 'desc' : 'asc';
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

    /**
     * Match employees by name, file number, email, phone, CNIC, designation, or employment type.
     * File numbers also match when spaces are omitted (e.g. "F.NO1-353" → "F.NO 1-353/...").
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
        // Designation / project options depend on employment type — drop stale picks.
        $this->designationFilter = '';
        $this->projectFilter = '';
        $this->page = 1;
    }

    public function updatedProjectFilter(): void
    {
        $this->page = 1;
    }

    /**
     * Whether the current employment-type filter is project-scoped
     * (Contract PSDP, Contract SPPS, Short Term).
     */
    public function usesProjectEmploymentType(): bool
    {
        $code = $this->resolvedEmploymentTypeCode();

        return HrmsEmployeeTypeCatalog::usesProjectDesignations($code);
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function projectFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All projects')]];

        if (! $this->usesProjectEmploymentType()) {
            return $options;
        }

        $typeCode = $this->resolvedEmploymentTypeCode();
        $typeId = filled($typeCode)
            ? HrmsEmployeeType::query()->where('code', $typeCode)->value('id')
            : null;

        $projects = $typeId !== null
            ? HrmsProject::selectOptionsForEmployeeType((int) $typeId)
            : HrmsProject::query()
                ->active()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
                ->all();

        foreach ($projects as $id => $name) {
            $options[] = [
                'id' => (string) $id,
                'name' => (string) $name,
            ];
        }

        return $options;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->designationFilter = '';
        $this->projectFilter = '';
        $this->employmentTypeFilter = '';
        $this->statusFilter = 'all';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function updatedDateFrom(): void
    {
        $this->page = 1;
    }

    public function updatedDateTo(): void
    {
        $this->page = 1;
    }

    /**
     * Active designations unique by name. When an employment type is selected,
     * only designations linked to that type are listed.
     *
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
     * Employment-type filter options (code => label), scoped to the current portal role.
     *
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

    private function applyStatusFilterToQuery(Builder $query): void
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

    private function applyJoiningDateFilterToQuery(Builder $query): void
    {
        $from = $this->resolveFilterDateYmd($this->dateFrom);
        $to = $this->resolveFilterDateYmd($this->dateTo);

        if ($from !== null) {
            $query->whereDate('hrms_employees.joiningDate', '>=', $from);
        }

        if ($to !== null) {
            $query->whereDate('hrms_employees.joiningDate', '<=', $to);
        }
    }

    private function hasJoiningDateFilter(): bool
    {
        return $this->resolveFilterDateYmd($this->dateFrom) !== null
            || $this->resolveFilterDateYmd($this->dateTo) !== null;
    }

    /**
     * Accept dd-mm-yyyy (filter UI) or Y-m-d (dashboard handoff).
     */
    private function resolveFilterDateYmd(?string $value): ?string
    {
        $date = trim((string) $value);
        if ($date === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date) === 1) {
            [$day, $month, $year] = explode('-', $date);

            return $year.'-'.$month.'-'.$day;
        }

        return null;
    }

    private function toDisplayDate(?string $value): string
    {
        $ymd = $this->resolveFilterDateYmd($value);
        if ($ymd === null) {
            return '';
        }

        [$year, $month, $day] = explode('-', $ymd);

        return $day.'-'.$month.'-'.$year;
    }

    /**
     * Prefill From/To joining filters from the New Employees KPI, then clean the address bar.
     */
    private function hydrateJoiningDateFiltersFromRequest(): void
    {
        $fromDisplay = '';
        $toDisplay = '';
        $shouldCleanUrl = false;

        if (request()->query('preset') === 'new_hires') {
            $fromDisplay = (string) (session('hrms_dashboard_new_hire_from') ?: '');
            $toDisplay = (string) (session('hrms_dashboard_new_hire_to') ?: '');

            if ($fromDisplay === '' && $toDisplay === '') {
                $fromDisplay = now()->subDays(30)->format('d-m-Y');
                $toDisplay = now()->format('d-m-Y');
            }

            $shouldCleanUrl = true;
        } else {
            $fromRaw = session()->pull('hrms_employees_joining_date_from')
                ?? request()->query('joinedFrom')
                ?? request()->query('from');
            $toRaw = session()->pull('hrms_employees_joining_date_to')
                ?? request()->query('joinedTo')
                ?? request()->query('to');

            $fromDisplay = is_string($fromRaw) ? $this->toDisplayDate($fromRaw) : '';
            $toDisplay = is_string($toRaw) ? $this->toDisplayDate($toRaw) : '';
            $shouldCleanUrl = $fromDisplay !== '' || $toDisplay !== '';
        }

        if ($fromDisplay === '' && $toDisplay === '') {
            return;
        }

        $this->dateFrom = $fromDisplay;
        $this->dateTo = $toDisplay;

        if (! $shouldCleanUrl) {
            return;
        }

        $cleanUrl = HrmsEmployeeResource::getUrl('index');
        $keep = [];
        if (filled($this->employmentTypeFilter)) {
            $keep['employmentType'] = $this->employmentTypeFilter;
        }
        if (filled($this->actionFocus)) {
            $keep['focus'] = $this->actionFocus;
        }
        if ($keep !== []) {
            $cleanUrl .= (str_contains($cleanUrl, '?') ? '&' : '?').http_build_query($keep);
        }

        $this->js('window.history.replaceState({}, "", '.json_encode($cleanUrl).')');
    }

    private function applyEmploymentTypeFilterToQuery(Builder $query): void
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

    private function resolvedEmploymentTypeCode(): ?string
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

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $typeCode = $this->resolvedEmploymentTypeCode();
        $typeLabels = [
            'regular' => 'Regular Employees',
            'deputation' => 'Deputation',
            'resource_person' => 'Resource Person',
            'short_term_expert' => 'Short Term',
            'contract_spps' => 'Contract (SPPS)',
            'contract_psdp' => 'Contract (PSDP)',
            'contract_1' => 'Contract (SPPS)',
            'contract_2' => 'Contract (PSDP)',
            'contract' => 'Contract (PSDP)',
        ];
        $focusLabels = [
            'house_requisition' => 'House Requisition',
            'medical_reimbursement' => 'Medical Reimbursement',
        ];

        $label = $resource::getNavigationLabel() ?? 'Employee';
        if ($typeCode !== null && isset($typeLabels[$typeCode])) {
            $label = $typeLabels[$typeCode];
        } elseif ($this->actionFocus !== '' && isset($focusLabels[$this->actionFocus])) {
            $label = $focusLabels[$this->actionFocus];
        }

        return [
            'breadcrumbLabel' => $label,
            'boxTitle' => HrmsOrganogram::listBoxTitle($label),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Employee'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'showProjectColumn' => $this->usesProjectEmploymentType(),
        ];
    }

    public function disableEmployee(int $employeeId): void
    {
        $this->toggleEmployeeStatus($employeeId);
    }

    public function openInactiveModal(int $employeeId): void
    {
        $employee = HrmsEmployee::query()->find($employeeId);

        if (! $employee || ! HrmsEmployeeResource::canToggleStatus($employee) || ! $employee->isCurrentlyActive()) {
            $this->dispatch('hrms-inactive-modal-open-failed');
            $this->alertType = 'error';
            $this->alertMessage = 'Unable to open inactive form for this employee.';

            return;
        }

        $this->inactiveModalEmployeeId = $employeeId;
        $this->inactiveModalEmployeeLabel = trim((string) $employee->full_name);
        // Leave date empty — user must pick; touch validation + Missing footer enforce it.
        $this->inactiveForm = [
            'reasonId' => '',
            'reasonOther' => '',
            'inactiveDate' => '',
        ];
        $this->resetErrorBag();
        $this->showInactiveModal = true;
        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function closeInactiveModal(): void
    {
        $this->showInactiveModal = false;
        $this->inactiveModalEmployeeId = null;
        $this->inactiveModalEmployeeLabel = '';
        $this->inactiveForm = [
            'reasonId' => '',
            'reasonOther' => '',
            'inactiveDate' => '',
        ];
        $this->resetErrorBag('inactiveForm');
    }

    public function confirmMarkInactive(): void
    {
        $employeeId = (int) ($this->inactiveModalEmployeeId ?? 0);
        $employee = HrmsEmployee::query()->with(['employeeType', 'deputationOuts'])->find($employeeId);

        if (! $employee) {
            $this->alertType = 'error';
            $this->alertMessage = 'Employee not found.';
            $this->closeInactiveModal();

            return;
        }

        if (! HrmsEmployeeResource::canToggleStatus($employee) || ! $employee->isCurrentlyActive()) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to change this employee status.';
            $this->closeInactiveModal();

            return;
        }

        $reasonId = (string) ($this->inactiveForm['reasonId'] ?? '');

        $rules = [
            'inactiveForm.reasonId' => [
                'required',
                'integer',
                Rule::exists('hrms_inactive_reasons', 'id')->where(fn ($q) => $q->where('status', 'active')),
            ],
            'inactiveForm.inactiveDate' => ['required', 'string', 'regex:/^\d{2}-\d{2}-\d{4}$/'],
        ];

        if (HrmsEmployeeInactiveReasonOptions::requiresOtherDetail($reasonId)) {
            $rules['inactiveForm.reasonOther'] = ['required', 'string', 'max:1000'];
        }

        $this->validate($rules, [
            'inactiveForm.reasonId.required' => 'Please select an inactive reason.',
            'inactiveForm.reasonId.exists' => 'Please select a valid inactive reason.',
            'inactiveForm.reasonOther.required' => 'Please specify the inactive reason.',
            'inactiveForm.inactiveDate.required' => 'Please select an inactive date.',
            'inactiveForm.inactiveDate.regex' => 'Inactive date must be in dd-mm-yyyy format.',
        ]);

        if (
            HrmsEmployeeInactiveReasonOptions::requiresDeputation($reasonId)
            && ! HrmsEmployeeInactiveReasonOptions::employeeIsOnDeputation($employee)
        ) {
            $this->addError(
                'inactiveForm.reasonId',
                __('This reason can only be used when the employee is on deputation.'),
            );

            return;
        }

        $storedReason = HrmsEmployeeInactiveReasonOptions::resolveStoredReason(
            $reasonId,
            (string) ($this->inactiveForm['reasonOther'] ?? ''),
        );

        $dateParts = explode('-', (string) $this->inactiveForm['inactiveDate']);
        $isoDate = $dateParts[2].'-'.$dateParts[1].'-'.$dateParts[0];

        $name = $employee->full_name;
        $employee->markInactive($storedReason, $isoDate);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked as inactive.'
            : 'Employee has been marked as inactive.';

        app(HrmsEmployeeNotificationService::class)->notifyActivity(
            $employee->fresh() ?? $employee,
            HrmsEmailActivityType::STATUS_CHANGED,
            [
                ['label' => 'Status', 'value' => 'Inactive'],
                ['label' => 'Inactive Date', 'value' => (string) $this->inactiveForm['inactiveDate']],
                ['label' => 'Reason', 'value' => $storedReason],
            ],
            'Your HRMS employee profile has been marked as <strong>inactive</strong>.',
        );

        $this->closeInactiveModal();
        $this->page = 1;
    }

    public function toggleEmployeeStatus(int $employeeId): void
    {
        $employee = HrmsEmployee::query()->find($employeeId);

        if (! $employee) {
            $this->alertType = 'error';
            $this->alertMessage = 'Employee not found.';

            return;
        }

        if (! HrmsEmployeeResource::canToggleStatus($employee)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to change this employee status.';

            return;
        }

        $name = $employee->full_name;
        $wasActive = $employee->isCurrentlyActive();

        if ($wasActive) {
            // Inactive requires reason + date modal.
            $this->openInactiveModal($employeeId);

            return;
        }

        $employee->markActive();
        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked as active.'
            : 'Employee has been marked as active.';
        app(HrmsEmployeeNotificationService::class)->notifyActivity(
            $employee->fresh() ?? $employee,
            HrmsEmailActivityType::STATUS_CHANGED,
            [['label' => 'Status', 'value' => 'Active']],
            'Your HRMS employee profile has been <strong>reactivated</strong>.',
        );

        $this->page = 1;
    }

    /** @deprecated Use toggleEmployeeStatus() */
    public function deleteEmployee(int $employeeId): void
    {
        $this->toggleEmployeeStatus($employeeId);
    }
}
