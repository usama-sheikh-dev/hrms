<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Models\HrmsSanctionedStrength;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Services\Hrms\HrmsSanctionedStrengthService;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsReportPrintBrowser;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListHrmsSanctionedStrengths extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.list-hrms-sanctioned-strengths';

    public string $listSearch = '';

    public string $searchInput = '';

    public string $postFilter = '';

    public string $bpsFilter = '';

    /** @var list<string> */
    public array $postFilters = [];

    /** @var list<string> */
    public array $bpsFilters = [];

    /** all | filled | vacant */
    public string $occupancyFilter = 'all';

    /** Synced from locked type for report-filter partial wire:keys (not URL-bound). */
    public string $strengthTypeFilter = '';

    /** @var list<string> Kept for shared report-filter partial wire:keys. */
    public array $strengthTypeFilters = [];

    public ?string $sortColumn = null;

    public ?string $sortDirection = null;

    public int $page = 1;

    public string $statusFilter = 'all';

    public string $projectFilter = '';

    public string $payScaleFilter = '';

    #[Url(as: 'type', except: 'all')]
    public string $employeeTypeFilter = 'all';

    public string $alertType = '';

    public string $alertMessage = '';

    public bool $isExporting = false;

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

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        if (filled($requestedType) && (string) $requestedType !== 'all') {
            $typeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);
            $code = $typeId !== null
                ? HrmsSanctionedStrengthResource::resolveEmployeeTypeCode($typeId)
                : null;
            $this->employeeTypeFilter = $code ?? 'all';
        }

        $this->strengthTypeFilter = ($this->employeeTypeFilter !== 'all')
            ? $this->employeeTypeFilter
            : '';
        $this->strengthTypeFilters = $this->strengthTypeFilter !== ''
            ? [$this->strengthTypeFilter]
            : [];

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId(
            HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType)
        )) {
            $this->redirect(
                HrmsSanctionedStrengthResource::listUrlForEmployeeType(HrmsEmployeeTypeCatalog::regularTypeId()),
                navigate: true,
            );

            return;
        }

        if (! $this->isEmployeeTypeLocked()) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);

            return;
        }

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

    public function isEmployeeTypeLocked(): bool
    {
        return filled($this->employeeTypeFilter)
            && $this->employeeTypeFilter !== 'all'
            && HrmsSanctionedStrengthResource::resolveEmployeeTypeId($this->employeeTypeFilter) !== null;
    }

    public function lockedEmployeeTypeId(): ?int
    {
        return HrmsSanctionedStrengthResource::resolveEmployeeTypeId($this->employeeTypeFilter);
    }

    public function isContractEmployeeTypeLocked(): bool
    {
        // Project filter/column: Contract (PSDP/SPPS) and Short Term.
        return HrmsSanctionedStrengthResource::usesProjectType($this->employeeTypeFilter);
    }

    public function isRegularEmployeeTypeLocked(): bool
    {
        return $this->employeeTypeFilter === HrmsEmployeeTypeCatalog::CODE_REGULAR;
    }

    /**
     * Occupancy map for the current table page (keyed by sanctioned strength id).
     *
     * @return array<int, array{regular: int, deputation: int, filled: int, vacant: int}>
     */
    public function occupancyMapForRecords(iterable $records): array
    {
        $code = $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : '';

        return HrmsSanctionedStrengthService::occupancyByCatalogStrengthId($records, $code);
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function projectFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All projects')]];

        $typeId = $this->lockedEmployeeTypeId();
        $projects = $typeId !== null
            ? HrmsProject::selectOptionsForEmployeeType($typeId)
            : HrmsProject::query()
                ->active()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
                ->all();

        // Fall back to all active projects when this type has no project-linked designations yet.
        if ($projects === [] && $typeId !== null) {
            $projects = HrmsProject::query()
                ->active()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
                ->all();
        }

        foreach ($projects as $id => $name) {
            $options[] = [
                'id' => (string) $id,
                'name' => (string) $name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function payScaleFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All Pay Scales')]];
        $typeId = $this->lockedEmployeeTypeId();

        $query = HrmsPayScale::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name');

        if ($typeId !== null) {
            $query->where(function ($q) use ($typeId): void {
                $q->where('employeeTypeId', $typeId)
                    ->orWhereNull('employeeTypeId');
            });
        }

        foreach ($query->get(['id', 'name']) as $scale) {
            $options[] = [
                'id' => (string) $scale->id,
                'name' => (string) $scale->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function postOptions(): array
    {
        $options = [];
        $typeId = $this->lockedEmployeeTypeId();
        $names = [];

        $catalogQuery = HrmsSanctionedStrength::query()
            ->active()
            ->with('designation:id,name')
            ->orderBy('sortOrder')
            ->orderBy('id');

        if ($typeId !== null) {
            $catalogQuery->where('employeeTypeId', $typeId);
        }

        foreach ($catalogQuery->get() as $row) {
            $name = trim((string) ($row->designation?->name ?? ''));
            if ($name !== '') {
                $names[$name] = $name;
            }
        }

        if ($names === [] && $typeId !== null) {
            foreach (HrmsDesignation::selectOptionsForEmployeeType($typeId) as $name) {
                $name = trim((string) $name);
                if ($name !== '') {
                    $names[$name] = $name;
                }
            }
        }

        uksort($names, static fn (string $a, string $b): int => strnatcasecmp($a, $b));
        foreach ($names as $name) {
            $options[] = ['id' => $name, 'name' => $name];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function bpsOptions(): array
    {
        $options = [];
        $typeId = $this->lockedEmployeeTypeId();
        $scales = [];

        $catalogQuery = HrmsSanctionedStrength::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
            ])
            ->orderBy('sortOrder')
            ->orderBy('id');

        if ($typeId !== null) {
            $catalogQuery->where('employeeTypeId', $typeId);
        }

        foreach ($catalogQuery->get() as $row) {
            $label = $row->designation?->payScaleLabel();
            if (filled($label)) {
                $scales[(string) $label] = (string) $label;
            }
        }

        if ($scales === [] && $typeId !== null) {
            foreach (HrmsPayScale::selectOptionsForEmployeeType($typeId) as $name) {
                $name = trim((string) $name);
                if ($name !== '') {
                    $scales[$name] = $name;
                }
            }
        }

        uksort($scales, static fn (string $a, string $b): int => strnatcasecmp($a, $b));
        foreach ($scales as $label) {
            $options[] = ['id' => $label, 'name' => $label];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function occupancyOptions(): array
    {
        return [
            ['id' => 'all', 'name' => __('All occupancy')],
            ['id' => 'filled', 'name' => __('Filled')],
            ['id' => 'vacant', 'name' => __('Vacant')],
        ];
    }

    public function hasActiveReportFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || $this->postFilters !== []
            || $this->bpsFilters !== []
            || ($this->occupancyFilter !== '' && $this->occupancyFilter !== 'all')
            || ($this->isContractEmployeeTypeLocked() && filled($this->projectFilter))
            || filled($this->sortColumn);
    }

    public function updatedPostFilters(): void
    {
        $this->postFilters = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $this->postFilters,
        )));
        $this->postFilter = count($this->postFilters) === 1 ? $this->postFilters[0] : '';
        $this->page = 1;
    }

    public function updatedBpsFilters(): void
    {
        $this->bpsFilters = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $this->bpsFilters,
        )));
        $this->bpsFilter = count($this->bpsFilters) === 1 ? $this->bpsFilters[0] : '';
        $this->page = 1;
    }

    /**
     * @return array{sanctioned: int, filled: int, vacant: int, fillRate: float}
     */
    public function listOccupancySummary(): array
    {
        $records = $this->filteredSanctionedStrengthsQuery()->get();
        $map = $this->occupancyMapForRecords($records);
        $records = $this->applyOccupancyFilterToCollection($records, $map);

        $sanctioned = 0;
        $filled = 0;
        $vacant = 0;
        foreach ($records as $row) {
            $occ = $map[(int) $row->id] ?? null;
            $sanctioned += (int) ($row->sanctioned ?? 0);
            $filled += (int) ($occ['filled'] ?? 0);
            $vacant += (int) ($occ['vacant'] ?? 0);
        }

        return [
            'sanctioned' => $sanctioned,
            'filled' => $filled,
            'vacant' => $vacant,
            'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
        ];
    }

    /**
     * @param  Collection<int, HrmsSanctionedStrength>  $records
     * @param  array<int, array{regular: int, deputation: int, filled: int, vacant: int}>  $map
     * @return Collection<int, HrmsSanctionedStrength>
     */
    protected function applyOccupancyFilterToCollection(Collection $records, array $map): Collection
    {
        if (! in_array($this->occupancyFilter, ['filled', 'vacant'], true)) {
            return $records;
        }

        return $records
            ->filter(function (HrmsSanctionedStrength $row) use ($map): bool {
                $occ = $map[(int) $row->id] ?? ['filled' => 0, 'vacant' => 0];
                if ($this->occupancyFilter === 'filled') {
                    return (int) ($occ['filled'] ?? 0) > 0;
                }

                return (int) ($occ['vacant'] ?? 0) > 0;
            })
            ->values();
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = $this->filteredSanctionedStrengthsQuery();

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $occupancySortColumns = ['regular', 'deputation', 'filled', 'vacant'];
        $needsOccupancyCollection = in_array($this->occupancyFilter, ['filled', 'vacant'], true)
            || in_array($this->sortColumn, $occupancySortColumns, true);

        if ($this->sortColumn === 'postName') {
            $query->leftJoin('hrms_designations as d', 'd.id', '=', 'hrms_sanctioned_strengths.designationId')
                ->orderBy('d.name', $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id')
                ->select('hrms_sanctioned_strengths.*');
        } elseif ($this->sortColumn === 'project' && $this->isContractEmployeeTypeLocked()) {
            $query->leftJoin('hrms_projects as ss_list_project', 'ss_list_project.id', '=', 'hrms_sanctioned_strengths.projectId')
                ->orderBy('ss_list_project.name', $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id')
                ->select('hrms_sanctioned_strengths.*');
        } elseif ($this->sortColumn === 'payScale') {
            $query->leftJoin('hrms_designations as d', 'd.id', '=', 'hrms_sanctioned_strengths.designationId')
                ->leftJoin('hrms_pay_scales as ps', 'ps.id', '=', 'd.payScaleId')
                ->orderBy('ps.name', $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id')
                ->select('hrms_sanctioned_strengths.*');
        } elseif ($this->sortColumn && in_array($this->sortColumn, ['sanctioned', 'sortOrder', 'status'], true)) {
            $query->orderBy('hrms_sanctioned_strengths.'.$this->sortColumn, $dir)
                ->orderByDesc('hrms_sanctioned_strengths.id');
        } elseif (! $needsOccupancyCollection) {
            $query->orderBy('hrms_sanctioned_strengths.sortOrder')
                ->orderByDesc('hrms_sanctioned_strengths.id');
        } else {
            // Keep a stable base order before occupancy sort/filter in memory.
            $query->orderBy('hrms_sanctioned_strengths.sortOrder')
                ->orderByDesc('hrms_sanctioned_strengths.id');
        }

        if ($needsOccupancyCollection) {
            $all = $query->get();
            $map = $this->occupancyMapForRecords($all);
            $filtered = $this->applyOccupancyFilterToCollection($all, $map);

            if (in_array($this->sortColumn, $occupancySortColumns, true)) {
                $column = (string) $this->sortColumn;
                $descending = $dir === 'desc';
                $filtered = $filtered
                    ->sortBy(
                        static fn (HrmsSanctionedStrength $row): int => (int) (($map[(int) $row->id][$column] ?? 0)),
                        SORT_NUMERIC,
                        $descending,
                    )
                    ->values();
            }

            $perPage = max(1, (int) $this->tableRecordsPerPage);
            $page = max(1, (int) $this->page);
            $slice = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

            return new LengthAwarePaginator(
                $slice,
                $filtered->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()],
            );
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    protected function filteredSanctionedStrengthsQuery()
    {
        $query = HrmsSanctionedStrength::query()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'project:id,name',
                'employeeType:id,code,name',
            ]);

        $employeeTypeId = $this->lockedEmployeeTypeId();
        if ($employeeTypeId !== null) {
            $query->where('hrms_sanctioned_strengths.employeeTypeId', $employeeTypeId);
        }

        if ($this->isContractEmployeeTypeLocked() && filled($this->projectFilter)) {
            $query->where('hrms_sanctioned_strengths.projectId', (int) $this->projectFilter);
        }

        $postNames = $this->postFilters;
        if ($postNames === [] && $this->postFilter !== '') {
            $postNames = [$this->postFilter];
        }
        if ($postNames !== []) {
            $query->whereHas('designation', function ($q) use ($postNames): void {
                $q->whereIn('name', $postNames);
            });
        }

        $bpsList = $this->bpsFilters;
        if ($bpsList === [] && $this->bpsFilter !== '') {
            $bpsList = [$this->bpsFilter];
        }
        if ($bpsList !== []) {
            // Match either pay-scale name or designation payScaleLabel().
            $query->whereHas('designation', function ($q) use ($bpsList): void {
                $q->where(function ($inner) use ($bpsList): void {
                    $inner->whereHas('payScale', fn ($pq) => $pq->whereIn('name', $bpsList))
                        ->orWhereHas('payScale', function ($pq) use ($bpsList): void {
                            $pq->where(function ($nameQ) use ($bpsList): void {
                                foreach ($bpsList as $bps) {
                                    $nameQ->orWhere('name', 'LIKE', $bps.'%');
                                }
                            });
                        });
                });
            });
        }
        if ($this->statusFilter === 'active') {
            $query->where('hrms_sanctioned_strengths.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('hrms_sanctioned_strengths.status', 'inactive');
        }

        $search = trim($this->searchInput !== '' ? $this->searchInput : $this->listSearch);
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->whereHas('designation', function ($dq) use ($like): void {
                    $dq->where('name', 'LIKE', $like)
                        ->orWhereHas('payScale', fn ($pq) => $pq->where('name', 'LIKE', $like));
                })
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'LIKE', $like))
                    ->orWhere('hrms_sanctioned_strengths.remarks', 'LIKE', $like);
            });
        }

        return $query;
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['createdAt', 'id'], true) ? 'desc' : 'asc';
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

    public function updatedSearchInput(): void
    {
        $this->page = 1;
    }

    public function updatedPostFilter(): void
    {
        $this->page = 1;
    }

    public function updatedBpsFilter(): void
    {
        $this->page = 1;
    }

    public function updatedOccupancyFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedProjectFilter(): void
    {
        $this->page = 1;
    }

    public function updatedPayScaleFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $lockedType = $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : 'all';

        $this->listSearch = '';
        $this->searchInput = '';
        $this->postFilter = '';
        $this->bpsFilter = '';
        $this->postFilters = [];
        $this->bpsFilters = [];
        $this->occupancyFilter = 'all';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->statusFilter = 'all';
        $this->projectFilter = '';
        $this->payScaleFilter = '';
        $this->employeeTypeFilter = $lockedType;
        $this->strengthTypeFilter = $lockedType !== 'all' ? $lockedType : '';
        $this->strengthTypeFilters = $this->strengthTypeFilter !== '' ? [$this->strengthTypeFilter] : [];
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int>>}
     */
    protected function catalogExportPayload(): array
    {
        $records = $this->filteredSanctionedStrengthsQuery()
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();
        $map = $this->occupancyMapForRecords($records);
        $records = $this->applyOccupancyFilterToCollection($records, $map);
        $isRegular = $this->isRegularEmployeeTypeLocked();
        $includeProject = $this->isContractEmployeeTypeLocked();

        $headers = [__('Post')];
        if ($includeProject) {
            $headers[] = __('Project');
        }
        $headers[] = __('Pay Scale');
        $headers[] = __('Sanctioned');
        if ($isRegular) {
            $headers[] = __('Regular');
            $headers[] = __('Deputation');
        }
        $headers[] = __('Filled');
        $headers[] = __('Vacant');
        $headers[] = __('Status');

        $rows = [];
        foreach ($records as $row) {
            $occ = $map[(int) $row->id] ?? [
                'regular' => 0,
                'deputation' => 0,
                'filled' => 0,
                'vacant' => max(0, (int) $row->sanctioned),
            ];
            $line = [
                (string) ($row->designation?->name ?? ''),
            ];
            if ($includeProject) {
                $line[] = (string) ($row->project?->name ?? '');
            }
            $line[] = (string) ($row->designation?->payScaleLabel() ?: '');
            $line[] = (int) $row->sanctioned;
            if ($isRegular) {
                $line[] = (int) ($occ['regular'] ?? 0);
                $line[] = (int) ($occ['deputation'] ?? 0);
            }
            $line[] = (int) ($occ['filled'] ?? 0);
            $line[] = (int) ($occ['vacant'] ?? 0);
            $line[] = (string) $row->status;
            $rows[] = $line;
        }

        return [$headers, $rows];
    }

    public function exportExcel(): StreamedResponse
    {
        abort_unless(HrmsSanctionedStrengthResource::canViewAny(), 403);

        [$headers, $rows] = $this->catalogExportPayload();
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
            $this->isExporting = false;
        }, 'sanctioned-strengths-'.now()->format('Y-m-d_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(): StreamedResponse
    {
        abort_unless(HrmsSanctionedStrengthResource::canViewAny(), 403);

        $this->isExporting = true;
        [$headers, $rows] = $this->catalogExportPayload();

        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            [
                'mode' => 'pdf',
                'title' => $this->catalogExportTitle(),
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'headers' => $headers,
                'rows' => $rows,
                'emptyMessage' => __('No sanctioned strengths found.'),
            ],
        )->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
            $this->isExporting = false;
        }, 'sanctioned-strengths-'.now()->format('Y-m-d_His').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    #[Renderless]
    public function printReport(): void
    {
        abort_unless(HrmsSanctionedStrengthResource::canViewAny(), 403);

        try {
            [$headers, $rows] = $this->catalogExportPayload();

            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                [
                    'mode' => 'print',
                    'title' => $this->catalogExportTitle(),
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'headers' => $headers,
                    'rows' => $rows,
                    'emptyMessage' => __('No sanctioned strengths found.'),
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    protected function catalogExportTitle(): string
    {
        $typeLabel = null;
        $lockedTypeId = $this->lockedEmployeeTypeId();
        if ($lockedTypeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($lockedTypeId);
        }

        return filled($typeLabel)
            ? __('Sanctioned Strengths').' — '.$typeLabel
            : __('Sanctioned Strengths');
    }

    public function deleteSanctionedStrength(int $id): void
    {
        $record = HrmsSanctionedStrength::query()->with('designation:id,name')->find($id);

        if (! $record) {
            $this->alertType = 'error';
            $this->alertMessage = 'Sanctioned strength not found.';

            return;
        }

        if (! HrmsSanctionedStrengthResource::canDelete($record)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to deactivate this record.';

            return;
        }

        $name = $record->designation?->name;
        $record->delete();
        HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked inactive.'
            : 'Sanctioned strength has been marked inactive.';
        $this->page = 1;
    }

    public function activateSanctionedStrength(int $id): void
    {
        $record = HrmsSanctionedStrength::query()->with('designation:id,name')->find($id);

        if (! $record) {
            $this->alertType = 'error';
            $this->alertMessage = 'Sanctioned strength not found.';

            return;
        }

        if (! HrmsSanctionedStrengthResource::canEnable($record)) {
            $this->alertType = 'error';
            $this->alertMessage = $record->status !== 'inactive'
                ? 'This record is already active.'
                : 'You do not have permission to activate this record.';

            return;
        }

        $name = $record->designation?->name;
        $record->status = 'active';
        $record->save();
        HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Sanctioned strength has been marked active.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $typeLabel = null;
        $lockedTypeId = $this->lockedEmployeeTypeId();
        if ($lockedTypeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($lockedTypeId);
        }

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => filled($typeLabel)
                ? (string) $typeLabel
                : ($resource::getPluralModelLabel() ?? 'Sanctioned Strengths'),
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Sanctioned Strength'),
            'createUrl' => $resource::canCreate()
                ? HrmsSanctionedStrengthResource::createUrlForEmployeeType(
                    $this->isEmployeeTypeLocked() ? $this->employeeTypeFilter : null
                )
                : null,
            'isContractType' => $this->isContractEmployeeTypeLocked(),
            'isRegularType' => $this->isRegularEmployeeTypeLocked(),
            'hasActiveFilters' => $this->hasActiveReportFilters(),
            'listSummary' => $this->listOccupancySummary(),
            'showActionsColumn' => Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'update')
                || Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'delete'),
        ];
    }
}
