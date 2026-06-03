<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use App\Services\Hrms\HrmsLeaveWorkflowService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveStats;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class ListHrmsLeaveRequests extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsLeaveRequestResource::class;

    protected string $view = 'filament.resources.hrms.leave-requests.list-hrms-leave-requests';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    /** '' = all employees (HR only). */
    public string $employeeFilter = '';

    /** '' = all statuses. */
    public string $statusFilter = '';

    /** '' = all departments (HR). */
    public string $departmentFilter = '';

    /** '' = all leave types. */
    public string $leaveTypeFilter = '';

    public string $alertType = '';

    public string $alertMessage = '';

    /** HR approve / reject modal */
    public ?int $reviewLeaveId = null;

    public string $reviewAction = '';

    public string $reviewNote = '';

    /** Cancel pending request (employee / support) — optional note */
    public ?int $cancelLeaveId = null;

    public string $cancelNote = '';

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
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function openReview(int $leaveRequestId, string $action): void
    {
        abort_unless(Hrms::ability(auth()->user(), 'leave.approve'), 403);
        abort_unless(in_array($action, ['approve', 'reject'], true), 403);

        $this->closeCancelModal();

        $this->reviewLeaveId = $leaveRequestId;
        $this->reviewAction = $action;
        $this->reviewNote = '';
    }

    public function closeReview(): void
    {
        $this->reviewLeaveId = null;
        $this->reviewAction = '';
        $this->reviewNote = '';
    }

    public function openCancelModal(int $leaveRequestId): void
    {
        $this->closeReview();

        $this->cancelLeaveId = $leaveRequestId;
        $this->cancelNote = '';
    }

    public function closeCancelModal(): void
    {
        $this->cancelLeaveId = null;
        $this->cancelNote = '';
    }

    public function confirmCancel(): void
    {
        abort_unless($this->cancelLeaveId !== null && $this->cancelLeaveId > 0, 403);

        try {
            app(HrmsLeaveWorkflowService::class)->cancel(
                $this->cancelLeaveId,
                (int) auth()->id(),
                $this->cancelNote !== '' ? $this->cancelNote : null
            );
            $this->alertType = 'success';
            $this->alertMessage = 'Leave request cancelled.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }

        $this->closeCancelModal();
        $this->page = 1;
    }

    public function confirmReview(): void
    {
        $this->closeCancelModal();

        abort_unless(Hrms::ability(auth()->user(), 'leave.approve'), 403);
        abort_unless($this->reviewLeaveId !== null && $this->reviewLeaveId > 0, 403);

        try {
            if ($this->reviewAction === 'approve') {
                app(HrmsLeaveWorkflowService::class)->approve(
                    $this->reviewLeaveId,
                    (int) auth()->id(),
                    $this->reviewNote !== '' ? $this->reviewNote : null
                );
                $this->alertType = 'success';
                $this->alertMessage = 'Leave approved. Balance updated and attendance marked as on leave.';
            } elseif ($this->reviewAction === 'reject') {
                if (trim($this->reviewNote) === '') {
                    $this->alertType = 'error';
                    $this->alertMessage = 'Rejection note is required.';

                    return;
                }
                app(HrmsLeaveWorkflowService::class)->reject(
                    $this->reviewLeaveId,
                    (int) auth()->id(),
                    $this->reviewNote
                );
                $this->alertType = 'success';
                $this->alertMessage = 'Leave request rejected.';
            } else {
                $this->alertType = 'error';
                $this->alertMessage = 'Invalid action.';

                return;
            }
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();

            return;
        }

        $this->closeReview();
        $this->page = 1;
    }

    protected function scopedLeaveQuery()
    {
        $query = HrmsLeaveRequest::query()->with(['employee.department', 'leaveType']);

        if (! HrmsLeaveAccess::canViewAllLeaveRequests(auth()->user())) {
            $empId = HrmsLeaveAccess::authEmployeeId(auth()->user());
            if ($empId !== null) {
                $query->where('employeeId', $empId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->departmentFilter !== '' && HrmsLeaveAccess::canViewAllLeaveRequests(auth()->user())) {
            $deptId = (int) $this->departmentFilter;
            $query->whereHas('employee', fn ($q) => $q->where('departmentId', $deptId));
        }

        if ($this->leaveTypeFilter !== '') {
            $query->where('leaveTypeId', (int) $this->leaveTypeFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('employee', function ($eq) use ($search): void {
                    $eq->where('firstName', 'LIKE', $search)
                        ->orWhere('lastName', 'LIKE', $search)
                        ->orWhere('employeeCode', 'LIKE', $search)
                        ->orWhere('email', 'LIKE', $search);
                })->orWhereHas('leaveType', function ($tq) use ($search): void {
                    $tq->where('name', 'LIKE', $search);
                })->orWhere('reason', 'LIKE', $search)
                    ->orWhere('attachmentFileName', 'LIKE', $search)
                    ->orWhere('recordedByName', 'LIKE', $search);
            });
        }

        return $query;
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = $this->scopedLeaveQuery();

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsLeaveRequest)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->leftJoin('hrms_employees as lr_emp_sort', 'lr_emp_sort.id', '=', $table.'.employeeId')
                ->orderBy('lr_emp_sort.lastName', $dir)
                ->orderBy('lr_emp_sort.firstName', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'department') {
            $query->leftJoin('hrms_employees as lr_emp_d', 'lr_emp_d.id', '=', $table.'.employeeId')
                ->leftJoin('hrms_departments as lr_dept_sort', 'lr_dept_sort.id', '=', 'lr_emp_d.departmentId')
                ->orderBy('lr_dept_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['startDate', 'endDate', 'totalDays', 'status', 'createdAt', 'id'], true)) {
            $query->orderBy($table.'.'.$this->sortColumn, $dir);
        } else {
            $query->orderByDesc($table.'.createdAt')
                ->orderByDesc($table.'.id');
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
            $this->sortDirection = in_array($column, ['startDate', 'endDate', 'totalDays', 'createdAt', 'id'], true) ? 'desc' : 'asc';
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

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedEmployeeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedDepartmentFilter(): void
    {
        $this->page = 1;
    }

    public function updatedLeaveTypeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->employeeFilter = '';
        $this->statusFilter = '';
        $this->departmentFilter = '';
        $this->leaveTypeFilter = '';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    /**
     * @return array<string, int>
     */
    public function getLeaveKpis(): array
    {
        $headcount = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->count();

        return HrmsLeaveStats::summarize($this->scopedLeaveQuery(), $headcount);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $user = auth()->user();
        $canViewAll = HrmsLeaveAccess::canViewAllLeaveRequests($user);
        $authEmp = HrmsLeaveAccess::authEmployeeId($user);
        $showCreate = $resource::canCreate() && ($canViewAll || $authEmp !== null);
        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Leave Management',
            'boxTitle' => 'Leave records',
            'createLabel' => 'Create leave',
            'createUrl' => $showCreate ? $resource::getUrl('create') : null,
            'showEmployeeFilter' => $canViewAll,
            'showHrFilters' => $canViewAll,
            'authEmployeeId' => $authEmp,
            'leaveKpis' => $canViewAll ? $this->getLeaveKpis() : null,
            'employeeFilterOptions' => $canViewAll
                ? HrmsEmployee::query()
                    ->where('isActive', true)
                    ->orderBy('lastName')
                    ->orderBy('firstName')
                    ->get(['id', 'firstName', 'lastName', 'employeeCode'])
                : collect(),
            'departmentFilterOptions' => $canViewAll
                ? HrmsDepartment::query()
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'leaveTypeFilterOptions' => HrmsLeaveType::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
