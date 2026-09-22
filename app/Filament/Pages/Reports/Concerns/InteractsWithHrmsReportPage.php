<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports\Concerns;

use App\Models\HrmsEmployeeType;
use Illuminate\Support\Collection;

trait InteractsWithHrmsReportPage
{
    public string $tableSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public int $tableRecordsPerPage = 25;

    public string $statusFilter = '';

    public string $employeeTypeFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $reportDate = '';

    public bool $isExporting = false;

    public string $alertType = '';

    public string $alertMessage = '';

    public function mountInteractsWithHrmsReportPage(): void
    {
        $this->resetReportDateDefaults();
    }

    public function closeAlert(): void
    {
        $this->alertType = '';
        $this->alertMessage = '';
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function attendanceStatusFilterOptions(): array
    {
        return [
            ['id' => '', 'name' => 'All Statuses'],
            ['id' => 'present', 'name' => 'Present'],
            ['id' => 'absent', 'name' => 'Absent'],
            ['id' => 'late', 'name' => 'Late'],
            ['id' => 'half_day', 'name' => 'Half day'],
            ['id' => 'on_leave', 'name' => 'On leave'],
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function employeeTypeFilterOptions(): array
    {
        $options = [['id' => '', 'name' => 'All Employment Types']];
        foreach (HrmsEmployeeType::query()->active()->orderBy('sortOrder')->orderBy('name')->get() as $type) {
            $options[] = ['id' => (string) $type->id, 'name' => $type->name];
        }

        return $options;
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        return $this->sortColumn === $column ? $this->sortDirection : null;
    }

    public function resetFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = '';
        $this->employeeTypeFilter = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->resetReportDateDefaults();
    }

    protected function resetReportDateDefaults(): void
    {
        $today = now();
        $this->reportDate = $today->format('d-m-Y');
        $this->dateFrom = $today->copy()->startOfMonth()->format('d-m-Y');
        $this->dateTo = $today->format('d-m-Y');
    }

    protected function formatDateForQuery(?string $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            $parts = explode('-', $date);

            return $parts[2].'-'.$parts[1].'-'.$parts[0];
        }

        return $date;
    }

    protected function resolvedReportDateYmd(): string
    {
        return $this->formatDateForQuery($this->reportDate) ?? now()->format('Y-m-d');
    }

    protected function resolvedDateFromYmd(): string
    {
        return $this->formatDateForQuery($this->dateFrom) ?? now()->startOfMonth()->format('Y-m-d');
    }

    protected function resolvedDateToYmd(): string
    {
        return $this->formatDateForQuery($this->dateTo) ?? now()->format('Y-m-d');
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedEmployeeTypeFilter(): void
    {
        $this->page = 1;
    }

    public function updatedReportDate(): void
    {
        $this->page = 1;
    }

    public function updatedDateFrom(): void
    {
        $this->page = 1;

        $from = $this->formatDateForQuery($this->dateFrom);
        $to = $this->formatDateForQuery($this->dateTo);

        if ($from !== null && $to !== null && $to < $from) {
            $this->dateTo = $this->dateFrom;
        }
    }

    public function updatedDateTo(): void
    {
        $this->page = 1;

        $from = $this->formatDateForQuery($this->dateFrom);
        $to = $this->formatDateForQuery($this->dateTo);

        if ($from !== null && $to !== null && $to < $from) {
            $this->dateFrom = $this->dateTo;
        }
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = max(1, (int) $page);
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

    protected function hasActiveFilters(): bool
    {
        return filled($this->tableSearch)
            || filled($this->statusFilter)
            || filled($this->employeeTypeFilter)
            || filled($this->sortColumn);
    }

    /**
     * @param  Collection<int, mixed>  $rows
     */
    protected function paginateCollection(Collection $rows): \Illuminate\Pagination\LengthAwarePaginator
    {
        $total = $rows->count();
        $slice = $rows
            ->slice(($this->page - 1) * $this->tableRecordsPerPage, $this->tableRecordsPerPage)
            ->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $total,
            $this->tableRecordsPerPage,
            $this->page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    protected function downloadCsv(string $filename, array $headers, array $rows): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->isExporting = true;

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
