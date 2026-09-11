<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Jobs\ExportHrmsAttendanceSheetJob;
use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceExportService;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\Hrms;
use App\Support\HrmsAttendanceExportStatus;
use App\Support\HrmsAttendanceQueue;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;

trait ManagesHrmsAttendanceReportTabs
{
    public const ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m). */
    public string $calendarMonth = '';

    /** Synced to ?tab= for deep links (registration_sys applications pattern). */
    #[Url(as: 'tab', history: true, except: HrmsAttendanceTabs::DAILY)]
    public string $attendanceViewTab = HrmsAttendanceTabs::DAILY;

    public ?int $detailEmployeeId = null;

    public bool $exportInBackground = false;

    public bool $exportReady = false;

    public bool $exportFailed = false;

    public bool $exportCompleted = false;

    public string $exportStatusMessage = '';

    /** Stream typical sheets in the HTTP request; queue only very large ones. */
    private const ATTENDANCE_SYNC_EXPORT_MAX_ROWS = 8000;

    /**
     * @return list<string>
     */
    protected function attendanceReportTabIds(): array
    {
        return [
            self::ATTENDANCE_TAB_DAILY,
            self::ATTENDANCE_TAB_MONTHLY,
        ];
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, $this->attendanceReportTabIds(), true)) {
            return;
        }

        $this->attendanceViewTab = $tab;
        $this->closeEmployeeDetail();
        $this->resetAttendanceReportTabFilters();
    }

    /**
     * @return array{from: string, to: string, effectiveFrom: string, effectiveTo: string, workingDays: int}
     */
    public function resolvedMonthlyReportPeriod(): array
    {
        $service = app(HrmsAttendanceReportService::class);
        $today = now()->format('Y-m-d');

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        $hasMonth = is_string($this->calendarMonth) && preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth) === 1;

        if ($hasMonth && ($from === null || $to === null)) {
            $month = \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth);
            $from ??= $month->copy()->startOfMonth()->format('Y-m-d');
            $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
            $to ??= ($monthEnd > $today ? $today : $monthEnd);
        }

        // Partial range: fill the missing bound without inventing a full current-month default.
        if ($from !== null && $to === null) {
            $to = $today;
        }
        if ($to !== null && $from === null) {
            $from = $to;
        }

        if ($from === null || $to === null) {
            $from = $today;
            $to = $today;
        }

        if ($from > $today) {
            $from = $today;
        }
        if ($to > $today) {
            $to = $today;
        }
        if ($from > $to) {
            $from = $to;
        }

        $bounds = $this->effectivePeriodBounds($from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'effectiveFrom' => $bounds['from'],
            'effectiveTo' => $bounds['to'],
            'workingDays' => $service->countWeekdaysInRange($bounds['from'], $bounds['to']),
        ];
    }

    protected function hasMonthlyPeriodSelected(): bool
    {
        return $this->resolveAttendanceFilterDateYmd($this->dateFrom) !== null
            || $this->resolveAttendanceFilterDateYmd($this->dateTo) !== null
            || (is_string($this->calendarMonth) && preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth) === 1);
    }

    /**
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int}
     */
    public function summarizeEmployeeAttendance(HrmsEmployee $employee, int $workingDays): array
    {
        return app(HrmsAttendanceReportService::class)->summarizeEmployee(
            $workingDays,
            (int) ($employee->presentDaysCount ?? 0),
            (int) ($employee->onLeaveDaysCount ?? 0),
        );
    }

    /**
     * @return array{from: string, to: string}
     */
    protected function effectivePeriodBounds(string $from, string $to): array
    {
        $today = now()->format('Y-m-d');
        $effectiveTo = $to > $today ? $today : $to;
        $effectiveFrom = $from > $effectiveTo ? $effectiveTo : $from;

        return [
            'from' => $effectiveFrom,
            'to' => $effectiveTo,
        ];
    }

    public function monthlyReportPeriodLabel(): string
    {
        $period = $this->resolvedMonthlyReportPeriod();

        try {
            $from = \Carbon\Carbon::parse($period['effectiveFrom'])->format('M j, Y');
            $to = \Carbon\Carbon::parse($period['effectiveTo'])->format('M j, Y');

            return $from === $to ? $from : "{$from} — {$to}";
        } catch (\Throwable) {
            return $period['effectiveFrom'].' — '.$period['effectiveTo'];
        }
    }

    /**
     * @return LengthAwarePaginator<int, HrmsAttendance>
     */
    public function getDailyRecords(): LengthAwarePaginator
    {
        $query = $this->applyDailyTabFilters(HrmsAttendance::query()->with([
            'attendanceType',
            'employee.designation:id,name',
            'employee.orgWing:id,name',
            'employee.orgSection:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,name',
        ]));

        $this->applySheetAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    /**
     * @return LengthAwarePaginator<int, HrmsAttendance>
     */
    public function getMonthlyRecords(): LengthAwarePaginator
    {
        $query = $this->applyMonthlyTabFilters(HrmsAttendance::query()->with([
            'attendanceType',
            'employee.designation:id,name',
            'employee.orgWing:id,name',
            'employee.orgSection:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,name',
        ]));

        $this->applySheetAttendanceSort($query);

        return $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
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

        $period = $this->resolvedMonthlyReportPeriod();

        return app(HrmsAttendanceReportService::class)->dayRecordsForEmployee(
            $this->detailEmployeeId,
            $period['effectiveFrom'],
            $period['effectiveTo'],
        );
    }

    public function exportCsv(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        if (HrmsAttendanceExportStatus::isBusy($userId)) {
            $this->flashAttendanceExportToast(
                'error',
                __('An attendance export is already running. Please wait for it to finish.'),
            );

            return;
        }

        $this->exportFailed = false;
        $this->exportCompleted = false;
        $this->exportStatusMessage = '';
        HrmsAttendanceExportStatus::forget($userId);

        $filters = $this->attendanceExportFilters();
        $exporter = app(HrmsAttendanceExportService::class);
        $filename = $exporter->filename($filters);
        $rowCount = $exporter->query($filters)->count();

        if ($rowCount <= self::ATTENDANCE_SYNC_EXPORT_MAX_ROWS) {
            $this->finishAttendanceExcelNow($exporter, $filters, $filename, $userId);

            return;
        }

        $this->queueAttendanceExcel($userId, $filters, $filename, $rowCount);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function finishAttendanceExcelNow(
        HrmsAttendanceExportService $exporter,
        array $filters,
        string $filename,
        int $userId,
    ): void {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $storedPath = 'hrms-attendance-exports/'.$userId.'-sync-'.uniqid('', true).'.xlsx';
        $absolutePath = Storage::disk('local')->path($storedPath);

        try {
            $rows = $exporter->writeXlsx($absolutePath, $filters);
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            $this->exportFailed = true;
            $this->exportCompleted = false;
            $this->exportStatusMessage = __('Attendance export failed. Please try again.');
            $this->flashAttendanceExportToast('error', $this->exportStatusMessage);

            return;
        }

        $message = $rows === 0
            ? __('No attendance rows matched the current filters.')
            : __('Attendance export completed. :count row(s) included.', ['count' => $rows]);

        $this->startAttendanceFileDownload(
            $storedPath,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_XLSX,
            $message,
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function queueAttendanceExcel(
        int $userId,
        array $filters,
        string $filename,
        int $rowCount,
    ): void {
        $storedPath = 'hrms-attendance-exports/'.$userId.'-'.uniqid('', true).'.xlsx';

        HrmsAttendanceExportStatus::put($userId, [
            'status' => HrmsAttendanceExportStatus::QUEUED,
            'message' => __('Attendance export is queued (:count rows).', ['count' => $rowCount]),
            'filename' => $filename,
            'path' => $storedPath,
            'rows' => 0,
        ]);

        dispatch(new ExportHrmsAttendanceSheetJob($userId, $filters, $storedPath, $filename));
        HrmsAttendanceQueue::ensureWorker();

        $this->exportInBackground = true;
        $this->exportReady = false;
        $this->exportFailed = false;
        $this->exportCompleted = false;
        $this->exportStatusMessage = __('Attendance export is queued (:count rows).', ['count' => $rowCount]);
        $this->flashAttendanceExportToast(
            'success',
            __('Large export started. Progress is shown above; the file will download automatically when it is ready.'),
        );
    }

    public function exportPdf(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $this->exportCompleted = false;
        $this->exportFailed = false;

        $filters = $this->attendanceExportFilters();
        $exporter = app(HrmsAttendanceExportService::class);
        $payload = $exporter->documentPayload($filters);
        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            [
                'title' => $exporter->documentTitle($filters),
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'headers' => $payload['headers'],
                'rows' => $payload['rows'],
                'mode' => 'pdf',
                'emptyMessage' => __('No attendance records for the selected filters.'),
            ],
        )->setPaper('a4', 'landscape');

        $filename = $exporter->documentFilename($filters, 'pdf');
        $storedPath = 'hrms-attendance-exports/'.$userId.'-sync-'.uniqid('', true).'.pdf';
        $absolutePath = Storage::disk('local')->path($storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            file_put_contents($absolutePath, $pdf->output());
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            $this->exportFailed = true;
            $this->exportStatusMessage = __('Attendance export failed. Please try again.');
            $this->flashAttendanceExportToast('error', $this->exportStatusMessage);

            return;
        }

        $rowCount = count($payload['rows']);
        $message = $rowCount === 0
            ? __('No attendance rows matched the current filters.')
            : __('PDF export completed. :count row(s) included.', ['count' => $rowCount]);

        $this->startAttendanceFileDownload(
            $storedPath,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_PDF,
            $message,
        );
    }

    public function printReport(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $filters = $this->attendanceExportFilters();
        $exporter = app(HrmsAttendanceExportService::class);
        $payload = $exporter->documentPayload($filters);
        $filename = $exporter->documentFilename($filters, 'html');
        $storedPath = 'hrms-attendance-exports/'.$userId.'-print-'.uniqid('', true).'.html';
        $absolutePath = Storage::disk('local')->path($storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                [
                    'title' => $exporter->documentTitle($filters),
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'headers' => $payload['headers'],
                    'rows' => $payload['rows'],
                    'mode' => 'print',
                    'emptyMessage' => __('No attendance records for the selected filters.'),
                ],
            )->render();
            file_put_contents($absolutePath, $html);
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            Notification::make()
                ->title(__('Unable to prepare the print view. Please try again.'))
                ->danger()
                ->send();

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsAttendanceExportStatus::putDownload(
            $userId,
            $token,
            $storedPath,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_PRINT,
        );

        $url = route('hrms.attendance.export.download', ['token' => $token]);
        $this->js('window.open('.json_encode($url).', "_blank", "noopener")');
    }

    public function checkAttendanceExportStatus(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            $this->exportInBackground = false;
            $this->exportReady = false;
            $this->exportFailed = false;
            $this->exportStatusMessage = '';

            return;
        }

        $status = HrmsAttendanceExportStatus::get($userId);
        if ($status === null) {
            $this->exportInBackground = false;
            $this->exportReady = false;
            if (! $this->exportFailed) {
                $this->exportStatusMessage = '';
            }

            return;
        }

        $this->exportStatusMessage = (string) ($status['message'] ?? $this->exportStatusMessage);

        if (HrmsAttendanceExportStatus::isBusy($userId)) {
            $this->exportInBackground = true;
            $this->exportReady = false;
            $this->exportFailed = false;
            if (($status['status'] ?? '') === HrmsAttendanceExportStatus::QUEUED) {
                HrmsAttendanceQueue::ensureWorker();
            }

            return;
        }

        $this->exportInBackground = false;

        if (($status['status'] ?? '') === HrmsAttendanceExportStatus::DONE) {
            $alreadyReady = $this->exportReady;
            $this->exportReady = true;
            $this->exportFailed = false;
            if (! $alreadyReady) {
                $this->downloadAttendanceExport();
            }

            return;
        }

        $alreadyFailed = $this->exportFailed;
        $this->exportReady = false;
        $this->exportFailed = true;
        $this->exportStatusMessage = (string) ($status['message'] ?? __('Attendance export failed. Please try again.'));
        if (! $alreadyFailed) {
            $this->flashAttendanceExportToast('error', $this->exportStatusMessage);
        }
    }

    public function dismissAttendanceExportFailure(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId > 0) {
            HrmsAttendanceExportStatus::forget($userId);
        }
        $this->exportFailed = false;
        $this->exportCompleted = false;
        $this->exportStatusMessage = '';
        $this->exportReady = false;
        $this->exportInBackground = false;
    }

    public function dismissAttendanceExportCompletion(): void
    {
        $this->exportCompleted = false;
        if (! $this->exportReady && ! $this->exportFailed) {
            $this->exportStatusMessage = '';
        }
    }

    public function downloadAttendanceExport(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        $status = HrmsAttendanceExportStatus::get($userId);
        if ($status === null || ($status['status'] ?? '') !== HrmsAttendanceExportStatus::DONE) {
            $this->flashAttendanceExportToast(
                'error',
                __('The export file is not ready yet. Please wait and try again.'),
            );

            return;
        }

        $relative = (string) ($status['path'] ?? '');
        $filename = (string) ($status['filename'] ?? 'attendance-records.xlsx');
        $message = (string) ($status['message'] ?? __('Attendance export completed. Your download should start automatically.'));

        $this->startAttendanceFileDownload(
            $relative,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_XLSX,
            $message,
        );
    }

    protected function startAttendanceFileDownload(
        string $relative,
        string $filename,
        string $format,
        string $message,
    ): void {
        $userId = (int) (auth()->id() ?? 0);
        $absolute = $relative !== '' ? Storage::disk('local')->path($relative) : '';

        if ($userId <= 0 || $absolute === '' || ! is_file($absolute)) {
            HrmsAttendanceExportStatus::forget($userId);
            $this->exportReady = false;
            $this->exportFailed = true;
            $this->exportCompleted = false;
            $this->exportStatusMessage = __('The export file could not be found. Please export again.');
            $this->flashAttendanceExportToast('error', $this->exportStatusMessage);

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsAttendanceExportStatus::putDownload($userId, $token, $relative, $filename, $format);
        HrmsAttendanceExportStatus::forget($userId);

        $this->exportInBackground = false;
        $this->exportReady = false;
        $this->exportFailed = false;
        $this->exportCompleted = true;
        $this->exportStatusMessage = $message;
        $this->flashAttendanceExportToast('success', $message);

        $url = route('hrms.attendance.export.download', ['token' => $token]);
        $this->js('(() => { const link = document.createElement("a"); link.href = '.json_encode($url).'; link.rel = "noopener"; document.body.appendChild(link); link.click(); link.remove(); })()');
    }

    protected function flashAttendanceExportToast(string $type, string $message): void
    {
        $this->dispatch('attendance-import-toast', type: $type, message: $message);

        $notification = Notification::make()->title($message);
        if ($type === 'error') {
            $notification->danger();
        } else {
            $notification->success();
        }
        $notification->send();

        $payload = json_encode(
            ['type' => $type, 'message' => $message],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        $this->js('window.dispatchEvent(new CustomEvent("attendance-import-toast", { detail: '.$payload.' }))');
    }

    /**
     * @return array<string, string>
     */
    protected function attendanceExportFilters(): array
    {
        return [
            'tab' => (string) ($this->attendanceViewTab ?? HrmsAttendanceTabs::DAILY),
            'reportDay' => (string) ($this->reportDay ?? ''),
            'calendarMonth' => (string) ($this->calendarMonth ?? ''),
            'dateFrom' => (string) ($this->dateFrom ?? ''),
            'dateTo' => (string) ($this->dateTo ?? ''),
            'statusFilter' => (string) ($this->statusFilter ?? ''),
            'employeeFilter' => (string) ($this->employeeFilter ?? ''),
            'tableSearch' => (string) ($this->tableSearch ?? ''),
        ];
    }

    protected function syncAttendanceExportFlag(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        $status = $userId > 0 ? HrmsAttendanceExportStatus::get($userId) : null;
        $state = (string) ($status['status'] ?? '');
        $this->exportInBackground = in_array($state, [HrmsAttendanceExportStatus::QUEUED, HrmsAttendanceExportStatus::RUNNING], true);
        $this->exportReady = $state === HrmsAttendanceExportStatus::DONE;
        $this->exportFailed = $state === HrmsAttendanceExportStatus::FAILED;
        $this->exportStatusMessage = (string) ($status['message'] ?? '');
    }

    public function hydrateManagesHrmsAttendanceReportTabs(): void
    {
        $this->syncAttendanceExportFlag();
    }

    public function updatedReportDay(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null && $day > $todayYmd) {
            $this->reportDay = now()->format('d-m-Y');
        }

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedCalendarMonth(): void
    {
        $current = now()->format('Y-m');
        $today = now()->copy();

        // Allow empty month (no auto-select). Only sync From/To when a valid month is chosen.
        if ($this->calendarMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $this->calendarMonth)) {
            $this->calendarMonth = '';
            $this->page = 1;
            $this->closeEmployeeDetail();

            return;
        }

        if ($this->calendarMonth > $current) {
            $this->calendarMonth = $current;
        }

        $month = \Carbon\Carbon::createFromFormat('Y-m', $this->calendarMonth);
        $this->dateFrom = $month->copy()->startOfMonth()->format('d-m-Y');
        $monthEnd = $month->copy()->endOfMonth();
        $this->dateTo = $monthEnd->gt($today) ? $today->format('d-m-Y') : $monthEnd->format('d-m-Y');

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    protected function syncCalendarMonthFromDateFrom(): void
    {
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $this->calendarMonth = substr($from, 0, 7);
        }
    }

    public function updatedAttendanceDateFrom(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $from > $todayYmd) {
            $this->dateFrom = now()->format('d-m-Y');
            $from = $todayYmd;
        }

        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateTo = $this->dateFrom;
        }

        $this->syncCalendarMonthFromDateFrom();

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    public function updatedAttendanceDateTo(): void
    {
        $todayYmd = now()->format('Y-m-d');
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);
        if ($to !== null && $to > $todayYmd) {
            $this->dateTo = now()->format('d-m-Y');
            $to = $todayYmd;
        }

        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        if ($from !== null && $to !== null && $to < $from) {
            $this->dateFrom = $this->dateTo;
        }

        $this->syncCalendarMonthFromDateFrom();

        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function dailyAttendanceStatusFilterOptionsForList(): array
    {
        return HrmsAttendanceStatuses::filterOptions(includeAll: true);
    }

    protected function hasAttendanceReportFiltersActive(): bool
    {
        return match ($this->attendanceViewTab) {
            self::ATTENDANCE_TAB_DAILY => $this->hasDailyFiltersActive(),
            self::ATTENDANCE_TAB_MONTHLY => $this->hasMonthlyFiltersActive(),
            default => false,
        };
    }

    protected function hasDailyFiltersActive(): bool
    {
        return filled($this->reportDay)
            || filled($this->statusFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function hasMonthlyFiltersActive(): bool
    {
        return filled($this->calendarMonth)
            || filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->statusFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function resetAttendanceReportTabFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeFilter = '';
        $this->reportDay = '';
        $this->calendarMonth = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;

        $this->applyAttendanceReportTabDefaults();
    }

    protected function applyAttendanceReportTabDefaults(): void
    {
        if ($this->attendanceViewTab === self::ATTENDANCE_TAB_DAILY) {
            // Daily date filter starts empty — no default day selected.
            $this->reportDay = '';
        } elseif ($this->attendanceViewTab === self::ATTENDANCE_TAB_MONTHLY) {
            // Monthly From / To / Month start empty — no auto-selected dates.
            $this->calendarMonth = '';
            $this->dateFrom = '';
            $this->dateTo = '';
        }
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyDailyTabFilters(Builder $query): Builder
    {
        $today = now()->format('Y-m-d');
        $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
        if ($day !== null) {
            if ($day > $today) {
                $day = $today;
            }
            $query->whereDate('attendanceDate', $day);
        }

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);

        return $query;
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyMonthlyTabFilters(Builder $query): Builder
    {
        if ($this->hasMonthlyPeriodSelected()) {
            $period = $this->resolvedMonthlyReportPeriod();

            $query->whereDate('attendanceDate', '>=', $period['effectiveFrom'])
                ->whereDate('attendanceDate', '<=', $period['effectiveTo']);
        }

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceEmployeeSearchFilter($query);

        return $query;
    }

    /**
     * Attendance Daily / Monthly (and exports): same visibility as Admin.
     * AD-II owns this module for the whole workforce — do not filter by
     * employment-type ownership or manager hierarchy.
     *
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyAttendanceHierarchyScope(Builder $query): void
    {
        // Unrestricted on purpose (Admin-equivalent for Attendance).
    }

    protected function applyAttendanceEmployeeSearchFilter(Builder $query): void
    {
        if ($this->tableSearch === '') {
            return;
        }

        $search = '%'.$this->tableSearch.'%';
        $query->where(function (Builder $q) use ($search): void {
            $q->where('employeeName', 'LIKE', $search)
                ->orWhere('employeeTitle', 'LIKE', $search)
                ->orWhere('wing', 'LIKE', $search)
                ->orWhereHas('employee', function (Builder $employeeQuery) use ($search): void {
                    $employeeQuery->where('fullName', 'LIKE', $search)
                        ->orWhere('employeeCode', 'LIKE', $search)
                        ->orWhere('email', 'LIKE', $search);
                });
        });
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applySheetAttendanceSort(Builder $query): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $column = $this->sortColumn;

        if ($column === 'employee') {
            $query->orderBy('employeeName', $dir);
        } elseif ($column === 'title') {
            $query->orderBy('employeeTitle', $dir);
        } elseif ($column === 'wing') {
            $query->orderBy('wing', $dir);
        } elseif ($column === 'status') {
            $query->orderBy('attendanceTypeId', $dir);
        } elseif ($column && in_array($column, ['attendanceDate', 'checkInTime', 'checkOutTime'], true)) {
            $query->orderBy($column, $dir);
        } else {
            $query->orderByDesc('attendanceDate')->orderBy('employeeName');
        }
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmployeeSummaryFilters(Builder $query, string $dateFrom, string $dateTo): Builder
    {
        // Attendance summaries are not limited by AD employment-type ownership.

        if ($this->employeeFilter !== '') {
            $query->where('id', (int) $this->employeeFilter);
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('fullName', 'LIKE', $search)
                    ->orWhere('employeeCode', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search);
            });
        }

        return $query;
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    protected function applyEmployeeSummarySort(Builder $query, int $workingDays): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->orderBy($table.'.fullName', $dir);
        } elseif ($this->sortColumn === 'presentDays') {
            $query->orderBy('presentDaysCount', $dir);
        } elseif ($this->sortColumn === 'absentDays') {
            $query->orderByRaw(
                '('.$workingDays.' - COALESCE(presentDaysCount, 0) - COALESCE(onLeaveDaysCount, 0)) '.$dir
            );
        } else {
            $query->orderBy($table.'.fullName');
        }
    }
}
