<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\HrmsDesignation;
use App\Models\HrmsPayScale;
use App\Models\HrmsProject;
use App\Models\HrmsSanctionedStrength as HrmsSanctionedStrengthCatalog;
use App\Services\Hrms\HrmsSanctionedStrengthService;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsReportPrintBrowser;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared Sanctioned Strength report filters, summary dataset, and PDF/Excel/Print exports.
 * Used by the Reports page and the Seat distribution resource page.
 */
trait InteractsWithHrmsSanctionedStrengthListFilters
{
    public string $searchInput = '';

    /** @deprecated Prefer postFilters; kept for Settings seat-distribution locked filters. */
    public string $postFilter = '';

    /** @deprecated Prefer bpsFilters; kept for Settings seat-distribution locked filters. */
    public string $bpsFilter = '';

    /**
     * Multi-select designation names (report filters).
     *
     * @var list<string>
     */
    public array $postFilters = [];

    /**
     * Multi-select pay-scale labels (report filters).
     *
     * @var list<string>
     */
    public array $bpsFilters = [];

    /**
     * Legacy single employment-type code (Settings seat-distribution URL lock).
     * Reports use {@see $strengthTypeFilters}.
     */
    #[Url(as: 'type', except: '')]
    public string $strengthTypeFilter = '';

    /**
     * Multi-select Settings catalog employment-type codes (e.g. regular, contract_spps).
     * Regular stands for Regular/Deputation shared pool.
     *
     * @var list<string>
     */
    public array $strengthTypeFilters = [];

    /** all | regular | deputation */
    public string $quotaFilter = 'all';

    /** all | filled | vacant */
    public string $occupancyFilter = 'all';

    /** Project id filter (Contract PSDP/SPPS, Short Term); empty = all. */
    public string $projectFilter = '';

    /** '' | head_office | regional_office | sub_office */
    public string $officeTypeFilter = '';

    public string $orgRegionalOfficeFilter = '';

    public string $orgSubOfficeFilter = '';

    public function resolvedEmployeeTypeId(): ?int
    {
        $ids = $this->resolvedEmployeeTypeIds();

        return $ids[0] ?? null;
    }

    /**
     * @return list<int>
     */
    public function resolvedEmployeeTypeIds(): array
    {
        $codes = $this->strengthTypeFilters;
        if ($codes === [] && $this->strengthTypeFilter !== '') {
            $codes = [$this->strengthTypeFilter];
        }

        $ids = [];
        foreach ($codes as $code) {
            $code = trim((string) $code);
            if ($code === '' || $code === 'all') {
                continue;
            }
            // Deputation is not a separate Settings catalog entry.
            if ($code === HrmsEmployeeTypeCatalog::CODE_DEPUTATION) {
                $code = HrmsEmployeeTypeCatalog::CODE_REGULAR;
            }
            $id = HrmsEmployeeTypeCatalog::typeIdForCode($code);
            if (! $id) {
                continue;
            }
            $coerced = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($id) ?? $id;
            if ($coerced > 0) {
                $ids[$coerced] = $coerced;
            }
        }

        return array_values($ids);
    }

    public function hasSelectedStrengthType(): bool
    {
        return $this->resolvedEmployeeTypeIds() !== [];
    }

    public function isRegularCadreView(): bool
    {
        $ids = $this->resolvedEmployeeTypeIds();
        $regularId = HrmsEmployeeTypeCatalog::regularTypeId();

        return count($ids) === 1 && $regularId !== null && $ids[0] === $regularId;
    }

    public function updatedStrengthTypeFilter(): void
    {
        $this->syncLegacyStrengthTypeFilterIntoMulti();
        $this->clearDependentCatalogFilters();
    }

    public function updatedStrengthTypeFilters(): void
    {
        $this->strengthTypeFilters = array_values(array_filter(
            array_map(static fn ($v): string => trim((string) $v), $this->strengthTypeFilters),
            static fn (string $v): bool => $v !== '',
        ));
        // Keep legacy single filter in sync for seat-distribution / URL helpers.
        $this->strengthTypeFilter = count($this->strengthTypeFilters) === 1
            ? $this->strengthTypeFilters[0]
            : '';
        $this->clearDependentCatalogFilters();
    }

    public function updatedPostFilters(): void
    {
        $this->postFilters = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $this->postFilters,
        )));
        $this->postFilter = count($this->postFilters) === 1 ? $this->postFilters[0] : '';
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedBpsFilters(): void
    {
        $this->bpsFilters = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $this->bpsFilters,
        )));
        $this->bpsFilter = count($this->bpsFilters) === 1 ? $this->bpsFilters[0] : '';
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    protected function syncLegacyStrengthTypeFilterIntoMulti(): void
    {
        if ($this->strengthTypeFilter !== '' && $this->strengthTypeFilters === []) {
            $this->strengthTypeFilters = [$this->strengthTypeFilter];
        }
    }

    protected function clearDependentCatalogFilters(): void
    {
        $this->postFilter = '';
        $this->bpsFilter = '';
        $this->postFilters = [];
        $this->bpsFilters = [];
        $this->projectFilter = '';
        $this->quotaFilter = 'all';
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedSearchInput(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedPostFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedBpsFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedQuotaFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedOccupancyFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedOfficeTypeFilter(): void
    {
        if ($this->officeTypeFilter !== HrmsOfficeScope::REGIONAL_OFFICE
            && $this->officeTypeFilter !== HrmsOfficeScope::SUB_OFFICE
        ) {
            $this->orgRegionalOfficeFilter = '';
        }
        if ($this->officeTypeFilter !== HrmsOfficeScope::SUB_OFFICE) {
            $this->orgSubOfficeFilter = '';
        }
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedOrgRegionalOfficeFilter(): void
    {
        $this->orgSubOfficeFilter = '';
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedOrgSubOfficeFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function updatedProjectFilter(): void
    {
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
    }

    public function resetSanctionedStrengthListFilters(): void
    {
        $this->searchInput = '';
        $this->postFilter = '';
        $this->bpsFilter = '';
        $this->postFilters = [];
        $this->bpsFilters = [];
        $this->strengthTypeFilter = '';
        $this->strengthTypeFilters = [];
        $this->quotaFilter = 'all';
        $this->occupancyFilter = 'all';
        $this->projectFilter = '';
        $this->officeTypeFilter = '';
        $this->orgRegionalOfficeFilter = '';
        $this->orgSubOfficeFilter = '';
        if (property_exists($this, 'sortColumn')) {
            $this->sortColumn = null;
        }
        if (property_exists($this, 'sortDirection')) {
            $this->sortDirection = null;
        }
        if (property_exists($this, 'page')) {
            $this->page = 1;
        }
        if (method_exists($this, 'dispatchFiltersReset')) {
            $this->dispatchFiltersReset();
        }
    }

    public function hasActiveListFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || $this->postFilters !== []
            || $this->bpsFilters !== []
            || $this->strengthTypeFilter !== ''
            || $this->strengthTypeFilters !== []
            || ($this->quotaFilter !== '' && $this->quotaFilter !== 'all')
            || ($this->occupancyFilter !== '' && $this->occupancyFilter !== 'all')
            || trim($this->projectFilter) !== ''
            || trim($this->officeTypeFilter) !== ''
            || trim($this->orgRegionalOfficeFilter) !== ''
            || trim($this->orgSubOfficeFilter) !== ''
            || (property_exists($this, 'sortColumn') && filled($this->sortColumn));
    }

    /**
     * @return array{
     *     asOf: string|null,
     *     title: string,
     *     summary: array{sanctioned: int, filled: int, vacant: int, fillRate: float},
     *     donorBreakdown: list<array{donor: string, sanctioned: int, filled: int, vacant: int, fillRate: float}>,
     *     rows: list<array<string, mixed>>
     * }
     */
    public function getDetailDatasetProperty(): array
    {
        $this->syncLegacyStrengthTypeFilterIntoMulti();
        $typeIds = $this->resolvedEmployeeTypeIds();
        $allTypes = $typeIds === [];

        $postNames = $this->postFilters;
        if ($postNames === [] && $this->postFilter !== '') {
            $postNames = [$this->postFilter];
        }
        $bpsList = $this->bpsFilters;
        if ($bpsList === [] && $this->bpsFilter !== '') {
            $bpsList = [$this->bpsFilter];
        }

        return HrmsSanctionedStrengthService::detailDataset([
            'employeeTypeId' => count($typeIds) === 1 ? $typeIds[0] : null,
            'employeeTypeIds' => $typeIds,
            'allTypes' => $allTypes,
            'search' => $this->searchInput,
            'postName' => count($postNames) === 1 ? $postNames[0] : null,
            'postNames' => $postNames,
            'bps' => count($bpsList) === 1 ? $bpsList[0] : null,
            'bpsList' => $bpsList,
            'projectId' => filled($this->projectFilter) ? (int) $this->projectFilter : null,
            'quota' => $this->isRegularCadreView() && in_array($this->quotaFilter, ['regular', 'deputation'], true)
                ? $this->quotaFilter
                : null,
            'occupancy' => in_array($this->occupancyFilter, ['filled', 'vacant'], true)
                ? $this->occupancyFilter
                : null,
            'officeType' => $this->officeTypeFilter !== '' ? $this->officeTypeFilter : null,
            'orgRegionalOfficeId' => $this->orgRegionalOfficeFilter !== '' ? $this->orgRegionalOfficeFilter : null,
            'orgSubOfficeId' => $this->orgSubOfficeFilter !== '' ? $this->orgSubOfficeFilter : null,
        ]);
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function projectFilterOptions(): array
    {
        $options = [['id' => '', 'name' => __('All projects')]];
        $typeIds = $this->resolvedEmployeeTypeIds();

        $projects = [];
        if (count($typeIds) === 1) {
            $projects = HrmsProject::selectOptionsForEmployeeType($typeIds[0]);
        }

        if ($projects === []) {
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
    public function postOptions(): array
    {
        // Multiselect: no empty "All" row (empty selection = all).
        $options = [];
        $typeIds = $this->resolvedEmployeeTypeIds();

        $names = [];
        $catalogQuery = HrmsSanctionedStrengthCatalog::query()
            ->active()
            ->with('designation:id,name')
            ->orderBy('sortOrder')
            ->orderBy('id');

        if ($typeIds !== []) {
            $catalogQuery->whereIn('employeeTypeId', $typeIds);
        } else {
            $deputationId = HrmsEmployeeTypeCatalog::deputationTypeId();
            if ($deputationId) {
                $catalogQuery->where(function ($q) use ($deputationId): void {
                    $q->whereNull('employeeTypeId')
                        ->orWhere('employeeTypeId', '!=', $deputationId);
                });
            }
        }

        foreach ($catalogQuery->get() as $row) {
            $name = trim((string) ($row->designation?->name ?? ''));
            if ($name !== '') {
                $names[$name] = $name;
            }
        }

        if ($names === [] && count($typeIds) === 1) {
            foreach (HrmsDesignation::selectOptionsForEmployeeType($typeIds[0]) as $name) {
                $name = trim((string) $name);
                if ($name !== '') {
                    $names[$name] = $name;
                }
            }
        }

        if ($names === [] && $typeIds === []) {
            foreach (
                HrmsDesignation::query()
                    ->active()
                    ->withNonEmptyName()
                    ->orderBy('name')
                    ->pluck('name') as $name
            ) {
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
        $typeIds = $this->resolvedEmployeeTypeIds();

        $scales = [];
        $catalogQuery = HrmsSanctionedStrengthCatalog::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
            ])
            ->orderBy('sortOrder')
            ->orderBy('id');

        if ($typeIds !== []) {
            $catalogQuery->whereIn('employeeTypeId', $typeIds);
        } else {
            $deputationId = HrmsEmployeeTypeCatalog::deputationTypeId();
            if ($deputationId) {
                $catalogQuery->where(function ($q) use ($deputationId): void {
                    $q->whereNull('employeeTypeId')
                        ->orWhere('employeeTypeId', '!=', $deputationId);
                });
            }
        }

        foreach ($catalogQuery->get() as $row) {
            $label = $row->designation?->payScaleLabel();
            if (filled($label)) {
                $scales[(string) $label] = (string) $label;
            }
        }

        if ($scales === [] && count($typeIds) === 1) {
            $typeId = $typeIds[0];
            foreach (HrmsPayScale::selectOptionsForEmployeeType($typeId) as $name) {
                $name = trim((string) $name);
                if ($name !== '') {
                    $scales[$name] = $name;
                }
            }

            foreach (
                HrmsDesignation::query()
                    ->active()
                    ->with(['payScale:id,name'])
                    ->where('employeeTypeId', $typeId)
                    ->get(['id', 'payScaleId']) as $designation
            ) {
                $label = $designation->payScaleLabel();
                if (filled($label)) {
                    $scales[(string) $label] = (string) $label;
                }
            }
        }

        if ($scales === [] && $typeIds === []) {
            foreach (
                HrmsPayScale::query()
                    ->active()
                    ->orderBy('sortOrder')
                    ->orderBy('name')
                    ->pluck('name') as $name
            ) {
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
    public function employeeTypeOptions(): array
    {
        // Settings catalog: Regular/Deputation as one option (no Deputation twin).
        $options = [];
        foreach (HrmsEmployeeTypeCatalog::settingsCatalogTypeOptions() as $typeId => $typeName) {
            $code = HrmsEmployeeTypeCatalog::codeForTypeId((int) $typeId);
            if (! filled($code) || $code === HrmsEmployeeTypeCatalog::CODE_DEPUTATION) {
                continue;
            }
            $options[] = [
                'id' => (string) $code,
                'name' => (string) $typeName,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function quotaOptions(): array
    {
        return [
            ['id' => 'all', 'name' => __('All quotas')],
            ['id' => 'regular', 'name' => __('Regular')],
            ['id' => 'deputation', 'name' => __('Deputation')],
        ];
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

    /**
     * @return list<array{id: string, name: string}>
     */
    public function officeTypeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All office types')]];
        foreach (HrmsOfficeScope::postingDropdownOptions() as $option) {
            $options[] = [
                'id' => (string) ($option['id'] ?? ''),
                'name' => (string) ($option['name'] ?? ''),
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function orgRegionalOfficeOptions(): array
    {
        $options = [['id' => '', 'name' => __('All regional offices')]];
        foreach (HrmsEmployeeReportFilterCatalog::orgRegionalOfficeOptions() as $option) {
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function orgSubOfficeOptions(): array
    {
        $regionalIds = $this->orgRegionalOfficeFilter !== ''
            ? [$this->orgRegionalOfficeFilter]
            : [];
        $options = [['id' => '', 'name' => __('All sub offices')]];
        foreach (HrmsEmployeeReportFilterCatalog::orgSubOfficeOptions($regionalIds) as $option) {
            $options[] = $option;
        }

        return $options;
    }

    public function showRegionalOfficeFilter(): bool
    {
        return in_array($this->officeTypeFilter, [
            HrmsOfficeScope::REGIONAL_OFFICE,
            HrmsOfficeScope::SUB_OFFICE,
        ], true);
    }

    public function showSubOfficeFilter(): bool
    {
        return $this->officeTypeFilter === HrmsOfficeScope::SUB_OFFICE;
    }

    /**
     * Filtered + sorted rows for the table / exports (no pagination).
     *
     * @return list<array<string, mixed>>
     */
    public function getFilteredRows(): array
    {
        $rows = collect($this->detailDataset['rows'] ?? []);

        if (property_exists($this, 'sortColumn') && filled($this->sortColumn)) {
            $column = (string) $this->sortColumn;
            $direction = (property_exists($this, 'sortDirection') && $this->sortDirection === 'desc') ? 'desc' : 'asc';
            $rows = $rows->sortBy(
                static function (array $row) use ($column): mixed {
                    $value = $row[$column] ?? null;
                    if (is_numeric($value)) {
                        return (float) $value;
                    }

                    return mb_strtolower((string) ($value ?? ''));
                },
                SORT_REGULAR,
                $direction === 'desc',
            )->values();
        }

        return $rows->all();
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    protected function exportTablePayload(): array
    {
        $headers = [
            __('Post'),
            __('Project'),
            __('Pay Scale'),
            __('Sanctioned'),
            __('Filled'),
            __('Vacant'),
        ];

        $rows = [];
        foreach ($this->getFilteredRows() as $row) {
            $rows[] = [
                (string) ($row['postName'] ?? ''),
                (string) ($row['projectName'] ?? ''),
                (string) ($row['bps'] ?? ''),
                $row['sanctioned'] ?? '',
                $row['filled'] ?? '',
                $row['vacant'] ?? '',
            ];
        }

        return [$headers, $rows];
    }

    protected function authorizeSanctionedStrengthExport(): void
    {
        if (method_exists(static::class, 'canAccess')) {
            abort_unless(static::canAccess(), 403);

            return;
        }

        if (method_exists(static::class, 'getResource')) {
            $resource = static::getResource();
            abort_unless($resource::canViewAny(), 403);
        }
    }

    public function exportExcel(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        [$headers, $rows] = $this->exportTablePayload();

        return $this->downloadCsv(
            'sanctioned-strength-'.now()->format('Y-m-d_His').'.csv',
            $headers,
            $rows,
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $this->isExporting = true;

        [$headers, $rows] = $this->exportTablePayload();

        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            [
                'mode' => 'pdf',
                'title' => __('Sanctioned Strength'),
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'headers' => $headers,
                'rows' => $rows,
                'emptyMessage' => __('No posts match the selected filters.'),
            ],
        )->setPaper('a4', 'landscape');

        $filename = 'sanctioned-strength-'.now()->format('Y-m-d_His').'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
            $this->isExporting = false;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    #[Renderless]
    public function printReport(): void
    {
        $this->authorizeSanctionedStrengthExport();

        try {
            [$headers, $rows] = $this->exportTablePayload();

            $html = view(
                'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                [
                    'mode' => 'print',
                    'title' => __('Sanctioned Strength'),
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'headers' => $headers,
                    'rows' => $rows,
                    'emptyMessage' => __('No posts match the selected filters.'),
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }
}
