<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Pages\Concerns\InteractsWithHrmsSanctionedStrengthListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsReportPrintBrowser;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeatDistributionHrmsSanctionedStrengths extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;
    use InteractsWithHrmsSanctionedStrengthListFilters;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.seat-distribution-hrms-sanctioned-strengths';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Seat distribution');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function getPageClasses(): array
    {
        return ['hrms-sanctioned-strength-seat-distribution'];
    }

    public function mount(): void
    {
        if ($this->occupancyFilter === 'partial') {
            $this->occupancyFilter = 'all';
        }

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter')
            ?? $this->strengthTypeFilter;

        if (filled($requestedType) && (string) $requestedType !== 'all') {
            $typeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);

            if (HrmsEmployeeTypeCatalog::isDeputationTypeId($typeId)) {
                $this->redirect(
                    HrmsSanctionedStrengthResource::seatDistributionUrlForEmployeeType(
                        HrmsEmployeeTypeCatalog::regularTypeId()
                    ),
                    navigate: true,
                );

                return;
            }

            $code = $typeId !== null
                ? HrmsSanctionedStrengthResource::resolveEmployeeTypeCode($typeId)
                : null;

            if (filled($code) && HrmsEmployeeType::query()->where('code', $code)->exists()) {
                $this->strengthTypeFilter = (string) $code;
                $this->strengthTypeFilters = [(string) $code];
            } else {
                $this->strengthTypeFilter = '';
                $this->strengthTypeFilters = [];
            }
        } else {
            $this->strengthTypeFilter = '';
            $this->strengthTypeFilters = [];
        }
    }

    public function resetFilters(): void
    {
        $lockedType = $this->strengthTypeFilter;

        $this->resetSanctionedStrengthListFilters();

        // Employment type is locked from the list URL (filter UI is hidden).
        $this->strengthTypeFilter = $lockedType;
        $this->strengthTypeFilters = $lockedType !== '' ? [$lockedType] : [];
    }

    public function hasActiveListFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || $this->postFilters !== []
            || $this->bpsFilters !== []
            || ($this->quotaFilter !== '' && $this->quotaFilter !== 'all')
            || ($this->occupancyFilter !== '' && $this->occupancyFilter !== 'all')
            || trim($this->officeTypeFilter) !== ''
            || trim($this->orgRegionalOfficeFilter) !== ''
            || trim($this->orgSubOfficeFilter) !== '';
    }

    /**
     * @return array{groups: list<array<string, mixed>>, leaves: list<array{key: string, label: string}>, rows: list<array<string, mixed>>, columnTotals: array<string, int>, grandTotal: int}
     */
    public function currentSeatDistributionMatrix(): array
    {
        return HrmsSanctionedStrengthAllocationMatrix::build(
            $this->matrixStrengthRecords(),
            $this->matrixOfficeFilters(),
        );
    }

    /**
     * @return array{officeType: string|null, orgRegionalOfficeId: string|null, orgSubOfficeId: string|null}
     */
    protected function matrixOfficeFilters(): array
    {
        return [
            'officeType' => $this->officeTypeFilter !== '' ? $this->officeTypeFilter : null,
            'orgRegionalOfficeId' => $this->orgRegionalOfficeFilter !== '' ? $this->orgRegionalOfficeFilter : null,
            'orgSubOfficeId' => $this->orgSubOfficeFilter !== '' ? $this->orgSubOfficeFilter : null,
        ];
    }

    public function exportExcel(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $matrix = $this->currentSeatDistributionMatrix();
        $headers = HrmsSanctionedStrengthAllocationMatrix::flatExportHeaders($matrix);
        $rows = HrmsSanctionedStrengthAllocationMatrix::flatExportRows($matrix);

        return $this->downloadCsv(
            'seat-distribution-'.now()->format('Y-m-d_His').'.csv',
            $headers,
            $rows,
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $this->isExporting = true;

        $matrix = $this->currentSeatDistributionMatrix();
        $typeLabel = null;
        $typeId = $this->resolvedEmployeeTypeId();
        if ($typeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
        }

        $title = filled($typeLabel)
            ? __('Seat distribution').' — '.$typeLabel
            : __('Seat distribution');

        $pdf = Pdf::loadView(
            'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
            [
                'title' => $title,
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'matrix' => $matrix,
                'emptyMessage' => __('No seat allocations recorded.'),
            ],
        )->setPaper('a4', 'landscape');

        $filename = 'seat-distribution-'.now()->format('Y-m-d_His').'.pdf';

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
            $matrix = $this->currentSeatDistributionMatrix();
            $typeLabel = null;
            $typeId = $this->resolvedEmployeeTypeId();
            if ($typeId !== null) {
                $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
            }

            $title = filled($typeLabel)
                ? __('Seat distribution').' — '.$typeLabel
                : __('Seat distribution');

            $html = view(
                'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
                [
                    'title' => $title,
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'matrix' => $matrix,
                    'emptyMessage' => __('No seat allocations recorded.'),
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    /**
     * Catalog rows for the seat-distribution matrix (respects type / post / BPS / search).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, HrmsSanctionedStrength>
     */
    public function matrixStrengthRecords()
    {
        $query = HrmsSanctionedStrength::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'allocations',
            ]);

        $typeIds = $this->resolvedEmployeeTypeIds();
        if (count($typeIds) === 1) {
            $query->where('employeeTypeId', $typeIds[0]);
        } elseif ($typeIds !== []) {
            $query->whereIn('employeeTypeId', $typeIds);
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

        if (trim($this->searchInput) !== '') {
            $search = '%'.trim($this->searchInput).'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('designation', function ($dq) use ($search): void {
                    $dq->where('name', 'LIKE', $search)
                        ->orWhereHas('payScale', fn ($pq) => $pq->where('name', 'LIKE', $search));
                });
            });
        }

        $records = $query
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        $bpsList = $this->bpsFilters;
        if ($bpsList === [] && $this->bpsFilter !== '') {
            $bpsList = [$this->bpsFilter];
        }
        if ($bpsList !== []) {
            $records = $records
                ->filter(static fn (HrmsSanctionedStrength $row): bool => in_array(
                    (string) ($row->designation?->payScaleLabel() ?? ''),
                    $bpsList,
                    true,
                ))
                ->values();
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $typeLabel = null;
        $typeId = $this->resolvedEmployeeTypeId();
        if ($typeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
        }

        $matrix = $this->currentSeatDistributionMatrix();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'listUrl' => HrmsSanctionedStrengthResource::listUrlForEmployeeType(
                filled($this->strengthTypeFilter) ? $this->strengthTypeFilter : null
            ),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => __('Seat distribution'),
            'hasActiveFilters' => $this->hasActiveListFilters(),
            'seatDistributionMatrix' => $matrix,
            'summary' => $this->matrixAwareSummary($matrix),
        ];
    }

    /**
     * @param  array{grandTotal?: int}  $matrix
     * @return array{sanctioned: int, filled: int, vacant: int, fillRate: float}
     */
    protected function matrixAwareSummary(array $matrix): array
    {
        $detail = $this->detailDataset['summary'] ?? [
            'sanctioned' => 0,
            'filled' => 0,
            'vacant' => 0,
            'fillRate' => 0.0,
        ];

        $officeFilters = HrmsSanctionedStrengthAllocationMatrix::normalizeOfficeFilters(
            $this->matrixOfficeFilters()
        );
        if (! HrmsSanctionedStrengthAllocationMatrix::officeFiltersActive($officeFilters)) {
            return [
                'sanctioned' => (int) ($detail['sanctioned'] ?? 0),
                'filled' => (int) ($detail['filled'] ?? 0),
                'vacant' => (int) ($detail['vacant'] ?? 0),
                'fillRate' => (float) ($detail['fillRate'] ?? 0.0),
            ];
        }

        $sanctioned = (int) ($matrix['grandTotal'] ?? 0);
        $filled = (int) ($detail['filled'] ?? 0);
        if ($filled > $sanctioned) {
            $filled = $sanctioned;
        }
        $vacant = max(0, $sanctioned - $filled);

        return [
            'sanctioned' => $sanctioned,
            'filled' => $filled,
            'vacant' => $vacant,
            'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
        ];
    }
}
