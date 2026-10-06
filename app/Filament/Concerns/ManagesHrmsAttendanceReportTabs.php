<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceExportService;
use App\Services\Hrms\HrmsAttendanceReportService;
use App\Support\Hrms;
use App\Support\HrmsAttendanceExportStatus;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsReportPrintBrowser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;

trait ManagesHrmsAttendanceReportTabs
{
    public const ATTENDANCE_TAB_DAILY = HrmsAttendanceTabs::DAILY;

    public const ATTENDANCE_TAB_MONTHLY = HrmsAttendanceTabs::MONTHLY;

    public const ATTENDANCE_TAB_EMPLOYEE_WISE = HrmsAttendanceTabs::EMPLOYEE_WISE;

    /** Daily tab: single day (Y-m-d). */
    public string $reportDay = '';

    /** Monthly tab: calendar month (Y-m). */
    public string $calendarMonth = '';

    /** Synced to ?tab= for deep links (registration_sys applications pattern). */
    #[Url(as: 'tab', history: true, except: HrmsAttendanceTabs::DAILY)]
    public string $attendanceViewTab = HrmsAttendanceTabs::DAILY;

    /** Bumped on tab change / reset so filter Alpine dropdowns remount with empty labels. */
    public int $filtersUiKey = 0;

    public ?int $detailEmployeeId = null;

    /**
     * @return list<string>
     */
    protected function attendanceReportTabIds(): array
    {
        return [
            self::ATTENDANCE_TAB_DAILY,
            self::ATTENDANCE_TAB_MONTHLY,
            self::ATTENDANCE_TAB_EMPLOYEE_WISE,
        ];
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, $this->attendanceReportTabIds(), true)) {
            return;
        }

        if ($this->attendanceViewTab === $tab) {
            return;
        }

        $this->attendanceViewTab = $tab;
        if (property_exists($this, 'filterOptionsReady')) {
            $this->filterOptionsReady = false;
        }
        $this->filtersUiKey++;
        $this->closeEmployeeDetail();
        $this->attendanceDesignationOptionsCache = null;
        $this->attendanceWingOptionsCache = null;
        $this->resetAttendanceReportTabFilters();

        if (method_exists($this, 'dispatchFiltersReset')) {
            $this->dispatchFiltersReset();
        }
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
     * @return array{workingDays: int, presentDays: int, onLeaveDays: int, absentDays: int, attendancePercent: float}
     */
    public function summarizeEmployeeAttendance(HrmsEmployee $employee, int $workingDays = 0): array
    {
        return app(HrmsAttendanceReportService::class)->summarizeEmployee(
            (int) ($employee->totalDaysCount ?? $workingDays),
            (int) ($employee->presentDaysCount ?? 0),
            (int) ($employee->absentDaysCount ?? 0),
            (int) ($employee->onLeaveDaysCount ?? 0),
        );
    }

    /**
     * Prefill calendar month + From/To for the current month (capped at today).
     */
    protected function applyCurrentMonthPeriodDefaults(): void
    {
        $today = now()->copy();
        $this->calendarMonth = $today->format('Y-m');
        $this->dateFrom = $today->copy()->startOfMonth()->format('d-m-Y');
        $monthEnd = $today->copy()->endOfMonth();
        $this->dateTo = $monthEnd->gt($today) ? $today->format('d-m-Y') : $monthEnd->format('d-m-Y');
    }

    /**
     * Unique employees who have stored attendance rows (any status).
     * Optional month/date filters narrow which DB rows are counted.
     *
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getEmployeeWiseRecords(): LengthAwarePaginator
    {
        $dateFrom = null;
        $dateTo = null;
        if ($this->hasMonthlyPeriodSelected()) {
            $period = $this->resolvedMonthlyReportPeriod();
            $dateFrom = $period['effectiveFrom'];
            $dateTo = $period['effectiveTo'];
        }
        // Empty dates: do not invent a period — list anyone with stored attendance rows.

        $query = app(HrmsAttendanceReportService::class)
            ->employeeSummaryQuery($dateFrom, $dateTo)
            ->with([
                'designation:id,name',
                'orgWing:id,departmentId',
                'orgWing.department:id,name',
            ]);

        $this->applyEmployeeSummaryFilters($query, (string) ($dateFrom ?? ''), (string) ($dateTo ?? ''));
        $this->applyEmployeeSummarySort($query, 0);

        /** @var LengthAwarePaginator<int, HrmsEmployee> $paginator */
        $paginator = $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);

        return $paginator->through(function (HrmsEmployee $employee): HrmsEmployee {
            $employee->setAttribute(
                'attendanceSummary',
                $this->summarizeEmployeeAttendance($employee),
            );

            return $employee;
        });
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
            'attendanceType:id,name,code',
            'employee:id,fullName,employeeCode,designationId,orgWingId,orgSectionId,orgRegionalOfficeId,orgSubOfficeId,orgHeadId',
            'employee.designation:id,name',
            'employee.orgWing:id,departmentId',
            'employee.orgWing.department:id,name',
            'employee.orgSection:id,departmentId',
            'employee.orgSection.department:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,departmentId',
            'employee.orgHead.department:id,name',
            'employee.currentPosting',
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
            'attendanceType:id,name,code',
            'employee:id,fullName,employeeCode,designationId,orgWingId,orgSectionId,orgRegionalOfficeId,orgSubOfficeId,orgHeadId',
            'employee.designation:id,name',
            'employee.orgWing:id,departmentId',
            'employee.orgWing.department:id,name',
            'employee.orgSection:id,departmentId',
            'employee.orgSection.department:id,name',
            'employee.orgRegionalOffice:id,name',
            'employee.orgSubOffice:id,name',
            'employee.orgHead:id,departmentId',
            'employee.orgHead.department:id,name',
            'employee.currentPosting',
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

        $this->alertType = '';
        $this->alertMessage = '';
        $this->isExporting = true;

        $filters = $this->attendanceExportFilters();
        $exporter = app(HrmsAttendanceExportService::class);
        $filename = $exporter->filename($filters);

        $this->finishAttendanceExcelNow($exporter, $filters, $filename, $userId);
        $this->isExporting = false;

        // Avoid remorphing the whole report page (blocks the next PDF/Excel click for seconds).
        if (! filled($this->alertMessage)) {
            $this->skipRender();
        }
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
        @set_time_limit(600);

        $storedPath = 'hrms-attendance-exports/'.$userId.'-sync-'.uniqid('', true).'.xlsx';
        $absolutePath = Storage::disk('local')->path($storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $rows = $exporter->writeXlsx($absolutePath, $filters);
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            $this->isExporting = false;
            $this->flashAttendanceExportToast('error', __('Attendance export failed. Please try again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        $this->startAttendanceFileDownload(
            $storedPath,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_XLSX,
            $rows === 0 ? __('No attendance rows matched the current filters.') : null,
        );
    }

    public function exportPdf(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $this->alertType = '';
        $this->alertMessage = '';
        $this->isExporting = true;

        @ini_set('memory_limit', '512M');
        @set_time_limit(600);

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
            $this->isExporting = false;
            $this->flashAttendanceExportToast('error', __('Attendance export failed. Please try again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        $this->startAttendanceFileDownload(
            $storedPath,
            $filename,
            HrmsAttendanceExportStatus::FORMAT_PDF,
            count($payload['rows']) === 0 ? __('No attendance rows matched the current filters.') : null,
        );
        $this->isExporting = false;

        // Avoid remorphing the whole report page (blocks the next PDF/Excel click for seconds).
        if (! filled($this->alertMessage)) {
            $this->skipRender();
        }
    }

    #[Renderless]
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

        try {
            $payload = $exporter->documentPayload($filters);
            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                [
                    'title' => $exporter->documentTitle($filters),
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'headers' => $payload['headers'],
                    'rows' => $payload['rows'],
                    'mode' => 'print',
                    'emptyMessage' => __('No attendance records for the selected filters.'),
                    'returnUrl' => method_exists(static::class, 'getUrl') ? (string) static::getUrl() : '',
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);
            $this->flashAttendanceExportToast('error', __('Unable to prepare the print view. Please try again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        // Inline HTML + renderless — same as leave report; URL/iframe print showed an empty preview.
        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    protected function startAttendanceFileDownload(
        string $relative,
        string $filename,
        string $format,
        ?string $message = null,
    ): void {
        $userId = (int) (auth()->id() ?? 0);
        $absolute = $relative !== '' ? Storage::disk('local')->path($relative) : '';

        if ($userId <= 0 || $absolute === '' || ! is_file($absolute)) {
            Storage::disk('local')->delete($relative);
            $this->flashAttendanceExportToast('error', __('The export file could not be found. Please export again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsAttendanceExportStatus::putDownload($userId, $token, $relative, $filename, $format);

        if (filled($message)) {
            $this->flashAttendanceExportToast('warning', $message);
        }

        $url = route('hrms.attendance.export.download', ['token' => $token]);
        $this->js('window.hideLoadingModal && window.hideLoadingModal(); (() => { const link = document.createElement("a"); link.href = '.json_encode($url).'; link.rel = "noopener"; document.body.appendChild(link); link.click(); link.remove(); })()');
    }

    protected function flashAttendanceExportToast(string $type, string $message): void
    {
        $this->alertType = $type === 'error' ? 'error' : ($type === 'warning' ? 'warning' : ($type === 'info' ? 'info' : 'success'));
        $this->alertMessage = $message;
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
            'designationFilter' => (string) ($this->designationFilter ?? ''),
            'wingFilter' => (string) ($this->wingFilter ?? ''),
            'tableSearch' => (string) ($this->tableSearch ?? ''),
        ];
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

        // Do not auto-sync calendar month — Month picker was removed from report filters.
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

        // Do not auto-sync calendar month — Month picker was removed from report filters.
        $this->page = 1;
        $this->closeEmployeeDetail();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    protected function dailyAttendanceStatusFilterOptionsForList(): array
    {
        return cache()->remember('hrms.attendance-report.status-filter-options.v1', 300, function (): array {
            return HrmsAttendanceStatuses::filterOptions(includeAll: true);
        });
    }

    protected function hasAttendanceReportFiltersActive(): bool
    {
        return match ($this->attendanceViewTab) {
            self::ATTENDANCE_TAB_DAILY => $this->hasDailyFiltersActive(),
            self::ATTENDANCE_TAB_MONTHLY => $this->hasMonthlyFiltersActive(),
            self::ATTENDANCE_TAB_EMPLOYEE_WISE => $this->hasEmployeeWiseFiltersActive(),
            default => false,
        };
    }

    protected function hasDailyFiltersActive(): bool
    {
        return filled($this->reportDay)
            || filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->statusFilter)
            || filled($this->designationFilter)
            || filled($this->wingFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function hasMonthlyFiltersActive(): bool
    {
        return filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->statusFilter)
            || filled($this->designationFilter)
            || filled($this->wingFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function hasEmployeeWiseFiltersActive(): bool
    {
        return filled($this->dateFrom)
            || filled($this->dateTo)
            || filled($this->statusFilter)
            || filled($this->employeeFilter)
            || filled($this->designationFilter)
            || filled($this->wingFilter)
            || filled($this->tableSearch)
            || filled($this->sortColumn);
    }

    protected function resetAttendanceReportTabFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeFilter = '';
        $this->designationFilter = '';
        $this->wingFilter = '';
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
            // Daily From / To start empty — no default day selected.
            $this->reportDay = '';
            $this->calendarMonth = '';
            $this->dateFrom = '';
            $this->dateTo = '';
        } elseif ($this->attendanceViewTab === self::ATTENDANCE_TAB_MONTHLY) {
            // Monthly From / To / Month start empty — no auto-selected dates.
            $this->calendarMonth = '';
            $this->dateFrom = '';
            $this->dateTo = '';
            $this->reportDay = '';
        } elseif ($this->attendanceViewTab === self::ATTENDANCE_TAB_EMPLOYEE_WISE) {
            // Same as Monthly: no auto period — list anyone with stored attendance rows.
            $this->calendarMonth = '';
            $this->dateFrom = '';
            $this->dateTo = '';
            $this->reportDay = '';
            $this->employeeFilter = '';
        }
    }

    /**
     * Prefer range compares over whereDate() so MySQL can use attendanceDate indexes.
     *
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyAttendanceDateColumnRange(Builder $query, ?string $fromYmd, ?string $toYmd): void
    {
        if ($fromYmd !== null) {
            $query->where('attendanceDate', '>=', $fromYmd);
        }
        if ($toYmd !== null) {
            $query->where('attendanceDate', '<=', $toYmd);
        }
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     */
    protected function applyDailyTabFilters(Builder $query): Builder
    {
        $today = now()->format('Y-m-d');
        $from = $this->resolveAttendanceFilterDateYmd($this->dateFrom);
        $to = $this->resolveAttendanceFilterDateYmd($this->dateTo);

        if ($from === null && $to === null) {
            $day = $this->resolveAttendanceFilterDateYmd($this->reportDay);
            if ($day !== null) {
                if ($day > $today) {
                    $day = $today;
                }
                $this->applyAttendanceDateColumnRange($query, $day, $day);
            }
            // Empty Date From/To (and no legacy reportDay): show all attendance rows.
        } else {
            if ($from !== null && $from > $today) {
                $from = $today;
            }
            if ($to !== null && $to > $today) {
                $to = $today;
            }
            $this->applyAttendanceDateColumnRange($query, $from, $to);
        }

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceDesignationWingFilters($query);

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
            $this->applyAttendanceDateColumnRange($query, $period['effectiveFrom'], $period['effectiveTo']);
        }
        // Empty dates: no invented month window — list matching attendance rows (paginated).

        $this->applyAttendanceHierarchyScope($query);

        if ($this->employeeFilter !== '') {
            $query->where('employeeId', (int) $this->employeeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $this->statusFilter);
        }

        $this->applyAttendanceDesignationWingFilters($query);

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

        $this->applyEmployeeDesignationWingFilters($query);

        if ($this->statusFilter !== '') {
            $statusId = (int) $this->statusFilter;
            $query->whereHas('attendances', function (Builder $attendanceQuery) use ($statusId, $dateFrom, $dateTo): void {
                $attendanceQuery->where('attendanceTypeId', $statusId);
                if ($dateFrom !== '') {
                    $attendanceQuery->where('attendanceDate', '>=', $dateFrom);
                }
                if ($dateTo !== '') {
                    $attendanceQuery->where('attendanceDate', '<=', $dateTo);
                }
            });
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('fullName', 'LIKE', $search)
                    ->orWhere('employeeCode', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search)
                    ->orWhereHas('designation', function (Builder $designationQuery) use ($search): void {
                        $designationQuery->where('name', 'LIKE', $search);
                    })
                    ->orWhereHas('orgWing', function (Builder $wingQuery) use ($search): void {
                        $wingQuery->where('name', 'LIKE', $search);
                    });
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
            $query->orderBy('absentDaysCount', $dir);
        } elseif ($this->sortColumn === 'attendancePercent') {
            $query->orderByRaw(
                '(CASE WHEN COALESCE(totalDaysCount, 0) = 0 THEN 0 ELSE (COALESCE(presentDaysCount, 0) * 100.0 / totalDaysCount) END) '.$dir
            );
        } else {
            $query->orderBy($table.'.fullName');
        }
    }
}
