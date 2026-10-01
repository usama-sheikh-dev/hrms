<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsSanctionedStrength as HrmsSanctionedStrengthCatalog;
use App\Services\Hrms\HrmsSanctionedStrengthService;
use App\Support\Hrms;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsRouting;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmsSanctionedStrength extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    protected static ?string $title = 'Sanctioned Strength';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_SANCTIONED_STRENGTH;

    protected static ?string $slug = HrmsRouting::PAGE_SANCTIONED_STRENGTH;

    protected string $view = 'filament.pages.sanctioned-strength';

    public string $searchInput = '';

    public string $postFilter = '';

    public string $bpsFilter = '';

    /** Catalog employment-type code; empty until the user selects a type. */
    #[Url(as: 'type', except: '')]
    public string $strengthTypeFilter = '';

    /** all | regular | deputation */
    public string $quotaFilter = 'all';

    /** all | filled | vacant */
    public string $occupancyFilter = 'all';

    /** '' | head_office | regional_office | sub_office */
    public string $officeTypeFilter = '';

    public string $orgRegionalOfficeFilter = '';

    public string $orgSubOfficeFilter = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_SANCTIONED_STRENGTH;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::mayLoginToPanel($user)
            || Hrms::can($user, 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        $this->tableRecordsPerPage = 10;

        if ($this->occupancyFilter === 'partial') {
            $this->occupancyFilter = 'all';
        }

        if ($this->strengthTypeFilter !== '' && $this->strengthTypeFilter !== 'all') {
            $exists = HrmsEmployeeType::query()
                ->where('code', $this->strengthTypeFilter)
                ->exists();
            if (! $exists) {
                $this->strengthTypeFilter = '';
            }
        } else {
            $this->strengthTypeFilter = '';
        }
    }

    public function resolvedEmployeeTypeId(): ?int
    {
        if ($this->strengthTypeFilter === '') {
            return null;
        }

        $id = HrmsEmployeeType::query()
            ->where('code', $this->strengthTypeFilter)
            ->value('id');

        return filled($id) ? (int) $id : null;
    }

    public function hasSelectedStrengthType(): bool
    {
        return $this->resolvedEmployeeTypeId() !== null;
    }

    public function isRegularCadreView(): bool
    {
        return $this->strengthTypeFilter === HrmsEmployeeTypeCatalog::CODE_REGULAR;
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        return [
            'breadcrumbLabel' => __('Sanctioned Strength'),
            'boxTitle' => __('Sanctioned Strength'),
            'dashboardUrl' => Dashboard::getUrl(),
        ];
    }

    public function updatedStrengthTypeFilter(): void
    {
        $this->postFilter = '';
        $this->bpsFilter = '';
        $this->quotaFilter = 'all';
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

    public function updatedQuotaFilter(): void
    {
        $this->page = 1;
    }

    public function updatedOccupancyFilter(): void
    {
        $this->page = 1;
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
        $this->page = 1;
    }

    public function updatedOrgRegionalOfficeFilter(): void
    {
        $this->orgSubOfficeFilter = '';
        $this->page = 1;
    }

    public function updatedOrgSubOfficeFilter(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->searchInput = '';
        $this->postFilter = '';
        $this->bpsFilter = '';
        $this->strengthTypeFilter = '';
        $this->quotaFilter = 'all';
        $this->occupancyFilter = 'all';
        $this->officeTypeFilter = '';
        $this->orgRegionalOfficeFilter = '';
        $this->orgSubOfficeFilter = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function hasActiveListFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || $this->strengthTypeFilter !== ''
            || ($this->quotaFilter !== '' && $this->quotaFilter !== 'all')
            || ($this->occupancyFilter !== '' && $this->occupancyFilter !== 'all')
            || trim($this->officeTypeFilter) !== ''
            || trim($this->orgRegionalOfficeFilter) !== ''
            || trim($this->orgSubOfficeFilter) !== ''
            || filled($this->sortColumn);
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
        $allTypes = ! $this->hasSelectedStrengthType();

        return HrmsSanctionedStrengthService::detailDataset([
            'employeeTypeId' => $this->resolvedEmployeeTypeId(),
            'allTypes' => $allTypes,
            'search' => $this->searchInput,
            'postName' => $this->postFilter !== '' ? $this->postFilter : null,
            'bps' => $this->bpsFilter !== '' ? $this->bpsFilter : null,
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

    public function getTableRecords(): LengthAwarePaginator
    {
        return $this->paginateCollection(collect($this->getFilteredRows()));
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public function postOptions(): array
    {
        $options = [['id' => '', 'name' => __('All posts')]];
        $typeId = $this->resolvedEmployeeTypeId();

        $names = [];
        $catalogQuery = HrmsSanctionedStrengthCatalog::query()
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

        // If catalog has no posts for this scope, fall back to designations for the type.
        if ($names === [] && $typeId !== null) {
            foreach (HrmsDesignation::selectOptionsForEmployeeType($typeId) as $name) {
                $name = trim((string) $name);
                if ($name !== '') {
                    $names[$name] = $name;
                }
            }
        }

        if ($names === [] && $typeId === null) {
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
        $options = [['id' => '', 'name' => __('All Pay Scales')]];
        $typeId = $this->resolvedEmployeeTypeId();

        $scales = [];
        $catalogQuery = HrmsSanctionedStrengthCatalog::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId,payScaleGrade',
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

        // If catalog has no pay scales for this scope, fall back to type pay-scale master / designations.
        if ($scales === [] && $typeId !== null) {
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
                    ->whereHas(
                        'employeeTypes',
                        fn ($q) => $q->where('hrms_employee_types.id', $typeId),
                    )
                    ->get(['id', 'payScaleId', 'payScaleGrade']) as $designation
            ) {
                $label = $designation->payScaleLabel();
                if (filled($label)) {
                    $scales[(string) $label] = (string) $label;
                }
            }
        }

        if ($scales === [] && $typeId === null) {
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
        $options = [['id' => '', 'name' => __('Select employment type')]];
        foreach (HrmsEmployeeType::employmentDetailSelectOptions() as $typeId => $typeName) {
            $code = HrmsEmployeeType::query()->whereKey((int) $typeId)->value('code');
            if (! filled($code)) {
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
            if (($option['id'] ?? '') === HrmsOfficeScope::ADMIN_POOL) {
                continue;
            }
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

        if (filled($this->sortColumn)) {
            $column = (string) $this->sortColumn;
            $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';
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
            __('Name'),
            __('Pay Scale'),
            __('Sanctioned'),
            __('Filled'),
            __('Vacant'),
        ];

        $rows = [];
        foreach ($this->getFilteredRows() as $row) {
            $rows[] = [
                (string) ($row['postName'] ?? ''),
                (string) ($row['bps'] ?? ''),
                $row['sanctioned'] ?? '',
                $row['filled'] ?? '',
                $row['vacant'] ?? '',
            ];
        }

        return [$headers, $rows];
    }

    public function exportExcel(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        [$headers, $rows] = $this->exportTablePayload();

        return $this->downloadCsv(
            'sanctioned-strength-'.now()->format('Y-m-d_His').'.csv',
            $headers,
            $rows,
        );
    }

    public function exportPdf(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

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
}
