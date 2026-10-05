<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsAttendance;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\HrmsAttendanceTabs;
use App\Support\HrmsStreamingXlsxWriter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class HrmsAttendanceExportService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function filename(array $filters): string
    {
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);

        if ($tab === HrmsAttendanceTabs::EMPLOYEE_WISE) {
            $suffix = 'all';
            if ($this->hasMonthlyPeriodSelected($filters)) {
                $period = $this->resolvedMonthlyPeriod($filters);
                $suffix = $period['from'].'-'.$period['to'];
            }

            return 'attendance-employee-wise-'.$suffix.'.xlsx';
        }

        if ($tab === HrmsAttendanceTabs::MONTHLY) {
            $suffix = 'all';
            if ($this->hasMonthlyPeriodSelected($filters)) {
                $period = $this->resolvedMonthlyPeriod($filters);
                $suffix = $period['from'].'-'.$period['to'];
            }

            return 'attendance-records-'.$suffix.'.xlsx';
        }

        $day = $this->resolveYmd((string) ($filters['reportDay'] ?? ''));
        $from = $this->resolveYmd((string) ($filters['dateFrom'] ?? ''));
        $to = $this->resolveYmd((string) ($filters['dateTo'] ?? ''));

        if ($from !== null || $to !== null) {
            $suffix = ($from ?? 'start').'-'.($to ?? 'end');

            return 'attendance-records-'.$suffix.'.xlsx';
        }

        return 'attendance-records-'.($day ?? 'all').'.xlsx';
    }

    /**
     * Stream matching rows to an .xlsx file without loading the full result set.
     *
     * @param  array<string, mixed>  $filters
     */
    public function writeXlsx(string $absolutePath, array $filters): int
    {
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);
        if ($tab === HrmsAttendanceTabs::EMPLOYEE_WISE) {
            return $this->writeEmployeeWiseXlsx($absolutePath, $filters);
        }

        $writer = HrmsStreamingXlsxWriter::create($absolutePath);
        $count = 0;

        try {
            $writer->addRow(['Name', 'Designation', 'Wing', 'Date', 'Status', 'In', 'Out']);

            $this->query($filters)
                ->orderBy('id')
                ->chunkById(250, function (Collection $rows) use ($writer, &$count): void {
                    $rows->load([
                        'attendanceType:id,name',
                        'employee.designation:id,name,orgWingId',
                        'employee.designation.orgWing:id,departmentId',
                        'employee.designation.orgWing.department:id,name',
                        'employee.orgWing:id,departmentId',
                        'employee.orgWing.department:id,name',
                        'employee.orgSection:id,name',
                        'employee.orgRegionalOffice:id,name',
                        'employee.orgSubOffice:id,name',
                        'employee.orgHead:id,departmentId',
                        'employee.orgHead.department:id,name',
                        'employee.currentPosting',
                    ]);

                    foreach ($rows as $row) {
                        if (! $row instanceof HrmsAttendance) {
                            continue;
                        }
                        $writer->addRow($this->mapRow($row));
                        $count++;
                    }

                    unset($rows);
                    gc_collect_cycles();
                });
        } catch (\Throwable $e) {
            $writer->close();
            @unlink($absolutePath);
            throw $e;
        }

        $writer->close();

        return $count;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<HrmsAttendance>
     */
    public function query(array $filters): Builder
    {
        $query = HrmsAttendance::query();
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);

        if ($tab === HrmsAttendanceTabs::MONTHLY || $tab === HrmsAttendanceTabs::EMPLOYEE_WISE) {
            $this->applyMonthlyFilters($query, $filters);
        } else {
            $this->applyDailyFilters($query, $filters);
        }

        $employeeFilter = trim((string) ($filters['employeeFilter'] ?? ''));
        if ($employeeFilter !== '') {
            $query->where('employeeId', (int) $employeeFilter);
        }

        $statusFilter = trim((string) ($filters['statusFilter'] ?? ''));
        if ($statusFilter !== '') {
            $query->where('attendanceTypeId', (int) $statusFilter);
        }

        $this->applyDesignationWingFilters($query, $filters);

        $search = trim((string) ($filters['tableSearch'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('employeeName', 'LIKE', $like)
                    ->orWhere('employeeTitle', 'LIKE', $like)
                    ->orWhere('wing', 'LIKE', $like)
                    ->orWhereHas('employee', function (Builder $employeeQuery) use ($like): void {
                        $employeeQuery->where('fullName', 'LIKE', $like)
                            ->orWhere('employeeCode', 'LIKE', $like)
                            ->orWhere('email', 'LIKE', $like);
                    });
            });
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    public function mapRow(HrmsAttendance $row): array
    {
        return [
            (string) ($row->employeeName ?? $row->employee?->full_name ?? ''),
            $row->displayDesignation(),
            $row->displayWing(),
            $row->attendanceDate?->format('d/m/Y') ?? (string) $row->attendanceDate,
            $row->statusLabel(),
            $row->checkInTime ? $this->formatTime((string) $row->checkInTime) : '',
            $row->checkOutTime ? $this->formatTime((string) $row->checkOutTime) : '',
        ];
    }

    /**
     * @return list<string>
     */
    public function documentHeaders(array $filters = []): array
    {
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);
        if ($tab === HrmsAttendanceTabs::EMPLOYEE_WISE) {
            return [
                __('Employee'),
                __('Designation'),
                __('Wing'),
                __('Total Days'),
                __('Present'),
                __('Absent'),
                __('%'),
            ];
        }

        return [
            __('Name'),
            __('Designation'),
            __('Wing'),
            __('Date'),
            __('Status'),
            __('In'),
            __('Out'),
        ];
    }

    /**
     * Filtered rows for PDF / Print (same scope as Excel / on-screen table).
     *
     * @param  array<string, mixed>  $filters
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public function documentPayload(array $filters, int $limit = 5000): array
    {
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);
        if ($tab === HrmsAttendanceTabs::EMPLOYEE_WISE) {
            return $this->employeeWiseDocumentPayload($filters, $limit);
        }

        $rows = [];
        $this->query($filters)
            ->orderBy('id')
            ->limit($limit)
            ->with([
                'attendanceType:id,name',
                'employee.designation:id,name,orgWingId',
                'employee.designation.orgWing:id,departmentId',
                'employee.designation.orgWing.department:id,name',
                'employee.orgWing:id,departmentId',
                'employee.orgWing.department:id,name',
                'employee.orgSection:id,name',
                'employee.orgRegionalOffice:id,name',
                'employee.orgSubOffice:id,name',
                'employee.orgHead:id,departmentId',
                        'employee.orgHead.department:id,name',
                'employee.currentPosting',
            ])
            ->get()
            ->each(function (HrmsAttendance $row) use (&$rows): void {
                $rows[] = $this->mapRow($row);
            });

        return [
            'headers' => $this->documentHeaders($filters),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function documentTitle(array $filters): string
    {
        $tab = (string) ($filters['tab'] ?? HrmsAttendanceTabs::DAILY);

        return match ($tab) {
            HrmsAttendanceTabs::MONTHLY => __('Monthly Attendance'),
            HrmsAttendanceTabs::EMPLOYEE_WISE => __('Employee Wise Attendance'),
            default => __('Daily Attendance'),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function documentFilename(array $filters, string $extension): string
    {
        $base = pathinfo($this->filename($filters), PATHINFO_FILENAME);

        return $base.'.'.$extension;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function writeEmployeeWiseXlsx(string $absolutePath, array $filters): int
    {
        $writer = HrmsStreamingXlsxWriter::create($absolutePath);
        $count = 0;

        try {
            $writer->addRow([
                'Employee',
                'Designation',
                'Wing',
                'Total Days',
                'Present',
                'Absent',
                '%',
            ]);

            $this->employeeWiseQuery($filters)
                ->orderBy('id')
                ->chunkById(250, function (Collection $employees) use ($writer, &$count): void {
                    $employees->load([
                        'designation:id,name',
                        'orgWing:id,departmentId',
                        'orgWing.department:id,name',
                    ]);

                    foreach ($employees as $employee) {
                        if (! $employee instanceof HrmsEmployee) {
                            continue;
                        }
                        $writer->addRow($this->mapEmployeeWiseRow($employee));
                        $count++;
                    }

                    unset($employees);
                    gc_collect_cycles();
                });
        } catch (\Throwable $e) {
            $writer->close();
            @unlink($absolutePath);
            throw $e;
        }

        $writer->close();

        return $count;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    private function employeeWiseDocumentPayload(array $filters, int $limit): array
    {
        $rows = [];
        $this->employeeWiseQuery($filters)
            ->orderBy('fullName')
            ->limit($limit)
            ->with([
                'designation:id,name',
                'orgWing:id,departmentId',
                'orgWing.department:id,name',
            ])
            ->get()
            ->each(function (HrmsEmployee $employee) use (&$rows): void {
                $rows[] = $this->mapEmployeeWiseRow($employee);
            });

        return [
            'headers' => $this->documentHeaders($filters),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<HrmsEmployee>
     */
    private function employeeWiseQuery(array $filters): Builder
    {
        $dateFrom = null;
        $dateTo = null;
        if ($this->hasMonthlyPeriodSelected($filters)) {
            $period = $this->resolvedMonthlyPeriod($filters);
            $dateFrom = $period['from'];
            $dateTo = $period['to'];
        }

        $query = app(HrmsAttendanceReportService::class)
            ->employeeSummaryQuery($dateFrom, $dateTo);

        $employeeFilter = trim((string) ($filters['employeeFilter'] ?? ''));
        if ($employeeFilter !== '') {
            $query->where('id', (int) $employeeFilter);
        }

        $this->applyEmployeeDesignationWingFilters($query, $filters);

        $statusFilter = trim((string) ($filters['statusFilter'] ?? ''));
        if ($statusFilter !== '') {
            $statusId = (int) $statusFilter;
            $query->whereHas('attendances', function (Builder $attendanceQuery) use ($statusId, $dateFrom, $dateTo): void {
                $attendanceQuery->where('attendanceTypeId', $statusId);
                if (filled($dateFrom)) {
                    $attendanceQuery->whereDate('attendanceDate', '>=', $dateFrom);
                }
                if (filled($dateTo)) {
                    $attendanceQuery->whereDate('attendanceDate', '<=', $dateTo);
                }
            });
        }

        $search = trim((string) ($filters['tableSearch'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('fullName', 'LIKE', $like)
                    ->orWhere('employeeCode', 'LIKE', $like)
                    ->orWhere('email', 'LIKE', $like)
                    ->orWhereHas('designation', function (Builder $designationQuery) use ($like): void {
                        $designationQuery->where('name', 'LIKE', $like);
                    })
                    ->orWhereHas('orgWing.department', function (Builder $wingQuery) use ($like): void {
                        $wingQuery->where('name', 'LIKE', $like);
                    });
            });
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    private function mapEmployeeWiseRow(HrmsEmployee $employee): array
    {
        $totalDays = (int) ($employee->totalDaysCount ?? 0);
        $presentDays = (int) ($employee->presentDaysCount ?? 0);
        $absentDays = (int) ($employee->absentDaysCount ?? 0);
        $percent = $totalDays > 0
            ? round(($presentDays / $totalDays) * 100, 1)
            : 0.0;

        return [
            (string) ($employee->fullName ?? $employee->full_name ?? ''),
            (string) ($employee->designation?->name ?? ''),
            (string) ($employee->orgWing?->name ?? ''),
            (string) $totalDays,
            (string) $presentDays,
            (string) $absentDays,
            (string) $percent,
        ];
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyDailyFilters(Builder $query, array $filters): void
    {
        $today = now()->format('Y-m-d');
        $from = $this->resolveYmd((string) ($filters['dateFrom'] ?? ''));
        $to = $this->resolveYmd((string) ($filters['dateTo'] ?? ''));

        if ($from === null && $to === null) {
            $day = $this->resolveYmd((string) ($filters['reportDay'] ?? ''));
            if ($day === null) {
                return;
            }

            if ($day > $today) {
                $day = $today;
            }

            $query->whereDate('attendanceDate', $day);

            return;
        }

        if ($from !== null) {
            if ($from > $today) {
                $from = $today;
            }
            $query->whereDate('attendanceDate', '>=', $from);
        }
        if ($to !== null) {
            if ($to > $today) {
                $to = $today;
            }
            $query->whereDate('attendanceDate', '<=', $to);
        }
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyMonthlyFilters(Builder $query, array $filters): void
    {
        if (! $this->hasMonthlyPeriodSelected($filters)) {
            return;
        }

        $period = $this->resolvedMonthlyPeriod($filters);
        $query->whereDate('attendanceDate', '>=', $period['from'])
            ->whereDate('attendanceDate', '<=', $period['to']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function hasMonthlyPeriodSelected(array $filters): bool
    {
        return $this->resolveYmd((string) ($filters['dateFrom'] ?? '')) !== null
            || $this->resolveYmd((string) ($filters['dateTo'] ?? '')) !== null
            || preg_match('/^\d{4}-\d{2}$/', (string) ($filters['calendarMonth'] ?? '')) === 1;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{from: string, to: string}
     */
    private function resolvedMonthlyPeriod(array $filters): array
    {
        $today = now()->format('Y-m-d');
        $from = $this->resolveYmd((string) ($filters['dateFrom'] ?? ''));
        $to = $this->resolveYmd((string) ($filters['dateTo'] ?? ''));
        $calendarMonth = (string) ($filters['calendarMonth'] ?? '');
        $hasMonth = preg_match('/^\d{4}-\d{2}$/', $calendarMonth) === 1;

        if ($hasMonth && ($from === null || $to === null)) {
            $month = Carbon::createFromFormat('Y-m', $calendarMonth);
            $from ??= $month->copy()->startOfMonth()->format('Y-m-d');
            $monthEnd = $month->copy()->endOfMonth()->format('Y-m-d');
            $to ??= ($monthEnd > $today ? $today : $monthEnd);
        }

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

        return ['from' => $from, 'to' => $to];
    }

    /**
     * @param  Builder<HrmsAttendance>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyDesignationWingFilters(Builder $query, array $filters): void
    {
        $designationFilter = trim((string) ($filters['designationFilter'] ?? ''));
        if ($designationFilter !== '') {
            $designationIds = $this->matchingDesignationIds($designationFilter);
            if ($designationIds !== []) {
                $query->whereHas('employee', function (Builder $employeeQuery) use ($designationIds): void {
                    $employeeQuery->whereIn('designationId', $designationIds);
                });
            }
        }

        $wingFilter = trim((string) ($filters['wingFilter'] ?? ''));
        if ($wingFilter !== '') {
            $wingId = (int) $wingFilter;
            $query->whereHas('employee', function (Builder $employeeQuery) use ($wingId): void {
                $employeeQuery->where('orgWingId', $wingId);
            });
        }
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyEmployeeDesignationWingFilters(Builder $query, array $filters): void
    {
        $designationFilter = trim((string) ($filters['designationFilter'] ?? ''));
        if ($designationFilter !== '') {
            $designationIds = $this->matchingDesignationIds($designationFilter);
            if ($designationIds !== []) {
                $query->whereIn('designationId', $designationIds);
            }
        }

        $wingFilter = trim((string) ($filters['wingFilter'] ?? ''));
        if ($wingFilter !== '') {
            $query->where('orgWingId', (int) $wingFilter);
        }
    }

    /**
     * @return list<int>
     */
    private function matchingDesignationIds(string $filter): array
    {
        $selected = HrmsDesignation::query()->find((int) $filter);
        if (! $selected) {
            return [(int) $filter];
        }

        $matchingIds = HrmsDesignation::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $selected->name))])
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $matchingIds !== [] ? $matchingIds : [(int) $selected->id];
    }

    private function resolveYmd(string $date): ?string
    {
        $date = trim($date);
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

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date) === 1) {
            try {
                return Carbon::createFromFormat('d/m/Y', $date)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function formatTime(string $time): string
    {
        try {
            return Carbon::parse($time)->format('g:i A');
        } catch (\Throwable) {
            return substr($time, 0, 5);
        }
    }
}
