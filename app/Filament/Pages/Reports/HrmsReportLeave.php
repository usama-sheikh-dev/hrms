<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithAccessBiometricSyncModal;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsLeaveRequest;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveNature;
use App\Support\HrmsLeaveReportExportStatus;
use App\Support\HrmsOrganogram;
use App\Support\HrmsReportCatalog;
use App\Support\HrmsReportPrintBrowser;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Renderless;

class HrmsReportLeave extends Page
{
    use DispatchesFilterReset;
    use InteractsWithAccessBiometricSyncModal;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    protected static ?string $title = 'Leave Reports';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.leave-report';

    public string $leaveTypeFilter = '';

    /** Bumped on reset so filter Alpine dropdowns remount cleanly. */
    public int $filtersUiKey = 0;

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_LEAVE;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        $this->reportDate = now()->format('d-m-Y');
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->tableRecordsPerPage = 10;
    }

    public function mountInteractsWithHrmsReportPage(): void
    {
        // Leave report must keep date filters blank by default.
        $this->reportDate = now()->format('d-m-Y');
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function hydrate(): void
    {
        // Intentionally keep date filters blank unless user sets them.
    }

    public function getListBoxTitle(): string
    {
        return HrmsOrganogram::listBoxTitle(__('Leave'));
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function leaveTypeFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Leave Types')]];
        foreach (HrmsLeaveNature::primaryLeaveTypeDropdownOptions() as $row) {
            $options[] = [
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function leaveStatusFilterOptions(): array
    {
        return [
            ['id' => '', 'name' => __('All Status')],
            ['id' => 'pending', 'name' => __('Pending')],
            ['id' => 'approved', 'name' => __('Approved')],
            ['id' => 'rejected', 'name' => __('Rejected')],
            ['id' => 'cancelled', 'name' => __('Cancelled')],
        ];
    }

    public function updatedLeaveTypeFilter(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->filtersUiKey++;
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeTypeFilter = '';
        $this->leaveTypeFilter = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->dispatchFiltersReset();
    }

    public function hasLeaveReportFiltersActive(): bool
    {
        return filled($this->tableSearch)
            || filled($this->statusFilter)
            || filled($this->employeeTypeFilter)
            || filled($this->leaveTypeFilter)
            || filled($this->sortColumn)
            || filled($this->dateFrom)
            || filled($this->dateTo);
    }

    protected function scopedLeaveQuery()
    {
        $query = HrmsLeaveRequest::query()->with([
            'employee:id,fullName,employeeCode,employeeTypeId',
            'employee.employeeType:id,name,code',
            'leaveType:id,name,code,status',
        ]);
        $user = auth()->user();

        if (! HrmsLeaveAccess::canViewAllLeaveRequests($user)) {
            $empId = HrmsLeaveAccess::authEmployeeId($user);
            if ($empId !== null) {
                $query->where('employeeId', $empId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            // Leave reports: AD portals see all employment types (module owned by AD-II).
        }

        $from = $this->formatDateForQuery($this->dateFrom);
        $to = $this->formatDateForQuery($this->dateTo);
        if ($from !== null && $to !== null) {
            $query->where(function ($q) use ($from, $to): void {
                $q->whereDate('startDate', '<=', $to)
                    ->whereDate('endDate', '>=', $from);
            });
        } elseif ($from !== null) {
            $query->whereDate('endDate', '>=', $from);
        } elseif ($to !== null) {
            $query->whereDate('startDate', '<=', $to);
        }

        if ($this->leaveTypeFilter !== '') {
            $query->where('leaveTypeId', (int) $this->leaveTypeFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->employeeTypeFilter !== '') {
            $query->whereHas(
                'employee',
                fn ($q) => $q->where('employeeTypeId', (int) $this->employeeTypeFilter),
            );
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('employee', function ($eq) use ($search): void {
                    $eq->where('fullName', 'LIKE', $search)
                        ->orWhere('employeeCode', 'LIKE', $search)
                        ->orWhere('email', 'LIKE', $search);
                })->orWhereHas('leaveType', function ($tq) use ($search): void {
                    $tq->where('name', 'LIKE', $search);
                })->orWhere('reason', 'LIKE', $search);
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
                ->orderBy('lr_emp_sort.fullName', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'employmentType') {
            $query->leftJoin('hrms_employees as lr_emp_etype', 'lr_emp_etype.id', '=', $table.'.employeeId')
                ->leftJoin('hrms_employee_types as lr_etype_sort', 'lr_etype_sort.id', '=', 'lr_emp_etype.employeeTypeId')
                ->orderBy('lr_etype_sort.name', $dir)
                ->orderByDesc($table.'.id')
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'leaveType') {
            $query->leftJoin('hrms_leave_types as lr_ltype_sort', 'lr_ltype_sort.id', '=', $table.'.leaveTypeId')
                ->orderBy('lr_ltype_sort.name', $dir)
                ->orderByDesc($table.'.id')
                ->select($table.'.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['startDate', 'endDate', 'totalDays', 'status', 'createdAt', 'id'], true)) {
            $query->orderBy($table.'.'.$this->sortColumn, $dir);
        } else {
            $query->orderByDesc($table.'.startDate')
                ->orderByDesc($table.'.id');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    public function exportCsv(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $this->alertType = '';
        $this->alertMessage = '';

        $payload = $this->leaveExportPayload();
        $filename = 'leave-report-'.now()->format('Y-m-d').'.csv';
        $rowCount = count($payload['rows']);

        $this->finishLeaveFileExport(
            $filename,
            HrmsLeaveReportExportStatus::FORMAT_CSV,
            function (string $absolutePath) use ($payload): void {
                $out = fopen($absolutePath, 'wb');
                if ($out === false) {
                    throw new \RuntimeException(__('Could not create the export file.'));
                }
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $payload['headers']);
                foreach ($payload['rows'] as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            },
            $rowCount === 0 ? __('No leave rows matched the current filters.') : null,
        );
    }

    public function exportPdf(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $this->alertType = '';
        $this->alertMessage = '';

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $payload = $this->leaveExportPayload();
        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            $this->leaveExportDocumentData($payload, 'pdf'),
        )->setPaper('a4', 'landscape');

        $filename = 'leave-report-'.now()->format('Y-m-d').'.pdf';
        $rowCount = count($payload['rows']);

        $this->finishLeaveFileExport(
            $filename,
            HrmsLeaveReportExportStatus::FORMAT_PDF,
            function (string $absolutePath) use ($pdf): void {
                file_put_contents($absolutePath, $pdf->output());
            },
            $rowCount === 0 ? __('No leave rows matched the current filters.') : null,
        );
    }

    protected function finishLeaveFileExport(
        string $filename,
        string $format,
        callable $writer,
        ?string $message = null,
    ): void {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $this->isExporting = true;

        $ext = $format === HrmsLeaveReportExportStatus::FORMAT_CSV ? 'csv' : 'pdf';
        $storedPath = 'hrms-leave-report-exports/'.$userId.'-'.uniqid('', true).'.'.$ext;
        $absolutePath = Storage::disk('local')->path($storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $writer($absolutePath);
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            $this->isExporting = false;
            $this->flashLeaveExportToast('error', __('Export failed. Please try again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsLeaveReportExportStatus::putDownload($userId, $token, $storedPath, $filename, $format);

        if (filled($message)) {
            $this->flashLeaveExportToast('warning', $message);
        }

        $this->isExporting = false;
        $url = route('hrms.leave-report.export.download', ['token' => $token]);
        $this->js('window.hideLoadingModal && window.hideLoadingModal(); (() => { const link = document.createElement("a"); link.href = '.json_encode($url).'; link.rel = "noopener"; document.body.appendChild(link); link.click(); link.remove(); })()');

        // Avoid remorphing the whole report page (blocks the next PDF/Excel click for seconds).
        if (! filled($this->alertMessage)) {
            $this->skipRender();
        }
    }

    protected function flashLeaveExportToast(string $type, string $message): void
    {
        $this->alertType = $type === 'error'
            ? 'error'
            : ($type === 'warning' ? 'warning' : ($type === 'info' ? 'info' : 'success'));
        $this->alertMessage = $message;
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

        try {
            $payload = $this->leaveExportPayload();
            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                $this->leaveExportDocumentData($payload, 'print'),
            )->render();
        } catch (\Throwable $e) {
            report($e);
            $this->flashLeaveExportToast('error', __('Unable to prepare the print view. Please try again.'));
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');

            return;
        }

        // Renderless response + inline HTML — avoid full page re-render (was ~15s).
        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    /**
     * Filtered leave rows for Excel / PDF / Print (same scope as the on-screen table).
     *
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    protected function leaveExportPayload(): array
    {
        $rows = $this->scopedLeaveQuery()
            ->select([
                'id',
                'employeeId',
                'leaveTypeId',
                'startDate',
                'endDate',
                'totalDays',
                'status',
                'reason',
            ])
            ->with([
                'employee:id,fullName,employeeCode,employeeTypeId',
                'employee.employeeType:id,name',
                'leaveType:id,name,code,status',
            ])
            ->orderByDesc('startDate')
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $csvRows = [];
        foreach ($rows as $leave) {
            $csvRows[] = [
                (string) ($leave->employee?->full_name ?? ''),
                (string) ($leave->employee?->employeeType?->name ?? ''),
                // Use eager-loaded name only — typeNameForLeaveRequest() can N+1 legacy types.
                (string) ($leave->leaveType?->name ?: '—'),
                $leave->startDate?->format('Y-m-d') ?? '',
                $leave->endDate?->format('Y-m-d') ?? '',
                (string) ($leave->totalDays ?? ''),
                (string) ($leave->status ?? ''),
                $leave->displayReason(),
            ];
        }

        return [
            'headers' => [
                __('Employee'),
                __('Employment type'),
                __('Leave type'),
                __('Start date'),
                __('End date'),
                __('Days'),
                __('Status'),
                __('Reason'),
            ],
            'rows' => $csvRows,
        ];
    }

    /**
     * @param  array{headers: list<string>, rows: list<list<string>>}  $payload
     * @return array<string, mixed>
     */
    protected function leaveExportDocumentData(array $payload, string $mode): array
    {
        return [
            'title' => __('Leave Reports'),
            'generatedAt' => now()->format('d-m-Y H:i:s'),
            'headers' => $payload['headers'],
            'rows' => $payload['rows'],
            'mode' => $mode,
            'emptyMessage' => __('No leave records for the selected filters.'),
            'returnUrl' => $mode === 'print' ? static::getUrl() : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'listBoxTitle' => $this->getListBoxTitle(),
            'filtersUiKey' => $this->filtersUiKey,
            'leaveTypeOptions' => $this->leaveTypeFilterOptions(),
            'statusOptions' => $this->leaveStatusFilterOptions(),
            'employeeTypeOptions' => $this->employeeTypeFilterOptions(),
            'showFiltersReset' => $this->hasLeaveReportFiltersActive(),
            'leavePaginator' => $this->getTableRecords(),
        ];
    }
}
