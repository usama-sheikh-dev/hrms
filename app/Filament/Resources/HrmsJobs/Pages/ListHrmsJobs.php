<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsJob;
use App\Support\HrmsOrganogram;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsJobs extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsJobResource::class;

    protected string $view = 'filament.resources.hrms.jobs.list-hrms-jobs';

    public string $listSearch = '';

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    /** 'all' = all statuses, or draft|open|closed|on_hold */
    public string $statusFilter = 'all';

    public string $alertType = '';

    public string $alertMessage = '';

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

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsJob::query();

        if ($this->statusFilter !== '' && $this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'LIKE', $search)
                    ->orWhere('jobCode', 'LIKE', $search)
                    ->orWhere('description', 'LIKE', $search)
                    ->orWhere('summary', 'LIKE', $search)
                    ->orWhere('requirements', 'LIKE', $search)
                    ->orWhereHas('experienceLevel', static function ($rel) use ($search): void {
                        $rel->where('name', 'LIKE', $search);
                    })
                    ->orWhereHas('appointmentMode', static function ($rel) use ($search): void {
                        $rel->where('name', 'LIKE', $search);
                    });
            });
        }

        if ($this->sortColumn && in_array($this->sortColumn, ['title', 'status', 'positionsCount', 'createdAt', 'updatedAt', 'id', 'jobCode'], true)) {
            if ($this->sortColumn === 'jobCode') {
                \App\Support\HrmsCodedListSorting::byPrefixedCode(
                    $query,
                    'jobCode',
                    $this->sortDirection === 'desc' ? 'desc' : 'asc',
                );
            } else {
                $query->orderBy($this->sortColumn, $this->sortDirection === 'desc' ? 'desc' : 'asc');
            }
        } else {
            \App\Support\HrmsCodedListSorting::newestFirst($query);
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
            $this->sortDirection = in_array($column, ['createdAt', 'updatedAt', 'id', 'positionsCount'], true) ? 'desc' : 'asc';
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

    public function updatedStatusFilter(): void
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
        $this->statusFilter = 'all';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deleteJob(int $jobId): void
    {
        $job = HrmsJob::query()->find($jobId);

        if (! $job) {
            $this->alertType = 'error';
            $this->alertMessage = 'Job posting not found.';

            return;
        }

        if (! HrmsJobResource::canDelete($job)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to delete this job posting.';

            return;
        }

        $title = $job->title;

        $job->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($title)
            ? 'You deleted '.$title.' successfully.'
            : 'You deleted this job posting successfully.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Job postings',
            'boxTitle' => HrmsOrganogram::listBoxTitle($resource::getPluralModelLabel() ?? 'Job postings'),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Job posting'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'jobStatuses' => HrmsJob::STATUSES,
        ];
    }
}
