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
use App\Jobs\ImportHrmsAttendanceSheetJob;
use App\Support\HrmsAttendanceImportQueue;
use App\Support\HrmsAttendanceImportStatus;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsOrganogram;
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

    public bool $importInBackground = false;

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

        $this->importInBackground = HrmsAttendanceImportStatus::isBusy((int) (auth()->id() ?? 0));
        $this->syncAttendanceExportFlag();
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
            $this->dispatch(
                'attendance-import-toast',
                type: 'error',
                message: collect($e->validator->errors()->all())->first() ?? __('Please choose a valid attendance file.'),
            );

            throw $e;
        }

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        if (HrmsAttendanceImportStatus::isBusy($userId)) {
            $this->dispatch(
                'attendance-import-toast',
                type: 'error',
                message: __('An attendance import is already running. Please wait for it to finish.'),
            );

            return;
        }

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

                return;
            }

            $this->importValidationErrors = [];

            $originalName = (string) $this->importFile->getClientOriginalName();

            HrmsAttendanceImportStatus::put($userId, [
                'status' => HrmsAttendanceImportStatus::QUEUED,
                'imported' => 0,
                'errors' => [],
                'message' => __('Attendance import is queued.'),
                'filename' => $originalName,
            ]);

            $job = new ImportHrmsAttendanceSheetJob($storedPath, $extension, $userId);
            $bytes = Storage::disk('local')->size($storedPath);
            if (is_int($bytes) && $bytes > 0 && $bytes <= 512 * 1024) {
                try {
                    $job->handle();
                } catch (\Throwable $e) {
                    report($e);
                    $job->failed($e);
                }
            } else {
                HrmsAttendanceImportQueue::dispatch($job);
            }
        } catch (\Throwable $e) {
            report($e);
            HrmsAttendanceImportStatus::forget($userId);
            $this->importFile = null;
            $this->dispatch('attendance-import-reset-file');
            $this->dispatch(
                'attendance-import-toast',
                type: 'error',
                message: __('Could not queue the import. Please try again.'),
            );

            return;
        }

        $this->importFile = null;
        $this->showImportModal = false;
        $this->dispatch('attendance-import-reset-file');

        if ($this->settleAttendanceImport($userId)) {
            return;
        }

        $this->importInBackground = true;
        $this->dispatch(
            'attendance-import-toast',
            type: 'success',
            message: __('Import started in the background. You can keep using this page; the list will refresh when it finishes.'),
        );
    }

    public function checkAttendanceImportStatus(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            $this->importInBackground = false;

            return;
        }

        $status = HrmsAttendanceImportStatus::get($userId);
        if ($status === null) {
            $this->importInBackground = false;

            return;
        }

        if (HrmsAttendanceImportStatus::isBusy($userId)) {
            if (($status['status'] ?? '') === HrmsAttendanceImportStatus::QUEUED) {
                HrmsAttendanceImportQueue::ensureWorker();
            }

            if ($this->settleAttendanceImport($userId)) {
                return;
            }

            $this->importInBackground = true;

            return;
        }

        $this->settleAttendanceImport($userId);
    }

    /**
     * Hide the running banner and show the result once the import is no longer queued or running.
     */
    protected function settleAttendanceImport(int $userId): bool
    {
        if (HrmsAttendanceImportStatus::isBusy($userId)) {
            return false;
        }

        $status = HrmsAttendanceImportStatus::get($userId);
        $this->importInBackground = false;

        if ($status === null) {
            return false;
        }

        $this->page = 1;
        HrmsAttendanceImportStatus::forget($userId);

        $type = ($status['status'] ?? '') === HrmsAttendanceImportStatus::DONE ? 'success' : 'error';
        $message = trim((string) ($status['message'] ?? ''));
        if ($message === '') {
            $message = $type === 'success'
                ? __('Attendance imported successfully.')
                : __('Import failed. Please download the sample template and try again.');
        }

        $this->dispatch('attendance-import-toast', type: $type, message: $message);

        return true;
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
