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
use App\Services\Hrms\HrmsAttendanceImportRunner;
use App\Support\Hrms;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsOrganogram;
use App\Support\HrmsRouting;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class ListHrmsAttendances extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsAttendanceReportTabs;
    use WithFileUploads;

    public const TAB_DAILY = self::ATTENDANCE_TAB_DAILY;

    public const TAB_MONTHLY = self::ATTENDANCE_TAB_MONTHLY;

    public const TAB_EMPLOYEE_WISE = self::ATTENDANCE_TAB_EMPLOYEE_WISE;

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

    /** True while a sync Excel/PDF export is generating (registration_sys pattern). */
    public bool $isExporting = false;

    /**
     * After the first paint, filter dropdowns are wire:ignore'd — skip rebuilding
     * huge option arrays on every filter click (same as Attendance Reports).
     */
    public bool $filterOptionsReady = false;

    /** @var mixed */
    public $importFile = null;

    public bool $showImportModal = false;

    /** @var list<string> */
    public array $importValidationErrors = [];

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
        // Admin-wide attendance UI is not for ESS — send them to own attendance.
        if (Hrms::isEssOnlyUser(auth()->user())) {
            $this->redirect(HrmsRouting::pageUrl(HrmsRouting::PAGE_MY_ATTENDANCE), navigate: true);

            return;
        }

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

        $this->filterOptionsReady = false;

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, HrmsAttendanceTabs::reportTabIds(), true)) {
            $this->setActiveTab($tab);
        } else {
            $this->attendanceViewTab = self::TAB_DAILY;
            $this->applyAttendanceReportTabDefaults();
        }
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
        if (in_array($this->attendanceViewTab, [self::TAB_DAILY, self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateFrom();
        }
    }

    public function updatedDateTo(): void
    {
        if (in_array($this->attendanceViewTab, [self::TAB_DAILY, self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)) {
            $this->updatedAttendanceDateTo();
        }
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->filterOptionsReady = false;
        $this->filtersUiKey++;
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
        $this->dispatchFiltersReset();
    }

    public function openImportModal(): void
    {
        abort_unless(HrmsAttendanceResource::canCreate(), 403);

        $this->resetErrorBag('importFile');
        $this->importFile = null;
        $this->importValidationErrors = [];
        $this->showImportModal = true;
        $this->dispatch('attendance-import-reset-file');
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importFile = null;
        $this->importValidationErrors = [];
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
        $this->importValidationErrors = [];
    }

    public function downloadAttendanceImportTemplate()
    {
        abort_unless(HrmsAttendanceResource::canCreate(), 403);

        $headers = HrmsAttendanceImport::ALL_HEADERS;
        $sampleStatus = HrmsAttendanceStatuses::names()[0] ?? 'Present';
        $rows = [
            ['Ali Khan', 'Assistant Director', 'Accreditation & Certification', '06/08/2026', '09:00 AM', '05:00 PM', $sampleStatus],
            ['Sara Ahmed', 'Deputy Director', 'Accreditation & Certification', '06/08/2026', '09:15', '17:00', 'Late'],
        ];

        $filename = 'attendance-import-template.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // Help Excel on Windows recognize UTF-8 CSV.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importAttendance(): void
    {
        abort_unless(HrmsAttendanceResource::canCreate(), 403);

        try {
            $this->validate([
                'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:3072'],
            ], [
                'importFile.required' => __('Choose an Excel or CSV file to import. Download the sample template if you need the correct format.'),
                'importFile.mimes' => __('Unsupported file type. Upload a .xlsx, .xls, or .csv file using the sample template.'),
                'importFile.max' => __('The file must not be larger than 3 MB.'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->flashAttendanceImportAlert(
                'error',
                collect($e->validator->errors()->all())->first() ?? __('Please choose a valid attendance file.'),
            );

            throw $e;
        }

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $storedPath = null;
        $this->isExporting = true;

        try {
            $path = $this->importFile->getRealPath();
            if (! is_string($path) || $path === '' || ! is_readable($path)) {
                throw new \RuntimeException(__('The uploaded file could not be read. Please try again.'));
            }

            $extension = strtolower((string) $this->importFile->getClientOriginalExtension());
            if ($extension === '') {
                $extension = strtolower((string) pathinfo((string) $this->importFile->getClientOriginalName(), PATHINFO_EXTENSION));
            }
            $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'xlsx';

            $storedPath = $this->importFile->storeAs(
                'hrms-attendance-imports',
                (string) Str::uuid().'.'.$extension,
                'local'
            );
            if (! is_string($storedPath) || $storedPath === '') {
                throw new \RuntimeException(__('The uploaded file could not be stored. Please try again.'));
            }

            $absolutePath = Storage::disk('local')->path($storedPath);
            $validation = new HrmsAttendanceImportResult;
            (new HrmsAttendanceImport($validation, null))->validateFromFile($absolutePath, $extension);

            if ($validation->errors !== []) {
                Storage::disk('local')->delete($storedPath);
                $this->importValidationErrors = $validation->errors;
                $this->isExporting = false;

                return;
            }

            $this->importValidationErrors = [];

            $outcome = app(HrmsAttendanceImportRunner::class)->run($storedPath, $extension, $userId);
            $storedPath = null;
        } catch (\Throwable $e) {
            report($e);
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('local')->delete($storedPath);
            }
            $this->importFile = null;
            $this->isExporting = false;
            $this->dispatch('attendance-import-reset-file');
            $this->flashAttendanceImportAlert('error', __('Could not import the file. Please try again.'));

            return;
        }

        $this->importFile = null;
        $this->showImportModal = false;
        $this->isExporting = false;
        $this->dispatch('attendance-import-reset-file');
        $this->page = 1;

        $this->flashAttendanceImportAlert(
            ($outcome['ok'] ?? false) ? 'success' : 'error',
            (string) ($outcome['message'] ?? __('Import failed. Please download the sample template and try again.')),
        );
    }

    protected function flashAttendanceImportAlert(string $type, string $message): void
    {
        $this->alertType = $type === 'error' ? 'error' : ($type === 'warning' ? 'warning' : ($type === 'info' ? 'info' : 'success'));
        $this->alertMessage = $message;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $isEmployeeWise = $this->attendanceViewTab === self::TAB_EMPLOYEE_WISE;
        $loadFilterOptions = ! $this->filterOptionsReady;

        $data = [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Attendance',
            'boxTitle' => HrmsOrganogram::listBoxTitle(__('Attendance')),
            'createLabel' => __('Create Manual Entry'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'canImportAttendance' => $resource::canCreate(),
            'showActionsColumn' => Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update'),
            'filtersUiKey' => $this->filtersUiKey,
            // Only hydrate dropdown catalogs when the filter shell remounts (tab / reset).
            'statusOptions' => $loadFilterOptions ? $this->dailyAttendanceStatusFilterOptionsForList() : [],
            'employeeOptions' => ($loadFilterOptions && $isEmployeeWise) ? $this->employeeFilterOptionsForList() : [],
            'designationOptions' => $loadFilterOptions ? $this->designationFilterOptionsForList() : [],
            'wingOptions' => $loadFilterOptions ? $this->wingFilterOptionsForList() : [],
            'showFiltersReset' => $this->hasAttendanceReportFiltersActive(),
            'reportPeriod' => in_array($this->attendanceViewTab, [self::TAB_MONTHLY, self::TAB_EMPLOYEE_WISE], true)
                ? $this->resolvedMonthlyReportPeriod()
                : null,
        ];

        if ($loadFilterOptions) {
            $this->filterOptionsReady = true;
        }

        return $data;
    }
}
