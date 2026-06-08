<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Imports\HrmsAttendanceImport;
use App\Imports\HrmsAttendanceImportResult;
use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Services\Hrms\HrmsAttendanceService;
use App\Support\Hrms;
use App\Support\HrmsOrganogram;
use Carbon\Carbon;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\WithFileUploads;
use LogicException;
use Maatwebsite\Excel\Facades\Excel;

class ListHrmsAttendances extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use WithFileUploads;

    protected static string $resource = HrmsAttendanceResource::class;

    protected string $view = 'filament.resources.hrms.attendances.list-hrms-attendances';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    /** '' = all employees. */
    public string $employeeFilter = '';

    /** '' = all statuses. */
    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $alertType = '';

    public string $alertMessage = '';

    /** @var mixed */
    public $importFile = null;

    public ?int $detailEmployeeId = null;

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

    public function canRowCheckIn(HrmsAttendance $record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update')) {
            return false;
        }
        if ($record->checkInTime !== null) {
            return false;
        }

        return $record->attendanceDate instanceof Carbon
            && $record->attendanceDate->isToday();
    }

    public function canRowCheckOut(HrmsAttendance $record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update')) {
            return false;
        }
        if ($record->checkInTime === null || $record->checkOutTime !== null) {
            return false;
        }

        return $record->attendanceDate instanceof Carbon
            && $record->attendanceDate->isToday();
    }

    public function checkInRow(int $attendanceId): void
    {
        $record = HrmsAttendance::query()->with('employee')->find($attendanceId);

        if (! $record || ! $this->canRowCheckIn($record)) {
            $this->alertType = 'error';
            $this->alertMessage = 'Check-in is not available for this row.';

            return;
        }

        try {
            app(HrmsAttendanceService::class)->checkIn(
                (int) $record->employeeId,
                null,
                now(),
                (int) auth()->id()
            );
            $this->alertType = 'success';
            $this->alertMessage = 'Check-in recorded.';
        } catch (LogicException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function openEmployeeDetail(int $employeeId): void
    {
        abort_unless(HrmsAttendanceResource::canViewAny(), 403);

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

        return HrmsEmployee::query()->find($this->detailEmployeeId);
    }

    /**
     * @return Collection<int, HrmsAttendance>
     */
    public function getEmployeeDetailRecords(): Collection
    {
        if ($this->detailEmployeeId === null) {
            return collect();
        }

        $period = $this->resolvedDetailPeriod();

        return app(HrmsAttendanceReportService::class)->dayRecordsForEmployee(
            $this->detailEmployeeId,
            $period['from'],
            $period['to'],
        );
    }

    /**
     * @return array{from: string, to: string}
     */
    public function resolvedDetailPeriod(): array
    {
        $today = now()->format('Y-m-d');

        if ($this->dateFrom !== '' && $this->dateTo !== '') {
            $from = $this->dateFrom;
            $to = $this->dateTo;
        } elseif ($this->dateFrom !== '') {
            $from = $this->dateFrom;
            $to = $today;
        } elseif ($this->dateTo !== '') {
            $from = '2000-01-01';
            $to = $this->dateTo;
        } else {
            $from = now()->startOfMonth()->format('Y-m-d');
            $to = $today;
        }

        if ($to > $today) {
            $to = $today;
        }

        if ($from > $to) {
            $from = $to;
        }

        return [
            'from' => $from,
            'to' => $to,
        ];
    }

    public function detailPeriodSubtitle(): string
    {
        $period = $this->resolvedDetailPeriod();

        try {
            $from = Carbon::parse($period['from'])->format('M j, Y');
            $to = Carbon::parse($period['to'])->format('M j, Y');

            if ($from === $to) {
                return $from;
            }

            if ($this->dateFrom === '' && $this->dateTo !== '') {
                return __('Through').' '.$to;
            }

            return "{$from} — {$to}";
        } catch (\Throwable) {
            return $period['from'].' — '.$period['to'];
        }
    }

    public function checkOutRow(int $attendanceId): void
    {
        $record = HrmsAttendance::query()->with('employee')->find($attendanceId);

        if (! $record || ! $this->canRowCheckOut($record)) {
            $this->alertType = 'error';
            $this->alertMessage = 'Check-out is not available for this row.';

            return;
        }

        try {
            app(HrmsAttendanceService::class)->checkOut(
                (int) $record->employeeId,
                null,
                now(),
                (int) auth()->id()
            );
            $this->alertType = 'success';
            $this->alertMessage = 'Check-out recorded.';
        } catch (LogicException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsAttendance::query()->with(['employee.orgWing']);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('attendanceDate', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('attendanceDate', '<=', $this->dateTo);
        }

        if ($this->statusFilter === 'missing_check_out') {
            $query->whereNotNull('checkInTime')
                ->whereNull('checkOutTime');
        } elseif ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('employee', function ($eq) use ($search): void {
                    $eq->where('firstName', 'LIKE', $search)
                        ->orWhere('lastName', 'LIKE', $search)
                        ->orWhere('employeeCode', 'LIKE', $search)
                        ->orWhere('email', 'LIKE', $search);
                });
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        $table = (new HrmsAttendance)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->leftJoin('hrms_employees as att_emp_sort', 'att_emp_sort.id', '=', $table.'.employeeId')
                ->orderBy('att_emp_sort.lastName', $dir)
                ->orderBy('att_emp_sort.firstName', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'wing') {
            $query->leftJoin('hrms_employees as att_emp_d', 'att_emp_d.id', '=', $table.'.employeeId')
                ->leftJoin('hrms_org_wings as att_wing_sort', 'att_wing_sort.id', '=', 'att_emp_d.orgWingId')
                ->orderBy('att_wing_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['attendanceDate', 'status', 'totalHours', 'id'], true)) {
            $query->orderBy($table.'.'.$this->sortColumn, $dir);
        } else {
            $query->orderByDesc($table.'.attendanceDate')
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
            $this->sortDirection = in_array($column, ['attendanceDate', 'totalHours', 'id'], true) ? 'desc' : 'asc';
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
        $this->closeEmployeeDetail();
    }

    public function updatedEmployeeFilter(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedDateFrom(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateTo < $this->dateFrom) {
            $this->dateTo = $this->dateFrom;
        }
    }

    public function updatedDateTo(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateTo < $this->dateFrom) {
            $this->dateFrom = $this->dateTo;
        }
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->closeEmployeeDetail();
        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->employeeFilter = '';
        $this->statusFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function updatedImportFile(): void
    {
        if ($this->importFile === null) {
            return;
        }

        $this->importAttendance();
    }

    public function importAttendance(): void
    {
        abort_unless(HrmsAttendanceResource::canCreate(), 403);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'importFile.required' => 'Choose an Excel or CSV file to import.',
            'importFile.mimes' => 'The file must be .xlsx, .xls, or .csv.',
        ]);

        $result = new HrmsAttendanceImportResult;

        try {
            Excel::import(new HrmsAttendanceImport($result, (int) auth()->id()), $this->importFile);
        } catch (\Throwable $e) {
            $this->importFile = null;
            $this->alertType = 'error';
            $this->alertMessage = 'Import failed: '.$e->getMessage();

            return;
        }

        $this->importFile = null;

        $parts = [];
        if ($result->imported > 0) {
            $parts[] = $result->imported.' row(s) saved.';
        }
        if ($result->errors !== []) {
            $shown = array_slice($result->errors, 0, 8);
            $parts[] = 'Issues: '.implode(' ', $shown);
            if (count($result->errors) > 8) {
                $parts[] = '…and '.(count($result->errors) - 8).' more.';
            }
        }

        if ($result->imported === 0 && $result->errors === []) {
            $this->alertType = 'error';
            $this->alertMessage = 'No rows were imported.';

            return;
        }

        $this->alertType = $result->imported > 0 ? 'success' : 'error';
        $this->alertMessage = implode(' ', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        $canImport = $resource::canCreate();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Attendance',
            'boxTitle' => HrmsOrganogram::listBoxTitle($resource::getPluralModelLabel() ?? 'Attendance'),
            'createLabel' => 'Create manual entry',
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'canImportAttendance' => $canImport,
            'employeeFilterOptions' => HrmsEmployee::query()
                ->where('isActive', true)
                ->orderBy('lastName')
                ->orderBy('firstName')
                ->get(['id', 'firstName', 'lastName', 'employeeCode']),
        ];
    }
}
