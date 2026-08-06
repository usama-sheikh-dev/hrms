<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Concerns\ManagesHrmsAttendanceReportTabs;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Imports\HrmsAttendanceImport;
use App\Imports\HrmsAttendanceImportResult;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class ListHrmsAttendances extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsAttendanceReportTabs;
    use WithFileUploads;

    public const TAB_DAILY = self::ATTENDANCE_TAB_DAILY;

    public const TAB_MONTHLY = self::ATTENDANCE_TAB_MONTHLY;

    protected static string $resource = HrmsAttendanceResource::class;

    protected string $view = 'filament.resources.hrms.attendances.list-hrms-attendances';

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

    public bool $showImportModal = false;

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

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, HrmsAttendanceTabs::reportTabIds(), true)) {
            $this->setActiveTab($tab);
        } else {
            $this->attendanceViewTab = self::TAB_DAILY;
            $this->applyAttendanceReportTabDefaults();
        }
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, HrmsAttendanceTabs::reportTabIds(), true)) {
            return;
        }

        $this->attendanceViewTab = $tab;
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
    }

    public function openEmployeeDetail(int $employeeId): void
    {
        abort_unless(HrmsAttendanceResource::canViewAny(), 403);

        $this->detailEmployeeId = $employeeId;
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['attendanceDate', 'checkInTime', 'checkOutTime'], true) ? 'desc' : 'asc';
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

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedDateFrom(): void
    {
        if ($this->attendanceViewTab === self::TAB_MONTHLY) {
            $this->updatedAttendanceDateFrom();
        }
    }

    public function updatedDateTo(): void
    {
        if ($this->attendanceViewTab === self::TAB_MONTHLY) {
            $this->updatedAttendanceDateTo();
        }
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
        $this->dispatchFiltersReset();
    }

    public function openImportModal(): void
    {
        abort_unless(HrmsAttendanceResource::canCreate(), 403);

        $this->resetErrorBag('importFile');
        $this->importFile = null;
        $this->showImportModal = true;
        $this->dispatch('attendance-import-reset-file');
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importFile = null;
        $this->resetErrorBag('importFile');
        $this->dispatch('attendance-import-reset-file');
    }

    public function updatedImportFile(): void
    {
        // File is chosen in the import modal; wait for explicit Import click.
        if ($this->importFile === null) {
            return;
        }

        $this->resetErrorBag('importFile');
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
            Excel::import(new HrmsAttendanceImport($result, auth()->id() ? (int) auth()->id() : null), $this->importFile);
        } catch (\Throwable $e) {
            $this->importFile = null;
            $this->dispatch('attendance-import-reset-file');
            $this->dispatch('attendance-import-toast', type: 'error', message: __('Import failed: :error', ['error' => $e->getMessage()]));

            return;
        }

        $this->importFile = null;
        $this->dispatch('attendance-import-reset-file');
        $this->page = 1;
        $this->showImportModal = false;

        if ($result->imported === 0 && $result->errors === []) {
            $this->dispatch('attendance-import-toast', type: 'error', message: __('No rows were imported.'));

            return;
        }

        if ($result->imported > 0) {
            $this->alertType = '';
            $this->alertMessage = '';
            $message = $result->errors === []
                ? __('Attendance imported successfully.')
                : __('Attendance imported successfully. :count row(s) saved with some issues.', ['count' => $result->imported]);
            $this->dispatch('attendance-import-toast', type: 'success', message: $message);

            return;
        }

        $shown = array_slice($result->errors, 0, 3);
        $this->dispatch(
            'attendance-import-toast',
            type: 'error',
            message: __('Import failed. :issues', ['issues' => implode(' ', $shown)]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Attendance',
            'boxTitle' => HrmsOrganogram::listBoxTitle(__('Attendance')),
            'createLabel' => 'Create manual entry',
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'canImportAttendance' => $resource::canCreate(),
            'statusOptions' => $this->dailyAttendanceStatusFilterOptionsForList(),
            'showFiltersReset' => $this->hasAttendanceReportFiltersActive(),
            'reportPeriod' => $this->attendanceViewTab === self::TAB_MONTHLY
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];
    }
}
